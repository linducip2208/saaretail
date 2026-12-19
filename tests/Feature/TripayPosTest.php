<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Provider;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TripayPosTest extends TestCase
{
    use RefreshDatabase;

    protected function ctx(): array
    {
        $a = Outlet::create(['name' => 'Toko Tripay', 'code' => 'TRP1', 'active' => true]);
        $kasir = User::factory()->create(['role' => 'kasir']);
        $kasir->outlets()->attach($a->id);
        $provider = Provider::create([
            'name' => 'Tripay', 'type' => 'payment', 'api_format' => 'tripay',
            'base_url' => 'https://tripay.co.id/api-sandbox',
            'api_key_encrypted' => encrypt('POS-API-KEY'),
            'api_secret_encrypted' => encrypt('POS-PRIVATE-KEY'),
            'merchant_id' => 'T9999', 'is_active' => true,
        ]);
        $qris = PaymentMethod::create([
            'name' => 'QRIS Tripay', 'code' => 'QRIS', 'type' => 'online',
            'active' => true, 'provider_id' => $provider->getKey(), 'is_gateway' => true,
        ]);
        $product = Product::create([
            'name' => 'Produk Tripay', 'slug' => 'produk-tripay-'.uniqid(),
            'sku' => 'TRP'.strtoupper(substr(uniqid(), -6)),
            'barcode' => '899'.random_int(1000000000, 9999999999),
            'cost_price' => 3000, 'selling_price' => 5000, 'current_stock' => 100,
            'active' => true, 'outlet_id' => $a->getKey(),
        ]);
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $a->getKey(),
            'items' => [['product_id' => $product->getKey(), 'quantity' => 2]],
            'payments' => [],
            'use_tax' => false, 'skip_promo' => true,
        ], $kasir->getKey());

        return compact('a', 'kasir', 'provider', 'qris', 'product', 'order');
    }

    public function test_pos_tripay_create_transaction_and_callback_signature(): void
    {
        $c = $this->ctx();
        $order = $c['order'];
        $this->assertSame(10000.0, (float) $order->total_amount);

        Http::fake([
            'https://tripay.co.id/api-sandbox/transaction/create' => Http::response([
                'success' => true, 'message' => '',
                'data' => [
                    'reference' => 'TRP-POS-0001', 'merchant_ref' => $order->order_number,
                    'pay_url' => 'https://tripay.co.id/checkout/TRP-POS-0001',
                    'checkout_url' => 'https://tripay.co.id/checkout/TRP-POS-0001',
                    'status' => 'UNPAID',
                ],
            ], 200),
        ]);

        $token = $c['kasir']->createToken('tripay-test', ['pos-access'])->plainTextToken;
        $this->withHeaders(['Authorization' => 'Bearer '.$token])->postJson('/api/v1/payment/create', [
            'payment_method_id' => $c['qris']->getKey(),
            'order_number' => $order->order_number,
            'amount' => 10000,
            'method' => 'QRIS',
            'items' => [['name' => 'Produk Tripay', 'price' => 10000, 'quantity' => 1]],
        ])->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('redirect_url', 'https://tripay.co.id/checkout/TRP-POS-0001')
            ->assertJsonPath('reference', 'TRP-POS-0001');

        $expectedSig = hash_hmac('sha256', 'T9999'.$order->order_number.'10000', 'POS-PRIVATE-KEY');
        Http::assertSent(function ($request) use ($order, $expectedSig) {
            return $request->url() === 'https://tripay.co.id/api-sandbox/transaction/create'
                && $request->hasHeader('Authorization', 'Bearer POS-API-KEY')
                && $request['method'] === 'QRIS'
                && $request['merchant_ref'] === $order->order_number
                && (int) $request['amount'] === 10000
                && $request['signature'] === $expectedSig
                && str_contains((string) $request['callback_url'], '/api/v1/webhooks/QRIS');
        });

        // Callback valid.
        $payment = Payment::create([
            'order_id' => $order->getKey(), 'payment_method_id' => $c['qris']->getKey(),
            'amount' => 10000, 'status' => 'pending',
        ]);
        $callback = [
            'reference' => 'TRP-POS-0001', 'merchant_ref' => $order->order_number,
            'amount' => 10000, 'status' => 'PAID', 'payment_method' => 'QRIS',
        ];
        $body = json_encode($callback);
        $headers = [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $body, 'POS-PRIVATE-KEY'),
        ];
        $this->call('POST', '/api/v1/webhooks/QRIS', [], [], [], $headers, $body)
            ->assertOk()->assertJsonPath('success', true)->assertJsonPath('status', 'success');
        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);

        // Replay FAILED setelah sukses tidak boleh menurunkan status.
        $replay = json_encode(['reference' => 'TRP-POS-0001', 'merchant_ref' => $order->order_number, 'amount' => 10000, 'status' => 'FAILED']);
        $this->call('POST', '/api/v1/webhooks/QRIS', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $replay, 'POS-PRIVATE-KEY'),
        ], $replay)->assertOk()->assertJsonPath('ignored', 'replay');
        $this->assertSame('success', $payment->fresh()->status);

        // Signature salah ditolak.
        $this->call('POST', '/api/v1/webhooks/QRIS', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $body, 'SALAH'),
        ], $body)->assertStatus(401);

        // Preset Tripay memakai format tripay (bukan qr-static generik).
        $presets = Provider::presets();
        $this->assertSame('tripay', $presets['tripay']['api_format'] ?? null);
    }

    public function test_pos_tripay_incomplete_credentials_fails_safely(): void
    {
        $c = $this->ctx();
        $c['provider']->update(['api_secret_encrypted' => null]);
        Http::fake();
        $token = $c['kasir']->createToken('tripay-test-2', ['pos-access'])->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])->postJson('/api/v1/payment/create', [
            'payment_method_id' => $c['qris']->getKey(),
            'order_number' => $c['order']->order_number,
            'amount' => 10000,
            'method' => 'QRIS',
        ])->assertOk()->assertJsonPath('success', false);
        Http::assertNothingSent();
    }
}
