<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\PaymentWebhookEvent;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\SaasPaymentGateway;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionPayment;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class TripayBillingTest extends SaasTestCase
{
    private function createTripayGateway(string $code = 'tripay-utama', bool $withCredentials = true): SaasPaymentGateway
    {
        return SaasPaymentGateway::create([
            'code' => $code,
            'driver' => 'tripay',
            'name' => 'Tripay Utama',
            'mode' => 'sandbox',
            'api_key_encrypted' => $withCredentials ? Crypt::encryptString('API-KEY-TRP') : null,
            'private_key_encrypted' => $withCredentials ? Crypt::encryptString('PRIVATE-KEY-TRP') : null,
            'merchant_code' => 'T12345',
            'default_channel' => 'QRIS',
            'active' => true,
            'is_default' => true,
        ]);
    }

    public function test_admin_creates_tripay_checkout_from_db_gateway_and_callback_activates_invoice_idempotently(): void
    {
        // Kosongkan fallback ENV: kredensial harus berasal dari gateway di database.
        config([
            'saas.tripay_api_key' => '', 'saas.tripay_private_key' => '', 'saas.tripay_merchant_code' => '',
            'saas.tripay_mode' => 'sandbox', 'saas.tripay_base_url' => '',
        ]);
        $gateway = $this->createTripayGateway();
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

        // Channel kosong -> memakai default_channel dari gateway DB (QRIS).
        $this->actingAs($super, 'saas')->post(route('saas.billing.pay', $invoice), ['gateway' => $gateway->code, 'channel' => ''])
            ->assertRedirect()->assertSessionHas('success')->assertSessionHas('payment_url', 'https://tripay.co.id/checkout/T12345REF001');

        $payment = SubscriptionPayment::where('subscription_invoice_id', $invoice->getKey())->firstOrFail();
        $this->assertSame($gateway->code, $payment->provider_code);
        $this->assertSame('T12345REF001', $payment->reference);
        $this->assertSame('pending', $payment->status);
        $payload = json_decode((string) $payment->payload, true);
        $this->assertSame('https://tripay.co.id/checkout/T12345REF001', $payload['pay_url']);
        $this->assertSame($gateway->code, $payload['gateway_code']);

        Http::assertSent(function ($request) use ($invoice, $gateway) {
            $expectedSig = hash_hmac('sha256', 'T12345'.$invoice->number.'99000', 'PRIVATE-KEY-TRP');

            return $request->url() === 'https://tripay.co.id/api-sandbox/transaction/create'
                && $request->hasHeader('Authorization', 'Bearer API-KEY-TRP')
                && $request['method'] === 'QRIS'
                && $request['merchant_ref'] === $invoice->number
                && (int) $request['amount'] === 99000
                && $request['signature'] === $expectedSig
                && str_ends_with((string) $request['callback_url'], '/api/v1/webhooks/saas/'.$gateway->code)
                && str_ends_with((string) $request['return_url'], '/saas/billing');
        });

        // Minta ulang saat link masih ada: tidak membuat transaksi HTTP baru.
        $this->actingAs($super, 'saas')->post(route('saas.billing.pay', $invoice), ['gateway' => $gateway->code])
            ->assertRedirect()->assertSessionHas('payment_url');
        Http::assertSentCount(1);

        // UI billing menampilkan link pembayaran dari payload (tanpa hardcode provider).
        $this->actingAs($super, 'saas')->get(route('saas.billing'))->assertOk()
            ->assertSee('Link Pembayaran', false)
            ->assertSee('https://tripay.co.id/checkout/T12345REF001', false)
            ->assertSee('Atur Payment Gateway', false);

        // Callback valid ke URL gateway code -> invoice lunas, subscription aktif.
        $callback = [
            'reference' => 'T12345REF001', 'merchant_ref' => 'INV-TRP-001', 'amount' => 99000,
            'status' => 'PAID', 'payment_method' => 'QRIS', 'total_fee' => 0,
        ];
        $body = json_encode($callback);
        $sig = hash_hmac('sha256', $body, 'PRIVATE-KEY-TRP');
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_CALLBACK_SIGNATURE' => $sig];
        $webhookUrl = '/api/v1/webhooks/saas/'.$gateway->code;

        $this->call('POST', $webhookUrl, [], [], [], $headers, $body)
            ->assertOk()->assertJsonPath('ok', true);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->verified_at);
        $this->assertSame('active', $sub->fresh()->status);
        $this->assertTrue(PaymentWebhookEvent::where('provider', $gateway->code)->where('subscription_invoice_id', $invoice->getKey())->exists());

        // Duplicate callback -> idempoten.
        $this->call('POST', $webhookUrl, [], [], [], $headers, $body)
            ->assertOk()->assertJsonPath('duplicate', true);
        $this->assertSame(1, SubscriptionPayment::where('subscription_invoice_id', $invoice->getKey())->count());
        $this->assertSame(1, PaymentWebhookEvent::where('provider', $gateway->code)->count());

        // Signature salah -> 401; invoice tidak berubah.
        $invoice2 = SubscriptionInvoice::create([
            'subscription_id' => $sub->getKey(), 'number' => 'INV-TRP-002', 'amount' => 99000,
            'currency' => 'IDR', 'status' => 'pending', 'due_at' => now()->addDays(7),
        ]);
        SubscriptionPayment::create([
            'subscription_invoice_id' => $invoice2->getKey(), 'provider_code' => $gateway->code,
            'reference' => 'T12345REF002', 'amount' => 99000, 'currency' => 'IDR', 'status' => 'pending',
        ]);
        $badBody = json_encode(['reference' => 'T12345REF002', 'merchant_ref' => 'INV-TRP-002', 'amount' => 99000, 'status' => 'PAID']);
        $this->call('POST', $webhookUrl, [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $badBody, 'SALAH'),
        ], $badBody)->assertStatus(401);
        $this->assertSame('pending', $invoice2->fresh()->status);

        // Status FAILED tercatat failed, invoice tetap pending.
        $failed = json_encode(['reference' => 'T12345REF002', 'merchant_ref' => 'INV-TRP-002', 'amount' => 99000, 'status' => 'FAILED']);
        $this->call('POST', $webhookUrl, [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $failed, 'PRIVATE-KEY-TRP'),
        ], $failed)->assertOk();
        $this->assertSame('pending', $invoice2->fresh()->status);
        $this->assertSame('failed', $invoice2->payments()->first()->status);

        // Nominal callback tidak sesuai invoice -> 422.
        $mismatch = json_encode(['reference' => 'T12345REF002', 'merchant_ref' => 'INV-TRP-002', 'amount' => 1000, 'status' => 'PAID']);
        $this->call('POST', $webhookUrl, [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $mismatch, 'PRIVATE-KEY-TRP'),
        ], $mismatch)->assertStatus(422);
    }

    public function test_admin_manages_gateways_with_encrypted_credentials_and_no_hardcoded_channel(): void
    {
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get(route('saas.gateways'))->assertOk()
            ->assertSee('Payment Gateway', false)
            ->assertSee('Tripay (closed payment)', false)
            ->assertSee('Manual / HMAC generik', false);

        $this->actingAs($super, 'saas')->post(route('saas.gateways.store'), [
            'code' => 'tripay-produksi', 'driver' => 'tripay', 'name' => 'Tripay Produksi',
            'mode' => 'production', 'base_url' => 'https://tripay.co.id/api',
            'api_key' => 'SECRET-API-KEY', 'private_key' => 'SECRET-PRIVATE-KEY', 'webhook_secret' => '',
            'merchant_code' => 'T777', 'default_channel' => 'qris', 'active' => 1, 'is_default' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $gateway = SaasPaymentGateway::where('code', 'tripay-produksi')->firstOrFail();
        $this->assertSame('tripay', $gateway->driver);
        $this->assertSame('QRIS', $gateway->default_channel);
        $this->assertNotSame('SECRET-API-KEY', $gateway->api_key_encrypted);
        $this->assertSame('SECRET-API-KEY', Crypt::decryptString($gateway->api_key_encrypted));
        $this->assertSame('SECRET-PRIVATE-KEY', Crypt::decryptString($gateway->private_key_encrypted));
        $this->assertTrue(SaasAuditLog::where('action', 'payment_gateway.created')->exists());

        // Secret tidak pernah ditampilkan di halaman admin.
        $this->actingAs($super, 'saas')->get(route('saas.gateways'))->assertOk()
            ->assertDontSee('SECRET-API-KEY', false)
            ->assertDontSee('SECRET-PRIVATE-KEY', false)
            ->assertSee('tripay-produksi', false);

        // Update tanpa mengisi secret: kredensial lama dipertahankan.
        $this->actingAs($super, 'saas')->patch(route('saas.gateways.update', $gateway), [
            'code' => 'tripay-produksi', 'driver' => 'tripay', 'name' => 'Tripay Produksi Baru',
            'mode' => 'production', 'base_url' => 'https://tripay.co.id/api',
            'api_key' => '', 'private_key' => '', 'webhook_secret' => '',
            'merchant_code' => 'T777', 'default_channel' => 'briva', 'active' => 1, 'is_default' => 1,
        ])->assertRedirect()->assertSessionHas('success');
        $gateway->refresh();
        $this->assertSame('Tripay Produksi Baru', $gateway->name);
        $this->assertSame('BRIVA', $gateway->default_channel);
        $this->assertSame('SECRET-API-KEY', Crypt::decryptString($gateway->api_key_encrypted));
        $this->assertTrue($gateway->is_default);

        // Driver tidak terdaftar di config ditolak.
        $this->actingAs($super, 'saas')->post(route('saas.gateways.store'), [
            'code' => 'driver-asing', 'driver' => 'tidak-ada', 'name' => 'Asing', 'active' => 1,
        ])->assertSessionHasErrors('driver');

        // Channel default kosong + request tanpa channel -> error, tanpa HTTP ke provider.
        $tenant = $this->makeTenant('toko_tripay_channel');
        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $tenant->activeSubscription->getKey(), 'number' => 'INV-TRP-NOCHAN',
            'amount' => 50000, 'currency' => 'IDR', 'status' => 'pending', 'due_at' => now()->addDay(),
        ]);
        $gateway->update(['default_channel' => null]);
        Http::fake();
        $this->actingAs($super, 'saas')->post(route('saas.billing.pay', $invoice), ['gateway' => $gateway->code])
            ->assertSessionHasErrors('channel');
        Http::assertNothingSent();
    }

    public function test_unconfigured_gateway_and_missing_credentials_are_safe(): void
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

        // Tidak ada gateway aktif di DB.
        $this->actingAs($super, 'saas')->post(route('saas.billing.pay', $invoice))
            ->assertSessionHasErrors('payment');
        Http::assertNothingSent();

        // Gateway ada tetapi kredensial kosong.
        $gateway = $this->createTripayGateway('tripay-tanpa-kredensial', false);
        $this->actingAs($super, 'saas')->post(route('saas.billing.pay', $invoice), ['gateway' => $gateway->code])
            ->assertSessionHasErrors('payment');
        Http::assertNothingSent();

        // Webhook gateway tanpa private key -> 401.
        $body = json_encode(['reference' => 'X', 'merchant_ref' => 'INV-TRP-NOCFG', 'amount' => 50000, 'status' => 'PAID']);
        $this->call('POST', '/api/v1/webhooks/saas/'.$gateway->code, [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_CALLBACK_SIGNATURE' => 'abc',
        ], $body)->assertStatus(401);
        $this->assertSame('pending', $invoice->fresh()->status);
    }
}
