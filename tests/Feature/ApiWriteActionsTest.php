<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Retur;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiWriteActionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $mgr;

    protected Outlet $a;

    protected Outlet $b;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = Outlet::create(['name' => 'A', 'code' => 'WA', 'active' => true]);
        $this->b = Outlet::create(['name' => 'B', 'code' => 'WB', 'active' => true]);

        // Role + permission dulu agar hook auto-sync pivot ikut menautkan user.
        $ids = [];
        foreach (['view-pembelian', 'edit-pembelian', 'view-transaksi', 'edit-transaksi', 'view-inventori', 'edit-inventori'] as $slug) {
            $ids[] = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'group' => explode('-', $slug)[1] ?? 'test'])->id;
        }
        $role = Role::firstOrCreate(['slug' => 'manager'], ['name' => 'Manager']);
        $role->permissions()->syncWithoutDetaching($ids);

        $this->owner = User::factory()->create(['role' => 'owner', 'active' => true]);
        $this->mgr = User::factory()->create(['role' => 'manager', 'active' => true]);
        $this->mgr->outlets()->attach($this->a->id);
    }

    private function po(int $outletId, string $status = 'draft'): PurchaseOrder
    {
        $supplier = Supplier::firstOrCreate(['name' => 'Sup'], ['active' => true]);

        return PurchaseOrder::create([
            'po_number' => 'PO-'.uniqid(), 'supplier_id' => $supplier->id,
            'outlet_id' => $outletId, 'user_id' => $this->owner->id,
            'total_amount' => 10000, 'status' => $status,
        ]);
    }

    public function test_po_order_cancel_alur_dan_idempoten(): void
    {
        $po = $this->po($this->a->id);

        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/purchase-orders/{$po->id}/order")->assertOk()
            ->assertJsonPath('data.status', 'ordered');

        // Idempoten.
        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/purchase-orders/{$po->id}/order")->assertOk();

        // Receive langsung dari draft ditolak (harus ordered dulu).
        $po2 = $this->po($this->a->id);
        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/purchase-orders/{$po2->id}/receive")->assertStatus(422);
        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/purchase-orders/{$po2->id}/order")->assertOk();
        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/purchase-orders/{$po2->id}/receive")->assertOk();

        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/purchase-orders/{$po->id}/cancel")->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        // Cancel ganda idempoten; receive setelah cancel ditolak.
        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/purchase-orders/{$po->id}/cancel")->assertOk();
        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/purchase-orders/{$po->id}/receive")->assertStatus(422);
    }

    public function test_po_outlet_asing_403(): void
    {
        $po = $this->po($this->b->id);

        // Binding scope global membuat ID asing 404; controller mengembalikan
        // 403 bila lolos binding. Keduanya berarti akses ditolak.
        $this->assertContains(
            $this->actingAs($this->mgr, 'api')->postJson("/api/v1/purchase-orders/{$po->id}/order")->status(),
            [403, 404]
        );
        $this->assertContains(
            $this->actingAs($this->mgr, 'api')->getJson("/api/v1/purchase-orders/{$po->id}")->status(),
            [403, 404]
        );
    }

    public function test_returns_show_reject_dan_outlet_403(): void
    {
        $pm = PaymentMethod::create(['name' => 'Tunai', 'code' => 'CASH', 'active' => true]);
        $product = Product::create([
            'name' => 'BR', 'slug' => 'br-'.uniqid(), 'sku' => 'SKU'.strtoupper(substr(uniqid(), -6)),
            'barcode' => '899'.random_int(1000000000, 9999999999),
            'cost_price' => 1000, 'selling_price' => 5000,
            'current_stock' => 50, 'active' => true, 'outlet_id' => $this->a->id,
        ]);
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $this->a->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 5000]],
            'use_tax' => false,
        ], $this->owner->id);
        $retur = Retur::create([
            'return_number' => 'R-'.uniqid(), 'order_id' => $order->id,
            'outlet_id' => $this->a->id, 'user_id' => $this->owner->id,
            'total_amount' => 5000, 'reason' => 'rusak', 'status' => 'pending',
        ]);

        $this->actingAs($this->mgr, 'api')
            ->getJson("/api/v1/returns/{$retur->id}")->assertOk()
            ->assertJsonPath('data.return_number', $retur->return_number);

        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/returns/{$retur->id}/reject")->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        // Approve setelah reject ditolak (bukan pending).
        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/returns/{$retur->id}/approve")->assertStatus(422);
    }

    public function test_supplier_delete_dijaga_bila_terpakai(): void
    {
        $supplier = Supplier::firstOrCreate(['name' => 'Sup'], ['active' => true]);
        $this->po($this->a->id); // memakai supplier yang sama

        $this->actingAs($this->owner, 'api')
            ->deleteJson("/api/v1/suppliers/{$supplier->id}")->assertStatus(422);

        $fresh = Supplier::create(['name' => 'Sup Baru', 'active' => true]);
        $this->actingAs($this->owner, 'api')
            ->deleteJson("/api/v1/suppliers/{$fresh->id}")->assertOk();
        $this->assertDatabaseMissing('suppliers', ['id' => $fresh->id]);
    }

    public function test_stock_show_outlet_asing_403(): void    {
        $opname = \App\Models\StockOpname::create([
            'opname_number' => 'SO-'.uniqid(), 'outlet_id' => $this->b->id,
            'user_id' => $this->owner->id, 'status' => 'pending',
        ]);
        $transfer = \App\Models\StockTransfer::create([
            'transfer_number' => 'STF-'.uniqid(),
            'from_outlet_id' => $this->b->id, 'to_outlet_id' => $this->a->id,
            'user_id' => $this->owner->id, 'status' => 'draft',
        ]);

        $this->actingAs($this->mgr, 'api')
            ->getJson("/api/v1/stock-opnames/{$opname->id}")
            ->assertStatus(404); // scope global: ID asing tak terlihat
        // Transfer menyentuh outlet A milik mgr → boleh.
        $this->actingAs($this->mgr, 'api')
            ->getJson("/api/v1/stock-transfers/{$transfer->id}")->assertOk();
    }

    public function test_transfer_receive_hanya_dari_sent(): void
    {
        $transfer = \App\Models\StockTransfer::create([
            'transfer_number' => 'STF-'.uniqid(),
            'from_outlet_id' => $this->a->id, 'to_outlet_id' => $this->b->id,
            'user_id' => $this->owner->id, 'status' => 'draft',
        ]);

        // Draft langsung receive → 422.
        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/stock-transfers/{$transfer->id}/receive")->assertStatus(422);

        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/stock-transfers/{$transfer->id}/send")->assertOk();
        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/stock-transfers/{$transfer->id}/receive")->assertOk()
            ->assertJsonPath('data.status', 'received');
    }

    public function test_opname_approve_hanya_dari_pending(): void
    {
        $opname = \App\Models\StockOpname::create([
            'opname_number' => 'SO-'.uniqid(), 'outlet_id' => $this->a->id,
            'user_id' => $this->owner->id, 'status' => 'cancelled',
        ]);

        $this->actingAs($this->owner, 'api')
            ->postJson("/api/v1/stock-opnames/{$opname->id}/approve")->assertStatus(422);
    }
}
