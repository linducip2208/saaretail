<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupplyPoNotificationTest extends TestCase
{
    use RefreshDatabase;

    private ?User $owner = null;

    private function owner(): User
    {
        if ($this->owner) {
            return $this->owner;
        }

        return $this->owner = User::create([
            'name' => 'Owner', 'email' => 'owner@spo.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private static int $poSeq = 0;

    private function po(): PurchaseOrder
    {
        self::$poSeq++;
        $n = self::$poSeq;
        $o = Outlet::create(['name' => "Pusat $n", 'code' => "PST$n", 'active' => true]);
        $s = Supplier::create(['name' => "PT Pangan $n", 'active' => true]);
        $p = Product::create(['name' => "Gula $n", 'selling_price' => 18000, 'active' => true]);

        $po = PurchaseOrder::create([
            'po_number' => "PO-T$n", 'supplier_id' => $s->id, 'outlet_id' => $o->id,
            'user_id' => $this->owner()->id, 'total_amount' => 180000, 'status' => 'draft',
        ]);
        $po->purchaseOrderItems()->create(['product_id' => $p->id, 'quantity' => 10, 'unit_price' => 18000, 'subtotal' => 180000]);

        return $po;
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/supply/po/1/ubah')->assertRedirect('/login');
        $this->post('/app/supply/po/1/receive')->assertRedirect('/login');
    }

    public function test_alur_po_draft_order_receive(): void
    {
        $this->actingAs($this->owner());
        $po = $this->po();

        $this->put("/app/supply/po/{$po->id}", [
            'supplier_id' => $po->supplier_id, 'outlet_id' => $po->outlet_id, 'notes' => 'segera',
        ])->assertRedirect('/app/purchase-orders');
        $this->assertSame('segera', $po->fresh()->notes);

        $this->post("/app/supply/po/{$po->id}/order")->assertRedirect('/app/purchase-orders');
        $this->assertSame('ordered', $po->fresh()->status);

        $this->get("/app/supply/po/{$po->id}/ubah")->assertStatus(422);
        $this->delete("/app/supply/po/{$po->id}")->assertStatus(422);

        $this->post("/app/supply/po/{$po->id}/receive")->assertRedirect('/app/purchase-orders');
        $this->assertSame('received', $po->fresh()->status);
    }

    public function test_po_draft_bisa_dibatalkan_dan_dihapus(): void
    {
        $this->actingAs($this->owner());
        $po = $this->po();

        $this->post("/app/supply/po/{$po->id}/cancel")->assertRedirect('/app/purchase-orders');
        $this->assertSame('cancelled', $po->fresh()->status);

        $po2 = $this->po();
        $this->delete("/app/supply/po/{$po2->id}")->assertRedirect('/app/purchase-orders');
        $this->assertSame(1, PurchaseOrder::count());
    }

    public function test_notifikasi_ditandai_dibaca(): void
    {
        $this->actingAs($this->owner());
        $id = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $id, 'type' => 'App\\Notifications\\LowStockAlert',
            'notifiable_type' => User::class, 'notifiable_id' => 1,
            'data' => json_encode(['title' => 'Stok menipis']), 'created_at' => now(),
        ]);

        $this->post("/app/ops/notifications/{$id}/baca")->assertRedirect();
        $this->assertNotNull(DB::table('notifications')->where('id', $id)->whereNotNull('read_at')->first());

        $this->post('/app/ops/notifications/baca-semua')->assertRedirect();
        $this->assertSame(0, DB::table('notifications')->whereNull('read_at')->count());
    }
}
