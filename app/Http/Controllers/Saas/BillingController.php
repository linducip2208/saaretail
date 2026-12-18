<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\BillingCoupon;
use App\Models\Saas\BillingCreditNote;
use App\Models\Saas\ResellerCommission;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionPayment;
use App\Models\Saas\SubscriptionRequest;
use App\Models\Saas\Tenant;
use App\Services\Saas\BillingService;
use App\Services\Saas\NotificationService;
use App\Services\Saas\ResellerService;
use App\Services\Saas\SubscriptionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function __construct(
        private BillingService $billing,
        private SubscriptionService $subscriptions,
        private ResellerService $resellers,
        private NotificationService $notifications,
    ) {}

    public function index()
    {
        $paid = SubscriptionInvoice::where('status', 'paid')->sum('amount');
        $pending = SubscriptionInvoice::where('status', 'pending')->sum('amount');
        $refunded = (int) SubscriptionPayment::sum('refunded_amount');
        $activeSubs = Subscription::with('plan')->whereIn('status', ['active', 'trial'])->get();
        $mrr = $activeSubs->sum(function (Subscription $s) {
            $plan = $s->plan;
            if (! $plan || $s->status !== 'active') {
                return 0;
            }
            return match ($s->billing_cycle) {
                'yearly' => (int) floor($plan->price_yearly / 12),
                'quarterly' => (int) floor(($plan->price_quarterly ?: $plan->price_monthly * 3) / 3),
                default => (int) $plan->price_monthly,
            };
        });

        return view('saas.billing', [
            'subscriptions' => Subscription::with(['plan', 'tenant'])->whereIn('status', ['trial', 'active', 'past_due'])->orderBy('id')->get(),
            'invoices' => SubscriptionInvoice::with('subscription.tenant')->latest()->paginate(20),
            'payments' => SubscriptionPayment::with('invoice.subscription.tenant')->latest()->limit(50)->get(),
            'coupons' => BillingCoupon::latest()->get(),
            'creditNotes' => BillingCreditNote::with('tenant')->latest()->limit(30)->get(),
            'requests' => SubscriptionRequest::with(['tenant', 'plan'])->where('status', 'pending')->latest()->get(),
            'summary' => [
                'paid' => (int) $paid,
                'pending' => (int) $pending,
                'refunded' => $refunded,
                'mrr' => $mrr,
                'arr' => $mrr * 12,
                'failed_payments' => SubscriptionPayment::where('status', 'failed')->count(),
            ],
        ]);
    }

    public function storeInvoice(Request $request)
    {
        $data = $request->validate([
            'subscription_id' => 'required|exists:central.subscriptions,id',
            'amount' => 'required|integer|min:1',
            'due_days' => 'required|integer|min:1|max:60',
            'coupon_code' => 'nullable|string|max:60',
            'tax_percent' => 'nullable|integer|min:0|max:100',
            'notes' => 'nullable|string|max:500',
        ]);
        $sub = Subscription::findOrFail($data['subscription_id']);
        $invoice = $this->billing->createInvoice(
            $sub,
            (int) $data['amount'],
            (int) $data['due_days'],
            $data['coupon_code'] ?? null,
            (int) ($data['tax_percent'] ?? 0),
            $data['notes'] ?? null,
            'manual',
            Auth::guard('saas')->id()
        );

        return back()->with('success', 'Invoice '.$invoice->number.' dibuat (total Rp'.number_format($invoice->amount).').');
    }

    public function verifyPayment(SubscriptionPayment $payment)
    {
        $this->billing->verifyPayment($payment, Auth::guard('saas')->id());

        return back()->with('success', 'Pembayaran diverifikasi, langganan aktif.');
    }

    public function refundPayment(Request $request, SubscriptionPayment $payment)
    {
        $data = $request->validate([
            'amount' => 'required|integer|min:1',
            'reason' => 'nullable|string|max:500',
        ]);
        $note = $this->billing->refundPayment($payment, (int) $data['amount'], $data['reason'] ?? '', Auth::guard('saas')->id());

        return back()->with('success', 'Credit note '.$note->number.' diterbitkan.');
    }

    public function invoicePdf(SubscriptionInvoice $invoice)
    {
        $invoice->load('subscription.tenant', 'subscription.plan', 'payments');

        return Pdf::loadView('saas.invoice-pdf', ['invoice' => $invoice])
            ->download('invoice-'.$invoice->number.'.pdf');
    }

    public function exportInvoices()
    {
        $rows = SubscriptionInvoice::with('subscription.tenant')->orderBy('id')->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['number', 'tenant', 'amount', 'subtotal', 'discount', 'tax', 'coupon', 'status', 'due_at', 'paid_at']);
            foreach ($rows as $i) {
                fputcsv($out, [
                    $i->number, $i->subscription?->tenant?->slug, $i->amount, $i->subtotal ?? $i->amount,
                    $i->discount_amount, $i->tax_amount, $i->coupon_code, $i->status,
                    $i->due_at?->toDateTimeString(), $i->paid_at?->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, 'invoices-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function storeCoupon(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:60',
            'name' => 'nullable|string|max:120',
            'type' => 'required|in:percent,fixed',
            'value' => 'required|integer|min:1',
            'max_uses' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
        ]);
        $code = strtoupper(trim($data['code']));
        if (BillingCoupon::whereRaw('UPPER(code) = ?', [$code])->exists()) {
            return back()->withErrors(['code' => 'Kode kupon sudah ada.']);
        }
        BillingCoupon::create([
            'code' => $code,
            'name' => $data['name'] ?? null,
            'type' => $data['type'],
            'value' => $data['value'],
            'max_uses' => $data['max_uses'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'active' => true,
        ]);

        return back()->with('success', 'Kupon '.$code.' dibuat.');
    }

    public function toggleCoupon(BillingCoupon $coupon)
    {
        $coupon->update(['active' => ! $coupon->active]);

        return back()->with('success', 'Kupon '.$coupon->code.' '.($coupon->active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function approveRequest(SubscriptionRequest $subscriptionRequest)
    {
        $tenant = $subscriptionRequest->tenant;
        if (! $tenant) {
            abort(404);
        }
        $actor = Auth::guard('saas')->id();
        if ($subscriptionRequest->type === 'cancel') {
            $this->subscriptions->cancel($tenant, $actor, $subscriptionRequest->note ?: 'Permintaan tenant.');
        } elseif ($subscriptionRequest->type === 'addon') {
            $addon = \App\Models\Saas\PlanAddon::find($subscriptionRequest->addon_id);
            if (! $addon) {
                return back()->withErrors(['request' => 'Add-on pada permintaan tidak ditemukan.']);
            }
            \App\Models\Saas\TenantAddon::updateOrCreate(
                ['tenant_id' => $tenant->getKey(), 'addon_id' => $addon->getKey()],
                ['status' => 'active', 'price' => $addon->price_monthly, 'activated_at' => now(), 'expires_at' => null]
            );
        } else {
            $plan = $subscriptionRequest->plan;
            if (! $plan) {
                return back()->withErrors(['request' => 'Plan pada permintaan tidak ditemukan.']);
            }
            $this->subscriptions->changePlan(
                $tenant, $plan, $subscriptionRequest->billing_cycle ?: 'monthly', $actor, $subscriptionRequest->note ?: ''
            );
        }
        $subscriptionRequest->update([
            'status' => 'approved',
            'reviewed_by_saas_user_id' => $actor,
            'reviewed_at' => now(),
        ]);
        $this->notifications->dispatch('subscription.request_approved', [
            'tenant' => $tenant,
            'title' => 'Permintaan langganan disetujui',
            'body' => 'Permintaan '.$subscriptionRequest->type.' Anda telah diproses admin.',
            'payload' => ['request_id' => $subscriptionRequest->getKey()],
        ]);

        return back()->with('success', 'Permintaan langganan diproses.');
    }

    public function rejectRequest(SubscriptionRequest $subscriptionRequest)
    {
        $subscriptionRequest->update([
            'status' => 'rejected',
            'reviewed_by_saas_user_id' => Auth::guard('saas')->id(),
            'reviewed_at' => now(),
        ]);
        $this->notifications->dispatch('subscription.request_rejected', [
            'tenant' => $subscriptionRequest->tenant,
            'title' => 'Permintaan langganan ditolak',
            'body' => 'Permintaan '.$subscriptionRequest->type.' Anda belum dapat diproses. Hubungi admin untuk detail.',
            'payload' => ['request_id' => $subscriptionRequest->getKey()],
        ]);

        return back()->with('success', 'Permintaan ditolak.');
    }

    /**
     * Webhook gateway: HMAC-SHA256 atas raw body, secret di SAAS_WEBHOOK_SECRET.
     * Secret tidak pernah di-log; signature mismatch = 401 generik.
     */
    public function webhook(Request $request, string $provider)
    {
        if ($provider === 'midtrans') {
            return $this->midtransWebhook($request);
        }

        $secret = (string) config('saas.webhook_secret', '');
        $sig = (string) $request->header('X-Saas-Signature', '');
        if ($secret === '' || $sig === '') {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }
        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        if (! hash_equals($expected, $sig)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }
        $data = $request->validate([
            'invoice_number' => 'required|string',
            'reference' => 'required|string',
            'amount' => 'required|integer|min:1',
            'status' => 'required|in:paid,failed',
        ]);
        $invoice = SubscriptionInvoice::where('number', $data['invoice_number'])->first();
        if (! $invoice || (int) $invoice->amount !== (int) $data['amount']) {
            return response()->json(['message' => 'Invoice tidak valid.'], 422);
        }
        return $this->applyGatewayPayment($provider, $data, $request, $invoice);
    }

    private function midtransWebhook(Request $request)
    {
        $serverKey = (string) config('saas.midtrans_server_key', '');
        if ($serverKey === '') {
            return response()->json(['message' => 'Provider nonaktif.'], 401);
        }
        $data = $request->validate([
            'order_id' => 'required|string',
            'status_code' => 'required|string',
            'gross_amount' => 'required|string',
            'signature_key' => 'required|string',
            'transaction_status' => 'required|string',
        ]);
        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$serverKey);
        if (! hash_equals($expected, strtolower($data['signature_key']))) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }
        $paidStatuses = ['capture', 'settlement'];
        $status = in_array($data['transaction_status'], $paidStatuses, true) ? 'paid' : 'failed';
        return $this->applyGatewayPayment('midtrans', [
            'invoice_number' => $data['order_id'],
            'reference' => $data['order_id'].'/'.$data['status_code'],
            'amount' => (int) $data['gross_amount'],
            'status' => $status,
        ], $request);
    }

    private function applyGatewayPayment(string $provider, array $data, Request $request, ?SubscriptionInvoice $preloaded = null)
    {
        $invoice = $preloaded ?? SubscriptionInvoice::where('number', $data['invoice_number'])->first();
        if (! $invoice || (int) $invoice->amount !== (int) $data['amount']) {
            return response()->json(['message' => 'Invoice tidak valid.'], 422);
        }
        if ($invoice->status === 'paid' && $data['status'] === 'paid') {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }
        DB::transaction(function () use ($invoice, $data, $provider, $request) {
            SubscriptionPayment::create([
                'subscription_invoice_id' => $invoice->getKey(),
                'provider_code' => substr($provider, 0, 40),
                'reference' => $data['reference'],
                'amount' => $data['amount'],
                'status' => $data['status'] === 'paid' ? 'verified' : 'failed',
                'payload' => json_encode($request->except(['signature', 'signature_key'])),
                'verified_at' => $data['status'] === 'paid' ? now() : null,
            ]);
            if ($data['status'] === 'paid') {
                $invoice->update(['status' => 'paid', 'paid_at' => now()]);
                $sub = Subscription::find($invoice->subscription_id);
                $sub->update([
                    'status' => 'active',
                    'current_period_ends_at' => ($sub->billing_cycle === 'yearly' ? now()->addYear() : ($sub->billing_cycle === 'quarterly' ? now()->addMonths(3) : now()->addMonth())),
                    'grace_ends_at' => null,
                ]);
                Tenant::where('id', $sub->tenant_id)->update(['subscription_status' => 'active']);
                $this->resellers->commissionForInvoice($invoice);
                if ($invoice->purpose === 'plan_checkout' && $invoice->target_plan_id) {
                    app(SubscriptionService::class)->activateCheckout($invoice);
                }
            }
            SaasAuditLog::create(['tenant_id' => $invoice->subscription->tenant_id, 'action' => 'billing.webhook', 'detail' => $provider.':'.$data['status'].' '.$invoice->number, 'ip' => $request->ip()]);
        });
        if ($data['status'] === 'paid') {
            $this->notifications->dispatch('payment.received', [
                'tenant' => Tenant::find($invoice->subscription?->tenant_id),
                'title' => 'Pembayaran diterima',
                'body' => 'Pembayaran invoice '.$invoice->number.' sebesar Rp'.number_format($invoice->amount).' diterima via '.$provider.'.',
                'payload' => ['invoice_id' => $invoice->getKey()],
            ]);
        } elseif ($data['status'] === 'failed') {
            $this->notifications->dispatch('payment.failed', [
                'tenant' => Tenant::find($invoice->subscription?->tenant_id),
                'title' => 'Pembayaran gagal',
                'body' => 'Pembayaran invoice '.$invoice->number.' gagal. Silakan coba lagi.',
                'payload' => ['invoice_id' => $invoice->getKey()],
            ]);
        }

        return response()->json(['ok' => true]);
    }
}
