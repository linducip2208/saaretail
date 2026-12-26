<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductOutletPrice;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductOutletPriceTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner Price', 'email' => 'owner@price.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function checkout(Outlet $outlet, Product $product, User $user, PaymentMethod $pm)
    {
        return app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [[
                'product_id' => $product->id, 'product_variant_id' => null,
                'quantity' => 1, 'discount_percent' => 0, 'serial_numbers' => [],
            ]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 50000]],
            'use_tax' => false,
        ], $user->id);
    }

    public function test_outlet_price_override_crud_and_checkout_uses_outlet_price(): void
    {
        $owner = $this->owner();
        $outletA = Outlet::create(['name' => 'Outlet A', 'code' => 'PA', 'active' => true]);
        $outletB = Outlet::create(['name' => 'Outlet B', 'code' => 'PB', 'active' => true]);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $product = Product::create([
            'name' => 'Kopi Premium', 'slug' => 'kopi-premium-outlet',
            'sku' => 'KPO-1', 'barcode' => '8990000000011',
            'cost_price' => 10000, 'selling_price' => 15000,
            'current_stock' => 100, 'active' => true,
        ]);

        $this->actingAs($owner)->get('/app/product-pricing')->assertOk()
            ->assertSee('Harga per Outlet', false)
            ->assertSee('Belum ada override harga outlet', false);

        $this->actingAs($owner)->post(route('tillora.outlet-price.store'), [
            'product_id' => $product->id, 'outlet_id' => $outletA->id,
            'selling_price' => 18000, 'member_price' => 17000, 'wholesale_price' => 16000,
        ])->assertRedirect()->assertSessionHas('success');
        $override = ProductOutletPrice::where('product_id', $product->id)->where('outlet_id', $outletA->id)->firstOrFail();
        $this->assertEquals(18000, (float) $override->selling_price);
        $this->assertEquals(17000, (float) $override->member_price);
        $this->get('/app/product-pricing')->assertOk()->assertSee('Rp 18.000', false);

        // Checkout outlet A memakai harga override, outlet B memakai harga dasar.
        $orderA = $this->checkout($outletA, $product->fresh(), $owner, $pm);
        $this->assertEquals(18000, (float) $orderA->orderItems->first()->unit_price);
        $this->assertEquals(18000, (float) $orderA->total_amount);
        $orderB = $this->checkout($outletB, $product->fresh(), $owner, $pm);
        $this->assertEquals(15000, (float) $orderB->orderItems->first()->unit_price);

        // Endpoint POS products menampilkan harga sesuai outlet yang diminta.
        $this->actingAs($owner)->getJson('/api/pos/products?search=Kopi%20Premium&outlet_id='.$outletA->id)
            ->assertOk()->assertJsonPath('data.0.selling_price', '18000.00');
        $this->actingAs($owner)->getJson('/api/pos/products?search=Kopi%20Premium&outlet_id='.$outletB->id)
            ->assertOk()->assertJsonPath('data.0.selling_price', '15000.00');

        // Update override (upsert) + hapus.
        $this->actingAs($owner)->post(route('tillora.outlet-price.store'), [
            'product_id' => $product->id, 'outlet_id' => $outletA->id, 'selling_price' => 19000,
        ])->assertSessionHas('success');
        $this->assertEquals(19000, (float) $override->fresh()->selling_price);
        $this->assertNull($override->fresh()->member_price);

        $this->actingAs($owner)->delete(route('tillora.outlet-price.destroy', $override))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame(0, ProductOutletPrice::count());
    }
}
