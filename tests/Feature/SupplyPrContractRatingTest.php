<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use App\Models\SupplierContract;
use App\Models\SupplierRating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplyPrContractRatingTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@sup.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/supply/pr/baru')->assertRedirect('/login');
        $this->get('/app/supply/contracts/baru')->assertRedirect('/login');
        $this->get('/app/supply/ratings/baru')->assertRedirect('/login');
    }

    public function test_pr_dibuat_diajukan_dan_dihapus(): void
    {
        $this->actingAs($this->owner());
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $p = Product::create(['name' => 'Indomie', 'selling_price' => 3000, 'active' => true]);

        $this->post('/app/supply/pr', [
            'outlet_id' => $o->id,
            'date_needed' => now()->addDays(5)->format('Y-m-d'),
            'items' => [['product_id' => $p->id, 'quantity' => 10, 'reason' => 'stok menipis']],
        ])->assertRedirect('/app/purchase-requisitions');

        $pr = PurchaseRequisition::firstOrFail();
        $this->assertSame('draft', $pr->status);
        $this->assertNotEmpty($pr->pr_number);

        $this->post("/app/supply/pr/{$pr->id}/ajukan")->assertRedirect('/app/purchase-requisitions');
        $this->assertSame('submitted', $pr->fresh()->status);

        $this->delete("/app/supply/pr/{$pr->id}")->assertStatus(422);

        $pr2 = PurchaseRequisition::create([
            'pr_number' => 'PR-X', 'outlet_id' => $o->id, 'requested_by' => 1,
            'date_needed' => now()->addDay(), 'status' => 'draft',
        ]);
        $this->delete("/app/supply/pr/{$pr2->id}")->assertRedirect('/app/purchase-requisitions');
    }

    public function test_crud_kontrak(): void
    {
        $this->actingAs($this->owner());
        $s = Supplier::create(['name' => 'PT Pangan', 'active' => true]);
        $payload = [
            'supplier_id' => $s->id, 'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addYear()->format('Y-m-d'),
            'value' => 50000000, 'payment_terms' => 'Net 30', 'status' => 'active',
        ];

        $this->post('/app/supply/contracts', $payload)->assertRedirect('/app/supplier-contracts');
        $ct = SupplierContract::firstOrFail();
        $this->assertStringStartsWith('CTR-', $ct->contract_number);

        $this->put("/app/supply/contracts/{$ct->id}", array_merge($payload, ['value' => 60000000]))->assertRedirect('/app/supplier-contracts');
        $this->assertSame(60000000.0, (float) $ct->fresh()->value);

        $this->delete("/app/supply/contracts/{$ct->id}")->assertRedirect('/app/supplier-contracts');
        $this->assertSame(0, SupplierContract::count());
    }

    public function test_rating_tersimpan_dengan_rata_rata(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $s = Supplier::create(['name' => 'PT Pangan', 'active' => true]);
        $po = PurchaseOrder::create(['po_number' => 'PO-1', 'supplier_id' => $s->id, 'outlet_id' => $o->id, 'user_id' => $owner->id, 'status' => 'ordered']);

        $this->post('/app/supply/ratings', [
            'supplier_id' => $s->id, 'purchase_order_id' => $po->id,
            'on_time' => 5, 'quality' => 4, 'price_competitiveness' => 4, 'communication' => 3,
        ])->assertRedirect('/app/supplier-ratings');

        $r = SupplierRating::firstOrFail();
        $this->assertSame(4.0, (float) $r->avg_score);

        $this->delete("/app/supply/ratings/{$r->id}")->assertRedirect('/app/supplier-ratings');
        $this->assertSame(0, SupplierRating::count());
    }
}
