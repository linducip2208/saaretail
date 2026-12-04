<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Edit produk di Tillora (/app/product-edit) + gate edit-inventori.
 */
class ProductAppTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        return Product::create([
            'name' => 'Kopi', 'slug' => 'kopi', 'sku' => 'KPI-1',
            'selling_price' => 10000, 'current_stock' => 5,
        ]);
    }

    private function user(string $role, array $perms = []): User
    {
        $u = User::create([
            'name' => ucfirst($role), 'email' => $role.'@prod.test',
            'password' => 'password', 'role' => $role, 'active' => true,
        ]);
        if ($perms !== []) {
            $r = \App\Models\Role::firstOrCreate(['slug' => $role.'-test'], ['name' => ucfirst($role)]);
            $ids = collect($perms)->map(fn ($s) => \App\Models\Permission::firstOrCreate(['slug' => $s], ['name' => $s, 'group' => 'test'])->id)->all();
            $r->permissions()->sync($ids);
            $u->update(['role' => $role.'-test']);
            $u->assignRole($r);
        }

        return $u;
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/product-edit?id=1')->assertRedirect('/login');
    }

    public function test_kasir_ditolak(): void
    {
        $p = $this->product();
        $kasir = $this->user('kasir', ['pos-access', 'view-transaksi', 'view-inventori']);
        $outlet = \App\Models\Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $kasir->outlets()->sync([$outlet->id]);
        $this->actingAs($kasir)->get("/app/product-edit?id={$p->id}")->assertForbidden();
        $this->actingAs($kasir)->put("/app/store/product/{$p->id}", ['name' => 'X', 'sku' => 'X-1', 'selling_price' => 1])->assertForbidden();
    }

    public function test_owner_ubah_produk(): void
    {
        $owner = User::create([
            'name' => 'Owner', 'email' => 'owner@prod.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
        $p = $this->product();
        $this->actingAs($owner)->get("/app/product-edit?id={$p->id}")
            ->assertOk()->assertSee('Ubah produk');

        $this->actingAs($owner)->put("/app/store/product/{$p->id}", [
            'name' => 'Kopi Tubruk', 'sku' => 'KPI-1', 'selling_price' => 12000,
            'min_stock' => 2, 'active' => '1',
        ])->assertRedirect('/app/product-details?id=' . $p->id);

        $this->assertSame('Kopi Tubruk', $p->fresh()->name);
        $this->assertEquals(12000, (float) $p->fresh()->selling_price);
        // Stok tidak ikut berubah lewat form ini.
        $this->assertSame(5, (int) $p->fresh()->current_stock);
    }

    public function test_sku_duplikat_ditolak(): void
    {
        $this->actingAs($this->user('owner'));
        Product::create(['name' => 'A', 'slug' => 'a', 'sku' => 'SKU-A', 'selling_price' => 1000]);
        $b = Product::create(['name' => 'B', 'slug' => 'b', 'sku' => 'SKU-B', 'selling_price' => 1000]);

        $this->put("/app/store/product/{$b->id}", [
            'name' => 'B', 'sku' => 'SKU-A', 'selling_price' => 1000,
        ])->assertSessionHasErrors('sku');
    }

    public function test_id_tidak_ada_kembali_ke_daftar(): void
    {
        $this->actingAs($this->user('owner'))
            ->get('/app/product-edit?id=999999')
            ->assertRedirect('/app/products-list');
    }
}
