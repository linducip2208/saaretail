<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Paritas fitur upload foto produk (dulu diuji via panel Filament,
 * kini 100% Tillora): tambah produk + gambar, ubah produk ganti gambar
 * (file lama dihapus).
 */
class ProductImageFilamentReproTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->owner = User::create([
            'name' => 'Owner', 'email' => 'owner@pimg.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
        Outlet::create(['name' => 'Toko Pusat', 'code' => 'TP001', 'active' => true]);
    }

    public function test_admin_edit_bisa_ganti_gambar(): void
    {
        $this->actingAs($this->owner);
        Storage::disk('public')->put('products/kopi-test.jpg', 'lama');
        $product = Product::create([
            'name' => 'Kopi Test', 'slug' => 'kopi-test', 'sku' => 'SKU001',
            'cost_price' => 10000, 'selling_price' => 15000,
            'current_stock' => 10, 'active' => true,
            'image' => 'products/kopi-test.jpg',
        ]);

        $this->put('/app/store/product/' . $product->id, [
            'name' => 'Kopi Test', 'sku' => 'SKU001', 'selling_price' => 15000,
            'image' => UploadedFile::fake()->image('baru.jpg', 400, 400),
        ])->assertRedirect('/app/product-details?id=' . $product->id);

        $product->refresh();
        $this->assertNotEquals('products/kopi-test.jpg', $product->image);
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);
        Storage::disk('public')->assertMissing('products/kopi-test.jpg');
    }

    public function test_admin_create_bisa_tambah_gambar(): void
    {
        $this->actingAs($this->owner);

        $this->post('/app/store/product', [
            'name' => 'Teh Test',
            'selling_price' => 8000,
            'cost_price' => 5000,
            'current_stock' => 5,
            'image' => UploadedFile::fake()->image('baru.jpg', 400, 400),
        ])->assertRedirect();

        $this->assertDatabaseHas('products', ['slug' => 'teh-test']);
        $p = Product::where('slug', 'teh-test')->first();
        $this->assertNotNull($p->image);
        Storage::disk('public')->assertExists($p->image);
    }
}
