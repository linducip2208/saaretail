<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierRating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierRatingTest extends TestCase
{
    use RefreshDatabase;

    protected function ctx(): array
    {
        $a = Outlet::create(['name' => 'A', 'code' => 'A1', 'active' => true]);
        $b = Outlet::create(['name' => 'B', 'code' => 'B1', 'active' => true]);
        $kasir = User::factory()->create(['role' => 'kasir']);
        $kasir->outlets()->attach($a->id);
        $supplier = Supplier::create(['name' => 'S1']);
        $poA = PurchaseOrder::create([
            'po_number' => 'PO-A-1', 'supplier_id' => $supplier->id,
            'outlet_id' => $a->id, 'user_id' => $kasir->id,
            'total_amount' => 100000, 'status' => 'received',
        ]);
        $poB = PurchaseOrder::create([
            'po_number' => 'PO-B-1', 'supplier_id' => $supplier->id,
            'outlet_id' => $b->id, 'user_id' => $kasir->id,
            'total_amount' => 50000, 'status' => 'received',
        ]);

        return compact('a', 'b', 'kasir', 'supplier', 'poA', 'poB');
    }

    public function test_avg_score_computed_on_save(): void
    {
        ['supplier' => $s, 'poA' => $po] = $this->ctx();
        $r = SupplierRating::create([
            'supplier_id' => $s->id, 'purchase_order_id' => $po->id,
            'on_time' => 5, 'quality' => 4, 'price_competitiveness' => 3,
            'communication' => 4, 'notes' => 'ok',
        ]);

        $this->assertEquals(4.0, (float) $r->fresh()->avg_score);
    }

    public function test_listing_scoped_to_accessible_outlets(): void
    {
        ['poA' => $poA, 'poB' => $poB, 'kasir' => $k] = $this->ctx();
        $s1 = Supplier::create(['name' => 'S-A']);
        $s2 = Supplier::create(['name' => 'S-B']);
        SupplierRating::create(['supplier_id' => $s1->id, 'purchase_order_id' => $poA->id]);
        SupplierRating::create(['supplier_id' => $s2->id, 'purchase_order_id' => $poB->id]);

        $role = \App\Models\Role::firstOrCreate(['slug' => 'gudang-rate'], ['name' => 'Gudang Rate']);
        $perm = \App\Models\Permission::firstOrCreate(['slug' => 'view-pembelian'], ['name' => 'Lihat Pembelian', 'group' => 'pembelian']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $k->assignRole($role);

        $html = $this->actingAs($k)->get('/app/supplier-ratings')->assertOk()->content();

        $this->assertStringContainsString('S-A', $html);
        $this->assertStringNotContainsString('S-B', $html);
    }

    public function test_user_without_access_sees_nothing(): void
    {
        ['poA' => $poA, 'poB' => $poB] = $this->ctx();
        // User tanpa permission '*' dan tanpa outlet: fail-closed.
        // (Owner sungguhan mendapat '*' via RolePermissionSeeder di production.)
        $nobody = User::factory()->create(['role' => 'kasir']);
        $s1 = Supplier::create(['name' => 'S-A']);
        $s2 = Supplier::create(['name' => 'S-B']);
        SupplierRating::create(['supplier_id' => $s1->id, 'purchase_order_id' => $poA->id]);
        SupplierRating::create(['supplier_id' => $s2->id, 'purchase_order_id' => $poB->id]);

        $role = \App\Models\Role::firstOrCreate(['slug' => 'kasir-nobody'], ['name' => 'Kasir Nobody']);
        $perm = \App\Models\Permission::firstOrCreate(['slug' => 'view-pembelian'], ['name' => 'Lihat Pembelian', 'group' => 'pembelian']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $nobody->assignRole($role);

        $html = $this->actingAs($nobody)->get('/app/supplier-ratings')->assertOk()->content();

        $this->assertStringNotContainsString('S-A', $html);
        $this->assertStringNotContainsString('S-B', $html);
    }
}
