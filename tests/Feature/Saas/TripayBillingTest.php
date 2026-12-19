<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\PaymentWebhookEvent;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionPayment;
use Illuminate\Support\Facades\Http;

class TripayBillingTest extends SaasTestCase
{
    private function configureTripay(): void
    {
        config([
            'saas.tripay_mode' => 'sandbox',
            'saas.tripay_api_key' => 'API-KEY-TRP',
            'saas.tripay_private_key' => 'PRIVATE-KEY-TRP',
            'saas.tripay_merchant_code' => 'T12345',
            'saas.tripay_base_url' => '',
        ]);
    }

    public function test_admin_creates_tripay_checkout_and_callback_activates_invoice_idempotently(): void
    {
        $this->configureTripay();
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_tripay');
        $sub = $tenant->activeSubscription;

        Http::fake([
            'https://tripay.co.id/api-sandbox/transaction/create' => Http::response([
                'success' => true,
                'message' => '',
                'data' => [
                    'reference' => 'T12345REF001',
                    'merchant_ref' => 'INV-TRP-001',
                    'pay_url' => 'https://tripay.co.id/checkout/T12345REF001',
                    'checkout_url' => 'https://tripay.co.id/checkout/T12345REF001',
                    'status' => 'UNPAID',
                ],
            ], 200),
        ]);

        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $sub->getKey(), 'number' => 'INV-TRP-001', 'amount' => 99000,
            'currency' => 'IDR', 'status' => 'pending', 'due_at' => now()->addDays(7),
            'notes' => 'Langganan SAAS CORE',
        ]);

        // Belum ada payment: method membuat SubscriptionPayment pending Tripay.
        $this->actingAs($super, 'saas')->post(route('saas.billing.tripay', $invoice), ['method' => 'QRIS'])
            ->assertRedirect()->assertSessionHas('success')->assertSessionHas('tripay_pay_url', 'https://tripay.co.id/checkout/T12345REF001');

        $payment = SubscriptionPayment::where('subscription_invoice_id', $invoice->getKey())->firstOrFail();
        $this->assertSame('tripay', $payment->provider_code);
        $this->assertSame('T12345REF001', $payment->reference);
        $this->assertSame('pending', $payment->status);
        $payload = json_decode((string) $payment->payload, true);
        $this->assertSame('https://tripay.co.id/checkout/T12345REF001', $payload['pay_url']);

        Http::assertSent(function ($request) use ($invoice) {
            $expectedSig = hash_hmac('sha256', 'T12345'.$invoice->number.'99000', 'PRIVATE-KEY-TRP');

            return $request->url() === 'https://tripay.co.id/api-sandbox/transaction/create'
                && $request->hasHeader('Authorization', 'Bearer API-KEY-TRP')
                && $request['method'] === 'QRIS'
                && $request['merchant_ref'] === $invoice->number
                && (int) $request['amount'] === 99000
                && $request['signature'] === $expectedSig
                && str_ends_with((string) $request['callback_url'], '/api/v1/webhooks/saas/tripay')
                && str_ends_with((string) $request['return_url'], '/saas/billing');
        });

        // Minta ulang saat link masih ada: tidak membuat transaksi HTTP baru.
        $this->actingAs($super, 'saas')->post(route('saas.billing.tripay', $invoice), ['method' => 'QRIS'])
            ->assertRedirect()->assertSessionHas('tripay_pay_url');
        Http::assertSentCount(1);

        // UI billing menampilkan link bayar Tripay dari payload payment.
        auth('saas')->logout();
        $portal = $this->actingAs($super, 'saas')->get(route('saas.billing'))->assertOk()
            ->assertSee('Link Tripay', false)
            ->assertSee('https://tripay.co.id/checkout/T12345REF001', false);

        // Callback valid -> invoice lunas, subscription aktif, event tersimpan.
        $callback = [
            'reference' => 'T12345REF001', 'merchant_ref' => 'INV-TRP-001', 'amount' => 99000,
            'status' => 'PAID', 'payment_method' => 'QRIS', 'total_fee' => 0,
        ];
        $body = json_encode($callback);
        $sig = hash_hmac('sha256', $body, 'PRIVATE-KEY-TRP');
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_CALLBACK_SIGNATURE' => $sig];

        $this->call('POST', '/api/v1/webhooks/saas/tripay', [], [], [], $headers, $body)
            ->assertOk()->assertJsonPath('ok', true);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->verified_at);
        $this->assertSame('active', $sub->fresh()->status);
        $this->assertTrue(PaymentWebhookEvent::where('provider', 'tripay')->where('subscription_invoice_id', $invoice->getKey())->exists());

        // Duplicate callback -> idempoten.
        $this->call('POST', '/api/v1/webhooks/saas/tripay', [], [], [], $headers, $body)
            ->assertOk()->assertJsonPath('duplicate', true);
        $this->assertSame(1, SubscriptionPayment::where('subscription_invoice_id', $invoice->getKey())->count());
        $this->assertSame(1, PaymentWebhookEvent::where('provider', 'tripay')->count());

        // Signature salah -> 401; invoice tidak berubah.
        $invoice2 = SubscriptionInvoice::create([
            'subscription_id' => $sub->getKey(), 'number' => 'INV-TRP-002', 'amount' => 99000,
            'currency' => 'IDR', 'status' => 'pending', 'due_at' => now()->addDays(7),
        ]);
        SubscriptionPayment::create([
            'subscription_invoice_id' => $invoice2->getKey(), 'provider_code' => 'tripay',
            'reference' => 'T12345REF002', 'amount' => 99000, 'currency' => 'IDR', 'status' => 'pending',
        ]);
        $badBody = json_encode(['reference' => 'T12345REF002', 'merchant_ref' => 'INV-TRP-002', 'amount' => 99000, 'status' => 'PAID']);
        $this->call('POST', '/api/v1/webhooks/saas/tripay', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $badBody, 'SALAH'),
        ], $badBody)->assertStatus(401);
        $this->assertSame('pending', $invoice2->fresh()->status);

        // Status FAILED tercatat failed, invoice tetap pending.
        $failed = ['reference' => 'T12345REF002', 'merchant_ref' => 'INV-TRP-002', 'amount' => 99000, 'status' => 'FAILED'];
        $failedBody = json_encode($failed);
        $this->call('POST', '/api/v1/webhooks/saas/tripay', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $failedBody, 'PRIVATE-KEY-TRP'),
        ], $failedBody)->assertOk();
        $this->assertSame('pending', $invoice2->fresh()->status);
        $this->assertSame('failed', $invoice2->payments()->first()->status);

        // Nominal callback tidak sesuai invoice -> 422.
        $mismatch = ['reference' => 'T12345REF002', 'merchant_ref' => 'INV-TRP-002', 'amount' => 1000, 'status' => 'PAID'];
        $mismatchBody = json_encode($mismatch);
        $this->call('POST', '/api/v1/webhooks/saas/tripay', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $mismatchBody, 'PRIVATE-KEY-TRP'),
        ], $mismatchBody)->assertStatus(422);
    }

    public function test_tripay_missing_configuration_and_unconfigured_webhook_are_safe(): void
    {
        config([
            'saas.tripay_api_key' => '', 'saas.tripay_private_key' => '', 'saas.tripay_merchant_code' => '',
            'saas.tripay_base_url' => '',
        ]);
        Http::fake();
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_tripay_kosong');
        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $tenant->activeSubscription->getKey(), 'number' => 'INV-TRP-NOCFG',
            'amount' => 50000, 'currency' => 'IDR', 'status' => 'pending', 'due_at' => now()->addDay(),
        ]);

        $this->actingAs($super, 'saas')->post(route('saas.billing.tripay', $invoice))
            ->assertSessionHasErrors('tripay');
        Http::assertNothingSent();
        $this->assertSame(0, SubscriptionPayment::where('subscription_invoice_id', $invoice->getKey())->where('provider_code', 'tripay')->count());

        auth('saas')->logout();
        $body = json_encode(['reference' => 'X', 'merchant_ref' => 'INV-TRP-NOCFG', 'amount' => 50000, 'status' => 'PAID']);
        $this->call('POST', '/api/v1/webhooks/saas/tripay', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_CALLBACK_SIGNATURE' => 'abc',
        ], $body)->assertStatus(401);
        $this->assertSame('pending', $invoice->fresh()->status);
    }
}
