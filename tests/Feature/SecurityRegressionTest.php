<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $a = Outlet::create(['name' => 'A', 'code' => 'SA', 'active' => true]);
        $b = Outlet::create(['name' => 'B', 'code' => 'SB', 'active' => true]);
        $owner = User::factory()->create(['role' => 'owner', 'active' => true]);
        $kasir = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $kasir->outlets()->attach($a->id);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $product = Product::create([
            'name' => 'Barang', 'slug' => 'barang-'.uniqid(),
            'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
            'barcode' => '899'.random_int(1000000000, 9999999999),
            'cost_price' => 5000, 'selling_price' => 15000,
            'current_stock' => 50, 'active' => true, 'outlet_id' => $b->id,
        ]);

        return compact('a', 'b', 'owner', 'kasir', 'pm', 'product');
    }

    private function checkoutB($svc, $b, $owner, $pm, $product): Order
    {
        return $svc->checkout([
            'outlet_id' => $b->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 15000]],
            'use_tax' => false,
        ], $owner->id);
    }

    public function test_split_ditolak_bila_user_tak_berhak_atas_outlet(): void
    {
        ['b' => $b, 'owner' => $owner, 'kasir' => $kasir, 'pm' => $pm, 'product' => $product] = $this->ctx();
        $order = $this->checkoutB(app(CheckoutService::class), $b, $owner, $pm, $product);

        $this->expectException(ValidationException::class);
        app(CheckoutService::class)->splitBill(
            $order,
            [['order_item_id' => $order->orderItems->first()->id, 'quantity' => 1]],
            $kasir->id
        );
    }

    public function test_split_order_batal_ditolak(): void
    {
        ['b' => $b, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();
        $order = $this->checkoutB(app(CheckoutService::class), $b, $owner, $pm, $product);
        $order->update(['order_status' => 'cancelled']);

        $this->expectException(ValidationException::class);
        app(CheckoutService::class)->splitBill(
            $order->fresh(),
            [['order_item_id' => $order->orderItems->first()->id, 'quantity' => 1]],
            $owner->id
        );
    }

    public function test_laba_rugi_outlet_memuat_jurnal_split_tanpa_error(): void
    {
        ['b' => $b, 'owner' => $owner, 'pm' => $pm, 'product' => $product] = $this->ctx();
        $svc = app(CheckoutService::class);
        $order = $this->checkoutB($svc, $b, $owner, $pm, $product);
        $svc->splitBill($order, [['order_item_id' => $order->orderItems->first()->id, 'quantity' => 1]], $owner->id);

        // Cabang filter jurnal order_split/return/payment harus valid SQL.
        $this->actingAs($owner)->get(
            '/export/laporan/laba-rugi?start_date='.now()->subDay()->format('Y-m-d').'&outlet_id='.$b->id
        )->assertOk();
        $this->actingAs($owner)->get(
            '/export/laporan/neraca?as_of_date='.now()->format('Y-m-d').'&outlet_id='.$b->id
        )->assertOk();
    }
}
