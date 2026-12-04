<?php

namespace Tests\Feature;

use App\Models\MarketplaceOrder;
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

/**
 * Regresi isolasi outlet di API: user terbatas tidak boleh melihat /
 * menulis data outlet lain; respons tetap dalam kontrak Flutter.
 */
class ApiOutletIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $kasir;

    protected Outlet $a;

    protected Outlet $b;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = Outlet::create(['name' => 'Outlet A', 'code' => 'OA', 'active' => true]);
        $this->b = Outlet::create(['name' => 'Outlet B', 'code' => 'OB', 'active' => true]);

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->kasir = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $this->kasir->outlets()->attach($this->a->id);

        $perms = [];
        foreach (['view-transaksi', 'create-transaksi', 'view-laporan', 'view-inventori', 'view-pembelian'] as $slug) {
            $perms[] = Permission::create(['name' => $slug, 'slug' => $slug, 'group' => 'test'])->id;
        }
        $role = Role::create(['name' => 'Kasir', 'slug' => 'kasir', 'description' => 'test']);
        $role->permissions()->attach($perms);
        $this->kasir->roles()->attach($role->id);

        PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $supplier = Supplier::create(['name' => 'Sup', 'active' => true]);

        // Produk: A (stok 5, cost 1000), B (stok 7, cost 2000), pusat (stok 3, cost 500).
        $mk = function (string $name, ?int $outletId, int $stock, int $cost) {
            return Product::create([
                'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name).'-'.uniqid(),
                'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
                'barcode' => '899'.random_int(1000000000, 9999999999),
                'cost_price' => $cost, 'selling_price' => $cost + 5000,
                'current_stock' => $stock, 'active' => true, 'outlet_id' => $outletId,
            ]);
        };
        $pa = $mk('Prod A', $this->a->id, 5, 1000);
        $pb = $mk('Prod B', $this->b->id, 7, 2000);
        $mk('Prod Pusat', null, 3, 500);

        // Order completed di A dan B.
        $svc = app(CheckoutService::class);
        $pm = PaymentMethod::first()->id;
        $mkOrder = fn ($outlet, $product, $qty) => $svc->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => $qty]],
            'payments' => [['payment_method_id' => $pm, 'amount' => ($product->selling_price) * $qty]],
            'use_tax' => false,
        ], $this->owner->id);
        $orderB = $mkOrder($this->b, $pb, 2);
        $mkOrder($this->a, $pa, 1);

        // Hutang + marketplace order milik outlet B.
        $poB = PurchaseOrder::create([
            'po_number' => 'PO-TEST-B', 'supplier_id' => $supplier->id,
            'outlet_id' => $this->b->id, 'user_id' => $this->owner->id,
            'total_amount' => 50000, 'status' => 'received',
        ]);
        SupplierPayable::create([
            'supplier_id' => $supplier->id, 'purchase_order_id' => $poB->id,
            'total_amount' => 50000, 'paid_amount' => 0,
            'due_date' => now()->addWeek()->toDateString(), 'status' => 'pending',
        ]);
        MarketplaceOrder::create([
            'platform' => 'shopee', 'platform_order_id' => 'MPO-B-1',
            'total_amount' => 100000, 'status' => 'pending', 'order_id' => $orderB->id,
        ]);
    }

    public function test_reports_stock_hanya_outlet_sendiri(): void
    {
        $res = $this->actingAs($this->kasir, 'api')
            ->getJson('/api/v1/reports/stock')->assertOk()->json('data');

        // A: 4×1000 (1 terjual) + pusat 3×500 = 5500. B (7×2000=14000) excluded.
        $this->assertEquals(5500, (float) $res['inventory_value']);
        $this->assertEquals([$this->a->id], $res['outlet_scope']);
    }

    public function test_orders_today_dan_history_403_untuk_outlet_asing(): void
    {
        $this->actingAs($this->kasir, 'api')
            ->getJson('/api/v1/orders/today?outlet_id='.$this->b->id)->assertForbidden();
        $this->actingAs($this->kasir, 'api')
            ->getJson('/api/v1/orders/history?outlet_id='.$this->b->id)->assertForbidden();
    }

    public function test_orders_today_tanpa_param_hanya_outlet_sendiri(): void
    {
        $data = $this->actingAs($this->kasir, 'api')
            ->getJson('/api/v1/orders/today')->assertOk()->json('data');
        $this->assertNotEmpty($data);
        foreach ($data as $o) {
            $this->assertEquals($this->a->id, (int) $o['outlet_id']);
        }
    }

    public function test_forecast_tidak_bocor_outlet_lain(): void
    {
        $res = $this->actingAs($this->kasir, 'api')
            ->getJson('/api/v1/inventory/forecast')->assertOk()->json();
        $names = collect($res['forecast'])->pluck('product_name')->all();
        $this->assertContains('Prod A', $names);
        $this->assertNotContains('Prod B', $names);
    }

    public function test_payable_dan_marketplace_hanya_outlet_sendiri(): void
    {
        $pay = $this->actingAs($this->kasir, 'api')
            ->getJson('/api/v1/supplier-payables')->assertOk()->json('data');
        $this->assertCount(0, $pay);

        $mpo = $this->actingAs($this->kasir, 'api')
            ->getJson('/api/v1/marketplace-orders')->assertOk()->json('data');
        $this->assertCount(0, $mpo);

        // Owner melihat semuanya.
        $this->actingAs($this->owner, 'api')
            ->getJson('/api/v1/supplier-payables')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_payable_bayar_outlet_asing_403(): void
    {
        $payable = SupplierPayable::firstOrFail();
        $this->actingAs($this->kasir, 'api')
            ->postJson("/api/v1/supplier-payables/{$payable->id}/pay", ['amount' => 1000])
            ->assertForbidden();
    }

    public function test_split_tanpa_ability_pos_ditolak(): void
    {
        $order = \App\Models\Order::where('outlet_id', $this->a->id)->firstOrFail();
        $token = $this->kasir->createToken('kasir-tanpa-pos', ['orders-view'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/orders/{$order->id}/split", [
                'moves' => [['order_item_id' => $order->orderItems->first()->id, 'quantity' => 1]],
            ])->assertForbidden();
    }

    public function test_meta_memuat_per_page_dan_cap_100(): void
    {
        $this->actingAs($this->kasir, 'api')
            ->getJson('/api/v1/products')->assertOk()->assertJsonPath('meta.per_page', 50);
        $this->actingAs($this->kasir, 'api')
            ->getJson('/api/v1/customers?per_page=9999')->assertOk()->assertJsonPath('meta.per_page', 100);
    }

    public function test_raw_material_show_dan_users_me(): void
    {
        $rm = \App\Models\RawMaterial::create([
            'name' => 'Tepung', 'code' => 'RM-T-1', 'outlet_id' => $this->a->id,
            'unit_id' => \App\Models\Unit::create(['name' => 'Kg', 'code' => 'KG'])->id,
            'current_stock' => 10,
        ]);
        $this->actingAs($this->kasir, 'api')
            ->getJson("/api/v1/raw-materials/{$rm->id}")->assertOk()->assertJsonPath('data.name', 'Tepung');

        $this->actingAs($this->kasir, 'api')
            ->getJson('/api/v1/users/me')->assertOk()->assertJsonPath('email', $this->kasir->email);
    }
}
