<?php

namespace Tests\Feature;

use App\Models\AssemblyOrder;
use App\Models\Consignment;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplyInventoryTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@siv.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/supply/consignments/baru')->assertRedirect('/login');
        $this->get('/app/supply/materials/baru')->assertRedirect('/login');
        $this->get('/app/supply/assembly/baru')->assertRedirect('/login');
    }

    public function test_crud_konsinyasi(): void
    {
        $this->actingAs($this->owner());
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $s = Supplier::create(['name' => 'PT Titip', 'active' => true]);
        $p = Product::create(['name' => 'Keripik', 'selling_price' => 10000, 'active' => true]);
        $payload = [
            'supplier_id' => $s->id, 'product_id' => $p->id, 'outlet_id' => $o->id,
            'quantity' => 50, 'unit_price' => 10000, 'commission_percent' => 10,
            'start_date' => now()->format('Y-m-d'),
        ];

        $this->post('/app/supply/consignments', $payload)->assertRedirect('/app/consignments');
        $c = Consignment::firstOrFail();
        $this->assertStringStartsWith('KS-', $c->consignment_number);

        $this->put("/app/supply/consignments/{$c->id}", array_merge($payload, ['quantity' => 60]))->assertRedirect('/app/consignments');
        $this->assertSame(60, $c->fresh()->quantity);

        $this->delete("/app/supply/consignments/{$c->id}")->assertRedirect('/app/consignments');
        $this->assertSame(0, Consignment::count());
    }

    public function test_crud_bahan_baku(): void
    {
        $this->actingAs($this->owner());
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $u = Unit::create(['name' => 'Kilogram', 'code' => 'KG']);
        $payload = [
            'name' => 'Tepung', 'code' => 'RM-001', 'outlet_id' => $o->id,
            'unit_id' => $u->id, 'cost_per_unit' => 12000, 'current_stock' => 100, 'min_stock' => 10,
        ];

        $this->post('/app/supply/materials', $payload)->assertRedirect('/app/raw-materials');
        $m = RawMaterial::where('code', 'RM-001')->firstOrFail();

        $this->put("/app/supply/materials/{$m->id}", array_merge($payload, ['code' => 'RM-002']))->assertRedirect('/app/raw-materials');
        $this->assertSame('RM-002', $m->fresh()->code);

        $this->delete("/app/supply/materials/{$m->id}")->assertRedirect('/app/raw-materials');
        $this->assertSame(0, RawMaterial::count());
    }

    public function test_assembly_dengan_bahan(): void
    {
        $this->actingAs($this->owner());
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $p = Product::create(['name' => 'Roti', 'selling_price' => 15000, 'active' => true]);
        $u = Unit::create(['name' => 'Kilogram', 'code' => 'KG']);
        $m = RawMaterial::create(['name' => 'Tepung', 'code' => 'RM-1', 'outlet_id' => $o->id, 'unit_id' => $u->id, 'cost_per_unit' => 12000, 'current_stock' => 100, 'active' => true]);

        $this->post('/app/supply/assembly', [
            'product_id' => $p->id, 'outlet_id' => $o->id, 'quantity' => 20,
            'items' => [['raw_material_id' => $m->id, 'quantity' => 5]],
        ])->assertRedirect('/app/assembly-orders');

        $a = AssemblyOrder::firstOrFail();
        $this->assertSame('draft', $a->status);
        $this->assertSame(1, $a->items()->count());

        $this->delete("/app/supply/assembly/{$a->id}")->assertRedirect('/app/assembly-orders');
        $this->assertSame(0, AssemblyOrder::count());
    }
}
