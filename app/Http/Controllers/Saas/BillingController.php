<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\BillingCoupon;
use App\Models\Saas\BillingCreditNote;
use App\Models\Saas\ResellerCommission;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasPaymentGateway;
use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionPayment;
use App\Models\Saas\SubscriptionRequest;
use App\Models\Saas\Tenant;
use App\Services\Saas\BillingService;
use App\Services\Saas\NotificationService;
use App\Services\Saas\Payment\PaymentGatewayManager;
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

        $gatewayManager = app(PaymentGatewayManager::class);
        $gateways = SaasPaymentGateway::where('active', true)
            ->orderByDesc('is_default')->orderBy('name')->get()
            ->filter(fn (SaasPaymentGateway $g) => $gatewayManager->checkoutDriver($g->code) !== null)->values();

        return view('saas.billing', [
            'wallets' => \App\Models\Saas\TenantWallet::with('tenant')->orderByDesc('balance')->get(),
            'walletTenants' => Tenant::orderBy('company_name')->get(['id', 'company_name', 'slug']),
            'gateways' => $gateways,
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

    /**
     * Buat pembayaran langsung untuk invoice SaaS lewat payment gateway yang
     * aktif dan dikonfigurasi admin (tidak ada provider/channel yang di-hardcode).
     * Idempoten: bila link pending gateway yang sama sudah ada, link dipakai ulang.
     */
    public function payInvoice(Request $request, SubscriptionInvoice $invoice, PaymentGatewayManager $gateways)
    {
        if ($invoice->status === 'paid') {
            return back()->withErrors(['payment' => 'Invoice '.$invoice->number.' sudah lunas.']);
        }
        $data = $request->validate([
            'gateway' => 'nullable|string|max:60',
            'channel' => 'nullable|string|max:30',
        ]);

        $requested = strtolower(trim((string) ($data['gateway'] ?? '')));
        $gateway = $requested !== ''
            ? SaasPaymentGateway::where('code', $requested)->where('active', true)->first()
            : SaasPaymentGateway::defaultGateway();
        if (! $gateway) {
            return back()->withErrors(['payment' => 'Belum ada payment gateway aktif. Atur dulu di menu Payment Gateway.']);
        }

        $driver = $gateways->checkoutDriver($gateway->code);
        if (! $driver) {
            return back()->withErrors(['payment' => 'Gateway '.$gateway->name.' tidak mendukung pembuatan link pembayaran langsung.']);
        }

        $channel = strtoupper(trim((string) ($data['channel'] ?? '')));
        if ($channel === '') {
            $channel = strtoupper(trim((string) $gateway->default_channel));
        }
        if ($channel === '') {
            return back()->withErrors(['channel' => 'Channel pembayaran belum dipilih dan gateway '.$gateway->name.' belum memiliki default channel.']);
        }
        if (! preg_match('/^[A-Z0-9_\-]{2,30}$/', $channel)) {
            return back()->withErrors(['channel' => 'Kode channel pembayaran tidak valid.']);
        }

        $existing = $invoice->payments()->where('status', 'pending')->where('provider_code', $gateway->code)->latest('id')->first();
        $existingPayload = $existing ? json_decode((string) $existing->payload, true) : null;
        if ($existing && is_array($existingPayload) && ! empty($existingPayload['pay_url']) && ! empty($existing->reference)) {
            return back()->with('success', 'Link pembayaran '.$gateway->name.' untuk invoice '.$invoice->number.' sudah tersedia.')
                ->with('payment_url', $existingPayload['pay_url']);
        }

        $invoice->loadMissing('subscription.tenant', 'productItems');
        $tenant = $invoice->subscription?->tenant;
        $items = $invoice->productItems->map(fn ($item) => [
            'name' => (string) $item->description,
            'price' => (int) $item->amount,
            'quantity' => 1,
        ])->values()->all();
        if ($items === []) {
            $items = [[
                'name' => 'Langganan SAAS CORE '.$invoice->number,
                'price' => (int) $invoice->amount,
                'quantity' => 1,
            ]];
        }

        $result = $driver->createPayment([
            'method' => $channel,
            'merchant_ref' => $invoice->number,
            'amount' => (int) $invoice->amount,
            'customer_name' => $invoice->company_name_snapshot ?: ($tenant?->company_name ?: 'Pelanggan'),
            'customer_email' => (string) ($tenant?->owner_email ?? ''),
            'customer_phone' => '',
            'order_items' => $items,
            'callback_url' => url('/api/v1/webhooks/saas/'.$gateway->code),
            'return_url' => route('saas.billing'),
            'expired_time' => ($invoice->due_at && $invoice->due_at->isFuture()) ? $invoice->due_at->timestamp : now()->addDay()->timestamp,
        ]);

        if (empty($result['success'])) {
            return back()->withErrors(['payment' => 'Gagal membuat transaksi '.$gateway->name.': '.($result['message'] ?? 'unknown error')]);
        }

        $payUrl = $result['pay_url'] ?? $result['checkout_url'] ?? null;
        $payload = [
            'gateway_code' => $gateway->code,
            'driver' => $gateway->driver,
            'reference' => $result['reference'] ?? null,
            'pay_url' => $result['pay_url'] ?? null,
            'checkout_url' => $result['checkout_url'] ?? null,
            'channel' => $channel,
            'status' => $result['data']['status'] ?? null,
            'expires_at' => $result['data']['expired_at'] ?? null,
        ];

        DB::connection('central')->transaction(function () use ($invoice, $payload, $result, $gateway, $channel, $tenant) {
            $payment = SubscriptionPayment::where('subscription_invoice_id', $invoice->getKey())
                ->where('status', 'pending')->latest('id')->first();
            if ($payment) {
                $payment->update([
                    'provider_code' => $gateway->code,
                    'reference' => $result['reference'] ?? null,
                    'payload' => json_encode($payload),
                ]);
            } else {
                SubscriptionPayment::create([
                    'subscription_invoice_id' => $invoice->getKey(),
                    'provider_code' => $gateway->code,
                    'reference' => $result['reference'] ?? null,
                    'amount' => (int) $invoice->amount,
                    'currency' => $invoice->currency ?: 'IDR',
                    'status' => 'pending',
                    'payload' => json_encode($payload),
                ]);
            }
            SaasAuditLog::create([
                'tenant_id' => $tenant?->getKey(),
                'saas_user_id' => Auth::guard('saas')->id(),
                'action' => 'billing.payment_initiated',
                'detail' => 'Transaksi '.$gateway->name.' dibuat untuk invoice '.$invoice->number.' via channel '.$channel.'.',
                'ip' => request()->ip(),
            ]);
        });

        return back()->with('success', 'Transaksi '.$gateway->name.' berhasil dibuat'.(! empty($result['reference']) ? ' (ref '.$result['reference'].')' : '').'.')
            ->with('payment_url', $payUrl);
    }

    public function topupWallet(Request $request, \App\Services\Saas\WalletService $wallets)
    {
        $data = $request->validate([
            'tenant_id' => 'required|exists:central.tenants,id',
            'amount' => 'required|integer|min:1|max:100000000000',
            'note' => 'nullable|string|max:500',
        ]);
        $tenant = Tenant::findOrFail($data['tenant_id']);
        $wallets->credit($tenant, (int) $data['amount'], 'topup', $data['note'] ?? null, Auth::guard('saas')->id());

        return back()->with('success', 'Saldo wallet '.$tenant->company_name.' ditambah Rp'.number_format((int) $data['amount']).'.');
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
        $tenant = $invoice->subscription?->tenant;
        $brand = $tenant
            ? app(\App\Services\Saas\WhiteLabelService::class)->brandForTenant($tenant)
            : \App\Services\Saas\WhiteLabelService::DEFAULT_BRAND;

        return Pdf::loadView('saas.invoice-pdf', ['invoice' => $invoice, 'brand' => $brand])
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
     * Webhook gateway via provider adapter (HMAC generic / Midtrans).
     * Signature, nominal, currency, replay/duplicate dilindungi server-side.
     */
    public function webhook(Request $request, string $provider, \App\Services\Saas\Payment\PaymentGatewayManager $gateways)
    {
        $adapter = $gateways->adapter($provider);
        if (! $adapter) {
            return response()->json(['message' => 'Provider tidak dikenal.'], 404);
        }
        $data = $adapter->verifyWebhook($request);

        return $this->applyGatewayPayment($adapter->name(), $data, $request);
    }

    private function applyGatewayPayment(string $provider, array $data, Request $request, ?SubscriptionInvoice $preloaded = null)
    {
        $invoice = $preloaded ?? SubscriptionInvoice::where('number', $data['invoice_number'])->first();
        if (! $invoice || (int) $invoice->amount !== (int) $data['amount']) {
            return response()->json(['message' => 'Invoice tidak valid.'], 422);
        }
        $invoiceCurrency = strtoupper((string) ($invoice->currency ?? 'IDR'));
        if (strtoupper((string) ($data['currency'] ?? 'IDR')) !== $invoiceCurrency) {
            return response()->json(['message' => 'Currency tidak sesuai dengan invoice.'], 422);
        }
        $eventKey = $data['event_key'] ?? (($data['reference'] ?? $data['invoice_number']).'|'.$invoice->number.'|'.$data['status']);
        if (\App\Models\Saas\PaymentWebhookEvent::where('provider', $provider)->where('event_key', $eventKey)->exists()) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }
        if ($invoice->status === 'paid' && $data['status'] === 'paid') {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }
        DB::transaction(function () use ($invoice, $data, $provider, $request, $eventKey) {
            \App\Models\Saas\PaymentWebhookEvent::create([
                'provider' => $provider, 'event_key' => $eventKey,
                'subscription_invoice_id' => $invoice->getKey(),
                'status' => 'processed', 'payload' => $request->except(['signature', 'signature_key']),
            ]);
            $payment = SubscriptionPayment::where('subscription_invoice_id', $invoice->getKey())
                ->where('status', 'pending')
                ->where(function ($query) use ($provider, $data) {
                    $query->where('provider_code', $provider)
                        ->orWhereNull('reference')
                        ->orWhere('reference', $data['reference'] ?? '');
                })
                ->latest('id')->first();
            $fields = [
                'provider_code' => substr($provider, 0, 40),
                'reference' => $data['reference'],
                'amount' => $data['amount'],
                'currency' => strtoupper((string) ($data['currency'] ?? 'IDR')),
                'status' => $data['status'] === 'paid' ? 'verified' : 'failed',
                'payload' => json_encode($request->except(['signature', 'signature_key'])),
                'verified_at' => $data['status'] === 'paid' ? now() : null,
            ];
            if ($payment) {
                $payment->update($fields);
            } else {
                SubscriptionPayment::create($fields + ['subscription_invoice_id' => $invoice->getKey()]);
            }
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
