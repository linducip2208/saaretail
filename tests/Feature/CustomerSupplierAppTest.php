<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSupplierAppTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@cs.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function kasir(): User
    {
        $u = User::create([
            'name' => 'Kasir', 'email' => 'kasir@cs.test',
            'password' => 'password', 'role' => 'kasir-test', 'active' => true,
        ]);
        $r = \App\Models\Role::firstOrCreate(['slug' => 'kasir-test'], ['name' => 'Kasir Test']);
        foreach (['pos-access', 'view-transaksi', 'view-inventori', 'view-operasional'] as $slug) {
            $p = \App\Models\Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'group' => 'test']);
            $r->permissions()->syncWithoutDetaching([$p->id]);
        }
        $u->assignRole($r);

        return $u;
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/customer-edit?id=1')->assertRedirect('/login');
        $this->get('/app/supplier-form')->assertRedirect('/login');
    }

    public function test_kasir_ditolak(): void
    {
        $c = Customer::create(['name' => 'A', 'slug' => 'a']);
        $this->actingAs($this->kasir());
        $this->get('/app/customer-edit?id=' . $c->id)->assertForbidden();
        $this->put("/app/store/customer/{$c->id}", ['name' => 'A'])->assertForbidden();
        $this->get('/app/supplier-form')->assertForbidden();
    }

    public function test_crud_pelanggan(): void
    {
        $this->actingAs($this->owner());

        $this->get('/app/customer-edit?id=999999')->assertRedirect('/app/customers-list');

        $c = Customer::create(['name' => 'Budi', 'slug' => 'budi', 'phone' => '081']);
        $this->get("/app/customer-edit?id={$c->id}")->assertOk()->assertSee('Ubah pelanggan');

        $this->put("/app/store/customer/{$c->id}", [
            'name' => 'Budi Santoso', 'phone' => '082', 'email' => 'budi@x.test',
        ])->assertRedirect('/app/customer-details?id=' . $c->id);
        $this->assertSame('Budi Santoso', $c->fresh()->name);

        $this->delete("/app/store/customer/{$c->id}")->assertRedirect('/app/customers-list');
        $this->assertSame(0, Customer::count());
    }

    public function test_hapus_pelanggan_bertransaksi_ditolak(): void
    {
        $this->actingAs($this->owner());

        $c = Customer::factory()->create();
        Order::factory()->create(['customer_id' => $c->id]);

        $this->delete("/app/store/customer/{$c->id}")->assertSessionHasErrors('customer');
        $this->assertNotNull(Customer::find($c->id));
    }

    public function test_crud_supplier(): void
    {
        $this->actingAs($this->owner());

        $this->get('/app/supplier-form')->assertOk()->assertSee('Supplier baru');

        $this->post('/app/store/supplier', [
            'name' => 'PT Maju', 'contact_person' => 'Andi', 'phone' => '021',
        ])->assertRedirect();
        $s = Supplier::where('name', 'PT Maju')->firstOrFail();

        $this->get("/app/supplier-form?id={$s->id}")->assertOk()->assertSee('Ubah supplier');
        $this->put("/app/store/supplier/{$s->id}", ['name' => 'PT Maju Jaya'])
            ->assertRedirect('/app/supplier-details?id=' . $s->id);
        $this->assertSame('PT Maju Jaya', $s->fresh()->name);

        $this->delete("/app/store/supplier/{$s->id}")->assertRedirect('/app/suppliers-list');
        $this->assertSame(0, Supplier::count());
    }
}
