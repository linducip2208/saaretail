<?php

namespace Tests\Feature;

use App\Models\ExchangeRate;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\CurrencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiCurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner Currency', 'email' => 'owner@currency.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function seedCatalog(): array
    {
        $owner = $this->owner();
        $outlet = Outlet::create(['name' => 'Outlet FX', 'code' => 'FX', 'active' => true]);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $product = Product::create([
            'name' => 'Produk FX', 'slug' => 'produk-fx', 'sku' => 'FX-1', 'barcode' => '8990000000777',
            'cost_price' => 100000, 'selling_price' => 160000, 'current_stock' => 50, 'active' => true,
        ]);

        return [$owner, $outlet, $pm, $product];
    }

    public function test_currency_service_converts_using_latest_effective_rate(): void
    {
        ExchangeRate::create(['currency' => 'USD', 'rate' => 15000, 'effective_date' => now()->subDays(3)->toDateString()]);
        ExchangeRate::create(['currency' => 'USD', 'rate' => 16000, 'effective_date' => now()->toDateString()]);
        ExchangeRate::create(['currency' => 'USD', 'rate' => 20000, 'effective_date' => now()->addDay()->toDateString()]);
        ExchangeRate::create(['currency' => 'SGD', 'rate' => 12000, 'effective_date' => now()->toDateString()]);

        $svc = app(CurrencyService::class);
        $this->assertSame(1.0, $svc->rate('IDR'));
        $this->assertSame(16000.0, $svc->rate('USD'));
        $this->assertSame(15000.0, $svc->rate('USD', now()->subDays(2)->toDateString()));
        $this->assertNull($svc->rate('EUR'));
        $this->assertSame(160000.0, $svc->convert(10, 'USD', 'IDR'));
        $this->assertSame(10.0, $svc->convert(160000, 'IDR', 'USD'));
        $this->assertSame(13.33, $svc->convert(10, 'USD', 'SGD'));
        $this->assertNull($svc->convert(10, 'EUR', 'IDR'));
        $codes = array_column($svc->currencies(), 'currency');
        $this->assertSame(['SGD', 'USD'], $codes);
    }

    public function test_pos_checkout_foreign_currency_uses_server_rate_and_stores_conversion(): void
    {
        ExchangeRate::create(['currency' => 'USD', 'rate' => 16000, 'effective_date' => now()->toDateString()]);
        [$owner, $outlet, $pm, $product] = $this->seedCatalog();

        // Bayar USD 15 untuk total Rp 160.000 -> lunas, kembalian USD 5 (Rp 80.000).
        $res = $this->actingAs($owner)->postJson('/pos/checkout', [
            'outlet_id' => $outlet->id,
            'items' => [['id' => $product->id, 'qty' => 1, 'price' => 1]],
            'payment_method_id' => $pm->id,
            'paid_amount' => 15,
            'currency' => 'USD',
            'use_tax' => false,
            'client_uuid' => 'fx-usd-1',
        ]);
        $res->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('currency', 'USD');
        $this->assertEquals(16000, $res->json('exchange_rate'));
        $this->assertEquals(160000, $res->json('total'));
        $this->assertEquals(240000, $res->json('paid_base'));
        $this->assertEquals(5, $res->json('change'));
        $this->assertEquals(80000, $res->json('change_base'));

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('USD', $order->currency);
        $this->assertEquals(16000, (float) $order->exchange_rate);
        $this->assertEquals(160000, (float) $order->total_amount);
        $this->assertSame('paid', $order->payment_status);
        // Nominal payment disimpan dalam rupiah (base) untuk akuntansi.
        $payment = Payment::where('order_id', $order->id)->firstOrFail();
        $this->assertEquals(240000, (float) $payment->amount);

        // Struk menampilkan kurs & nominal mata uang asing.
        $this->actingAs($owner)->get('/app/orders/'.$order->id.'/receipt')
            ->assertOk()->assertSee('Kurs USD', false)->assertSee('15,00 USD', false);

        // Mata uang tanpa kurs ditolak (tidak fallback diam-diam ke IDR).
        $this->actingAs($owner)->postJson('/pos/checkout', [
            'outlet_id' => $outlet->id,
            'items' => [['id' => $product->id, 'qty' => 1, 'price' => 1]],
            'payment_method_id' => $pm->id,
            'paid_amount' => 10,
            'currency' => 'EUR',
            'use_tax' => false,
        ])->assertStatus(422)->assertJsonValidationErrors('currency');

        // Default tanpa currency tetap IDR rate 1 (perilaku lama tidak berubah).
        $idrRes = $this->actingAs($owner)->postJson('/pos/checkout', [
            'outlet_id' => $outlet->id,
            'items' => [['id' => $product->id, 'qty' => 1, 'price' => 1]],
            'payment_method_id' => $pm->id,
            'paid_amount' => 200000,
            'use_tax' => false,
        ]);
        $idrRes->assertOk()->assertJsonPath('currency', 'IDR');
        $this->assertEquals(40000, $idrRes->json('change'));
        $last = Order::latest('id')->firstOrFail();
        $this->assertSame('IDR', $last->currency);
        $this->assertEquals(1, (float) $last->exchange_rate);
    }
}
