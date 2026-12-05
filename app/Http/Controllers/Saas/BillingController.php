<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function index()
    {
        return view('saas.billing', [
            'invoices' => SubscriptionInvoice::with('payments')->latest()->paginate(20),
            'payments' => SubscriptionPayment::latest()->limit(50)->get(),
        ]);
    }

    public function storeInvoice(Request $request)
    {
        $data = $request->validate([
            'subscription_id' => 'required|exists:central.subscriptions,id',
            'amount' => 'required|integer|min:1',
            'due_days' => 'required|integer|min:1|max:60',
        ]);
        $sub = Subscription::findOrFail($data['subscription_id']);
        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $sub->getKey(),
            'number' => 'INV-'.now()->format('Ymd').'-'.strtoupper(substr(md5(uniqid()), 0, 6)),
            'amount' => $data['amount'],
            'status' => 'pending',
            'due_at' => now()->addDays($data['due_days']),
        ]);
        SubscriptionPayment::create([
            'subscription_invoice_id' => $invoice->getKey(),
            'provider_code' => 'manual', 'amount' => $data['amount'], 'status' => 'pending',
        ]);
        return back()->with('success', 'Invoice '.$invoice->number.' dibuat.');
    }

    public function verifyPayment(SubscriptionPayment $payment)
    {
        DB::transaction(function () use ($payment) {
            $payment->update(['status' => 'verified', 'verified_at' => now()]);
            $invoice = $payment->invoice ?? SubscriptionInvoice::find($payment->subscription_invoice_id);
            $invoice->update(['status' => 'paid', 'paid_at' => now()]);
            $sub = Subscription::find($invoice->subscription_id);
            $sub->update([
                'status' => 'active',
                'current_period_ends_at' => ($sub->billing_cycle === 'yearly' ? now()->addYear() : now()->addMonth()),
                'grace_ends_at' => null,
            ]);
            \App\Models\Saas\Tenant::where('id', $sub->tenant_id)->update(['subscription_status' => 'active']);
            SaasAuditLog::create([
                'tenant_id' => $sub->tenant_id, 'saas_user_id' => Auth::guard('saas')->id(),
                'action' => 'billing.payment_verified', 'detail' => 'Invoice '.$invoice->number.' lunas.',
            ]);
        });
        return back()->with('success', 'Pembayaran diverifikasi, langganan aktif.');
    }

    /**
     * Webhook gateway: HMAC-SHA256 atas raw body, secret di SAAS_WEBHOOK_SECRET.
     * Secret tidak pernah di-log; signature mismatch = 401 generik.
     */
    public function webhook(Request $request, string $provider)
    {
        // Adapter provider konkret (terverifikasi kriptografis).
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

    /**
     * Notifikasi Midtrans: signature_key = SHA512(order_id + status_code
     * + gross_amount + serverKey). Butuh MIDTRANS_SERVER_KEY di env.
     */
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
                    'current_period_ends_at' => ($sub->billing_cycle === 'yearly' ? now()->addYear() : now()->addMonth()),
                    'grace_ends_at' => null,
                ]);
                \App\Models\Saas\Tenant::where('id', $sub->tenant_id)->update(['subscription_status' => 'active']);
            }
            SaasAuditLog::create(['tenant_id' => $invoice->subscription->tenant_id, 'action' => 'billing.webhook', 'detail' => $provider.':'.$data['status'].' '.$invoice->number, 'ip' => $request->ip()]);
        });
        return response()->json(['ok' => true]);
    }
}
