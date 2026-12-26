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

    public function test_exchange_rate_sync_from_external_api_command_and_ui(): void
    {
        $owner = $this->owner();
        config([
            'saas.exchange_rate_sync.url' => 'https://kurs.contoh.id/latest',
            'saas.exchange_rate_sync.api_key' => 'rahasia-kurs',
            'saas.exchange_rate_sync.key_param' => 'apikey',
            'saas.exchange_rate_sync.rates_path' => 'rates',
        ]);
        $idrRate = 16000;
        \Illuminate\Support\Facades\Http::fake(function ($request) use (&$idrRate) {
            return \Illuminate\Support\Facades\Http::response([
                'base' => 'USD',
                'rates' => ['USD' => 1, 'IDR' => $idrRate, 'SGD' => 1.25, 'JPY' => 100],
            ], 200);
        });

        // Tombol UI: sinkron kurs lewat controller (izin create-finance).
        $this->actingAs($owner)->post(route('finance.rates.sync'))
            ->assertRedirect('/app/exchange-rates')->assertSessionHas('success');
        $usd = ExchangeRate::where('currency', 'USD')->firstOrFail();
        $sgd = ExchangeRate::where('currency', 'SGD')->firstOrFail();
        $this->assertEquals(16000, (float) $usd->rate);
        $this->assertEquals(12800, (float) $sgd->rate); // 16000 / 1.25
        $this->assertNull(ExchangeRate::where('currency', 'IDR')->first());
        $this->assertEqualsWithDelta(160, (float) ExchangeRate::where('currency', 'JPY')->value('rate'), 0.001);
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => str_contains($request->url(), 'apikey=rahasia-kurs'));

        // Command artisan memakai service yang sama + memperbarui kurs tanggal sama (upsert).
        $idrRate = 16500;
        $this->artisan('finance:sync-rates')->assertSuccessful();
        $this->assertEquals(16500, (float) $usd->fresh()->rate);
        $this->assertSame(1, ExchangeRate::where('currency', 'USD')->whereDate('effective_date', now()->toDateString())->count());

        // URL belum dikonfigurasi: UI menolak dengan pesan, command gagal aman.
        config(['saas.exchange_rate_sync.url' => '']);
        $this->actingAs($owner)->post(route('finance.rates.sync'))
            ->assertRedirect('/app/exchange-rates')->assertSessionHasErrors('sync');
        $this->artisan('finance:sync-rates')->assertFailed();
    }

    public function test_exchange_rate_sync_falls_back_to_secondary_provider(): void
    {
        config([
            'saas.exchange_rate_sync.url' => 'https://primary.contoh.id/latest',
            'saas.exchange_rate_sync.fallback.url' => 'https://fallback.contoh.id/latest',
            'saas.exchange_rate_sync.fallback.api_key' => 'fb-key',
            'saas.exchange_rate_sync.fallback.key_param' => 'token',
        ]);
        \Illuminate\Support\Facades\Http::fake([
            'primary.contoh.id/*' => \Illuminate\Support\Facades\Http::response('down', 503),
            'fallback.contoh.id/*' => \Illuminate\Support\Facades\Http::response([
                'base' => 'USD', 'rates' => ['USD' => 1, 'IDR' => 15500, 'SGD' => 1.24],
            ], 200),
        ]);

        $result = app(\App\Services\ExchangeRateSyncService::class)->sync(now()->toDateString());
        $this->assertSame('fallback', $result['provider']);
        $this->assertSame(2, $result['attempts']);
        $this->assertStringContainsString('primary', $result['failed_providers'][0]);
        $this->assertEquals(15500, (float) ExchangeRate::where('currency', 'USD')->firstOrFail()->rate);
        $this->assertEqualsWithDelta(12500, (float) ExchangeRate::where('currency', 'SGD')->firstOrFail()->rate, 0.01);
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => str_contains($request->url(), 'fallback.contoh.id') && str_contains($request->url(), 'token=fb-key'));

        // Semua provider gagal -> error jelas.
        config(['saas.exchange_rate_sync.fallback.url' => '']);
        $this->expectException(\RuntimeException::class);
        app(\App\Services\ExchangeRateSyncService::class)->sync(now()->toDateString());
    }

    public function test_exchange_rate_sync_supports_extra_named_providers(): void
    {
        config([
            'saas.exchange_rate_sync.url' => 'https://p1.contoh.id/latest',
            'saas.exchange_rate_sync.fallback.url' => 'https://p2.contoh.id/latest',
            'saas.exchange_rate_sync.extra_providers' => [
                ['name' => 'provider-cadangan', 'url' => 'https://p3.contoh.id/latest', 'base' => 'USD'],
            ],
        ]);
        \Illuminate\Support\Facades\Http::fake([
            'p1.contoh.id/*' => \Illuminate\Support\Facades\Http::response('down', 500),
            'p2.contoh.id/*' => \Illuminate\Support\Facades\Http::response('down', 502),
            'p3.contoh.id/*' => \Illuminate\Support\Facades\Http::response([
                'base' => 'USD', 'rates' => ['USD' => 1, 'IDR' => 15000, 'EUR' => 0.9],
            ], 200),
        ]);
        $result = app(\App\Services\ExchangeRateSyncService::class)->sync(now()->toDateString());
        $this->assertSame('provider-cadangan', $result['provider']);
        $this->assertSame(3, $result['attempts']);
        $this->assertCount(2, $result['failed_providers']);
        $this->assertEquals(15000, (float) ExchangeRate::where('currency', 'USD')->firstOrFail()->rate);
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
