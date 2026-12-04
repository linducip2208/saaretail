<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Retur;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesReturnTest extends TestCase
{
    use RefreshDatabase;

    private ?User $owner = null;

    private function owner(): User
    {
        if ($this->owner) {
            return $this->owner;
        }

        return $this->owner = User::create([
            'name' => 'Owner', 'email' => 'owner@srt.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function order(int $qty = 5): Order
    {
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $p = Product::create(['name' => 'Teh', 'selling_price' => 5000, 'active' => true]);
        $order = Order::create([
            'outlet_id' => $o->id, 'user_id' => $this->owner()->id,
            'order_number' => 'ORD-R' . $qty . random_int(100, 999),
            'total_amount' => 5000 * $qty,
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $p->id, 'quantity' => $qty, 'unit_price' => 5000, 'subtotal' => 5000 * $qty]);

        return $order->fresh();
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/sales/returns/baru')->assertRedirect('/login');
        $this->post('/app/sales/returns', [])->assertRedirect('/login');
        $this->get('/app/supplier-returns')->assertRedirect('/login');
    }

    public function test_retur_dibuat_diselesaikan_dan_guard_kumulatif(): void
    {
        $this->actingAs($this->owner());
        $order = $this->order(5);
        $pid = $order->orderItems->first()->product_id;

        $this->post('/app/sales/returns', [
            'order_id' => $order->id, 'reason' => 'cacat',
            'items' => [['product_id' => $pid, 'quantity' => 2]],
        ])->assertRedirect('/app/sales-returns');

        $r = Retur::firstOrFail();
        $this->assertSame('pending', $r->status);

        $this->post("/app/sales/returns/{$r->id}/selesai")->assertRedirect('/app/sales-returns');
        $this->assertSame('completed', $r->fresh()->status);
        $this->assertSame(1, StockMovement::where('reference_type', 'return')->count());

        // Kumulatif: sudah refund 2 dari 5, minta 4 -> ditolak.
        $this->post('/app/sales/returns', [
            'order_id' => $order->id, 'reason' => 'lagi',
            'items' => [['product_id' => $pid, 'quantity' => 4]],
        ])->assertSessionHasErrors('items');

        // Minta 3 (sisa pas) -> boleh.
        $this->post('/app/sales/returns', [
            'order_id' => $order->id, 'reason' => 'sisa',
            'items' => [['product_id' => $pid, 'quantity' => 3]],
        ])->assertRedirect('/app/sales-returns');
    }

    public function test_retur_pending_bisa_dihapus(): void
    {
        $this->actingAs($this->owner());
        $order = $this->order(2);

        $this->post('/app/sales/returns', [
            'order_id' => $order->id, 'reason' => 'salah',
            'items' => [['product_id' => $order->orderItems->first()->product_id, 'quantity' => 1]],
        ])->assertRedirect('/app/sales-returns');

        $r = Retur::firstOrFail();
        $this->delete("/app/sales/returns/{$r->id}")->assertRedirect('/app/sales-returns');
        $this->assertSame(0, Retur::count());
    }

    public function test_supplier_return_dibuat_dan_diterima(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $s = Supplier::create(['name' => 'PT Pangan', 'active' => true]);
        $po = PurchaseOrder::create(['po_number' => 'PO-RS', 'supplier_id' => $s->id, 'outlet_id' => $o->id, 'user_id' => $owner->id, 'status' => 'received']);
        $p = Product::create(['name' => 'Gula', 'selling_price' => 18000, 'current_stock' => 100, 'active' => true]);

        $this->post('/app/sales/supplier-returns', [
            'supplier_id' => $s->id, 'purchase_order_id' => $po->id, 'outlet_id' => $o->id,
            'reason' => 'rusak', 'items' => [['product_id' => $p->id, 'quantity' => 4, 'unit_price' => 15000]],
        ])->assertRedirect('/app/supplier-returns');

        $r = SupplierReturn::firstOrFail();
        $this->assertStringStartsWith('RS-', $r->return_number);
        $this->assertSame(60000.0, (float) $r->total_amount);

        $this->get('/app/supplier-returns')->assertOk()->assertSee('RS-');

        $this->post("/app/sales/supplier-returns/{$r->id}/terima")->assertRedirect('/app/supplier-returns');
        $this->assertSame('received', $r->fresh()->status);
        $this->assertSame(96, $p->fresh()->current_stock);
        $this->assertSame(1, StockMovement::where('reference_type', 'supplier_return')->count());
    }
}
