<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataAppTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@master.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function kasir(): User
    {
        $r = \App\Models\Role::firstOrCreate(['slug' => 'kasir-test'], ['name' => 'Kasir Test']);
        foreach (['pos-access', 'view-transaksi', 'view-inventori', 'view-operasional'] as $slug) {
            $p = \App\Models\Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'group' => 'test']);
            $r->permissions()->syncWithoutDetaching([$p->id]);
        }
        $u = User::create([
            'name' => 'Kasir', 'email' => 'kasir@master.test',
            'password' => 'password', 'role' => 'kasir-test', 'active' => true,
        ]);
        $u->assignRole($r);

        return $u;
    }

    public function test_tamu_dialihkan(): void
    {
        $this->get('/app/master/categories')->assertRedirect('/login');
        $this->get('/app/master/brands')->assertRedirect('/login');
    }

    public function test_kasir_ditolak_master_data(): void
    {
        $this->actingAs($this->kasir());
        // Kasir test ini tidak punya view-master-data / view-finance.
        $this->get('/app/master/categories')->assertForbidden();
        $this->get('/app/master/payment-methods')->assertForbidden();
        $this->post('/app/master/categories', ['name' => 'X'])->assertForbidden();
    }

    public function test_kategori_crud_dan_slug_otomatis(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/master/categories', ['name' => 'Minuman Ringan'])
            ->assertRedirect();
        $cat = Category::where('slug', 'minuman-ringan')->firstOrFail();

        $this->put("/app/master/categories/{$cat->id}", ['name' => 'Minuman'])
            ->assertRedirect(route('master.categories'));
        $this->assertSame('minuman', $cat->fresh()->slug);

        Product::create([
            'name' => 'Teh', 'slug' => 'teh', 'sku' => 'TEH-1', 'selling_price' => 5000,
            'current_stock' => 10, 'category_id' => $cat->id,
        ]);
        $this->delete("/app/master/categories/{$cat->id}")->assertSessionHasErrors();

        Product::where('category_id', $cat->id)->delete();
        $this->delete("/app/master/categories/{$cat->id}")->assertRedirect();
        $this->assertSame(0, Category::count());
    }

    public function test_brand_unit_payment_crud(): void
    {
        $this->actingAs($this->owner());

        $this->post('/app/master/brands', ['name' => 'ABC'])->assertRedirect();
        $this->assertSame('abc', Brand::firstOrFail()->slug);

        $this->post('/app/master/units', ['name' => 'Pcs', 'code' => 'PCS'])->assertRedirect();
        $this->assertDatabaseHas('units', ['code' => 'PCS']);

        $this->post('/app/master/payment-methods', [
            'name' => 'Tunai', 'code' => 'CASH', 'type' => 'offline',
        ])->assertRedirect();
        $this->assertDatabaseHas('payment_methods', ['code' => 'CASH']);

        $this->get('/app/master/payment-methods')->assertOk()->assertSee('Tunai');
    }

    public function test_nav_memuat_master_data(): void
    {
        $html = $this->actingAs($this->owner())->get('/app')->content();
        foreach (['/app/master/categories', '/app/master/brands', '/app/master/units', '/app/master/payment-methods'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
    }
}
