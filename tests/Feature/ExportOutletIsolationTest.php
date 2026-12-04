<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\SupplierPayable;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportOutletIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_tanpa_outlet_hanya_data_sendiri(): void
    {
        $a = Outlet::create(['name' => 'A', 'code' => 'EA', 'active' => true]);
        $b = Outlet::create(['name' => 'B', 'code' => 'EB', 'active' => true]);
        // Kasir butuh view-laporan untuk membuka export (isolasi baris
        // tetap membatasi ke outletnya sendiri). Role+perm dibuat dulu
        // agar hook auto-sync pivot ikut menautkan user.
        $perm = Permission::firstOrCreate(['slug' => 'view-laporan'], ['name' => 'Lihat Laporan', 'group' => 'laporan']);
        $r = Role::firstOrCreate(['slug' => 'kasir'], ['name' => 'Kasir']);
        $r->permissions()->syncWithoutDetaching([$perm->id]);
        $kasir = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $kasir->outlets()->attach($a->id);
        $owner = User::factory()->create(['role' => 'owner', 'active' => true]);
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $mk = function (string $name, int $outletId) {
            return Product::create([
                'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name).'-'.uniqid(),
                'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
                'barcode' => '899'.random_int(1000000000, 9999999999),
                'cost_price' => 5000, 'selling_price' => 15000,
                'current_stock' => 50, 'active' => true, 'outlet_id' => $outletId,
            ]);
        };
        $svc = app(CheckoutService::class);
        $svc->checkout([
            'outlet_id' => $a->id,
            'items' => [['product_id' => $mk('PA', $a->id)->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 15000]],
            'use_tax' => false,
        ], $owner->id);
        $svc->checkout([
            'outlet_id' => $b->id,
            'items' => [['product_id' => $mk('PB', $b->id)->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 15000]],
            'use_tax' => false,
        ], $owner->id);

        $csv = $this->actingAs($kasir)->get('/export/laporan/penjualan?start_date='.now()->subDay()->format('Y-m-d'))->content();
        $this->assertStringContainsString(',A,', $csv);
        $this->assertStringNotContainsString(',B,', $csv);

        // Owner tetap melihat semua.
        $csvOwner = $this->actingAs($owner)->get('/export/laporan/penjualan?start_date='.now()->subDay()->format('Y-m-d'))->content();
        $this->assertStringContainsString(',A,', $csvOwner);
        $this->assertStringContainsString(',B,', $csvOwner);
    }
}
