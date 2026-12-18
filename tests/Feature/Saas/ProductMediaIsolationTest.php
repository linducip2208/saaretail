<?php

namespace Tests\Feature\Saas;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Saas\Product as SaasProduct;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\Tenant;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\ProductTenantDatabaseManager;
use App\Services\Saas\TenantDatabaseManager;
use App\Support\Saas\ProductTenantContext;
use App\Support\Saas\TenantContext;
use App\Support\Saas\TenantFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

/**
 * Isolasi foto produk & data per Company + Product Tenant:
 * foto bengkel hanya di folder product tenant bengkel, tidak bisa dibaca/dihapus
 * dari product tenant lain atau company lain.
 */
class ProductMediaIsolationTest extends SaasTestCase
{
    public function test_product_tenant_media_directories_are_isolated_per_company_and_product(): void
    {
        Storage::fake('public');
        $tenant = $this->makeTenant('toko_media');
        app(ProductRegistryService::class)->ensureDefaults();
        $bengkel = SaasProduct::where('slug', 'pos-bengkel')->firstOrFail();
        $laundry = SaasProduct::where('slug', 'pos-laundry')->firstOrFail();

        $ptBengkel = ProductTenant::create([
            'tenant_id' => $tenant->getKey(), 'product_id' => $bengkel->getKey(),
            'slug' => 'toko_media-pos-bengkel', 'name' => 'Toko Media — POS Bengkel',
            'database_name' => 'pt_bengkel_media', 'status' => 'active', 'health_status' => 'ok',
            'metadata' => ['provisioning_mode' => 'isolated_product_database'],
        ]);
        $ptLaundry = ProductTenant::create([
            'tenant_id' => $tenant->getKey(), 'product_id' => $laundry->getKey(),
            'slug' => 'toko_media-pos-laundry', 'name' => 'Toko Media — POS Laundry',
            'database_name' => 'pt_laundry_media', 'status' => 'active', 'health_status' => 'ok',
            'metadata' => ['provisioning_mode' => 'isolated_product_database'],
        ]);
        $ptDb = app(ProductTenantDatabaseManager::class);

        // Konteks bengkel: upload foto bengkel masuk folder product tenant bengkel.
        $ptDb->use($ptBengkel);
        try {
            $this->assertSame('pt/toko_media-pos-bengkel/products', TenantFiles::dir('products'));
            $bengkelPath = UploadedFile::fake()->image('ban-bengkel.jpg')->store(TenantFiles::dir('products'), 'public');
            $this->assertStringStartsWith('pt/toko_media-pos-bengkel/products/', $bengkelPath);
            Storage::disk('public')->assertExists($bengkelPath);
            $this->assertTrue(TenantFiles::ownsPath($bengkelPath));
            $this->assertNotNull((new Product(['image' => $bengkelPath]))->image_url);

            // Foto laundry (product tenant lain) tidak boleh diakses/dihapus dari konteks bengkel.
            $laundryPath = 'pt/toko_media-pos-laundry/products/selimut-laundry.jpg';
            Storage::disk('public')->put($laundryPath, 'foto-laundry');
            $this->assertFalse(TenantFiles::ownsPath($laundryPath));
            $this->assertFalse(TenantFiles::deleteOwned($laundryPath));
            Storage::disk('public')->assertExists($laundryPath);
            $this->assertNull((new Product(['image' => $laundryPath]))->image_url);
            $this->assertNull((new ProductVariant(['image' => $laundryPath]))->image_url);
        } finally {
            $ptDb->restore();
        }
        $this->assertNull(ProductTenantContext::get());

        // Konteks laundry punya folder sendiri, tidak pernah sama dengan bengkel.
        $ptDb->use($ptLaundry);
        try {
            $this->assertSame('pt/toko_media-pos-laundry/products', TenantFiles::dir('products'));
            $this->assertFalse(TenantFiles::ownsPath('pt/toko_media-pos-bengkel/products/ban-bengkel.jpg'));
            $this->assertTrue(TenantFiles::ownsPath('pt/toko_media-pos-laundry/products/selimut-laundry.jpg'));
            $this->assertNotNull((new Product(['image' => 'pt/toko_media-pos-laundry/products/selimut-laundry.jpg']))->image_url);
        } finally {
            $ptDb->restore();
        }

        // POS Retail legacy tetap memakai folder company lama (kompatibel data existing),
        // sementara produk lain selalu `pt/{slug}/...`.
        $retailPt = ProductTenant::where('tenant_id', $tenant->getKey())->whereHas('product', fn ($q) => $q->where('slug', 'pos-retail'))->firstOrFail();
        $ptDb->use($retailPt);
        try {
            $this->assertSame('t/toko_media/products', TenantFiles::dir('products'));
        } finally {
            $ptDb->restore();
        }
    }

    public function test_product_and_variant_models_reject_foreign_image_paths_and_hide_foreign_urls(): void
    {
        Storage::fake('public');
        $tenant = $this->makeTenant('toko_media2');
        Storage::disk('public')->put('t/other_company/products/leak.jpg', 'leak');
        Storage::disk('public')->put('t/toko_media2/products/own.jpg', 'own');

        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            // URL path tenant lain tidak pernah di-resolve.
            $foreign = new Product(['image' => 't/other_company/products/leak.jpg']);
            $this->assertNull($foreign->image_url);
            $own = new Product(['image' => 't/toko_media2/products/own.jpg']);
            $this->assertNotNull($own->image_url);
            $this->assertStringContainsString('t/toko_media2/products/own.jpg', $own->image_url);

            // Simpan produk dengan path tenant lain ditolak.
            try {
                Product::create([
                    'name' => 'Produk Bocor', 'selling_price' => 1000, 'cost_price' => 500,
                    'current_stock' => 1, 'active' => true, 'image' => 't/other_company/products/leak.jpg',
                ]);
                $this->fail('Path foto tenant lain seharusnya ditolak.');
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('cakupan', $e->getMessage());
            }

            $product = Product::create([
                'name' => 'Produk Sah', 'selling_price' => 2000, 'cost_price' => 1000,
                'current_stock' => 2, 'active' => true, 'image' => 't/toko_media2/products/own.jpg',
            ]);
            $this->assertNotNull($product->image_url);

            try {
                ProductVariant::create([
                    'product_id' => $product->getKey(), 'name' => 'Varian Bocor',
                    'selling_price' => 2000, 'current_stock' => 1,
                    'image' => 't/other_company/products/leak.jpg',
                ]);
                $this->fail('Path foto varian tenant lain seharusnya ditolak.');
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('cakupan', $e->getMessage());
            }

            // Hapus file tenant lain dari konteks tenant ini ditolak.
            $this->assertFalse(TenantFiles::deleteOwned('t/other_company/products/leak.jpg'));
            Storage::disk('public')->assertExists('t/other_company/products/leak.jpg');
        } finally {
            $db->restoreCentral();
        }
    }

    public function test_isolate_legacy_media_command_copies_and_updates_only_owned_media(): void
    {
        Storage::fake('public');
        $tenant = $this->makeTenant('toko_iso');
        Storage::disk('public')->put('products/legacy.jpg', 'legacy-bytes');
        Storage::disk('public')->put('t/other/products/leak.jpg', 'leak-bytes');

        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $product = Product::create([
                'name' => 'Kopi Legacy', 'selling_price' => 15000, 'cost_price' => 8000,
                'current_stock' => 5, 'active' => true, 'image' => 'products/legacy.jpg',
            ]);
            $variant = ProductVariant::create([
                'product_id' => $product->getKey(), 'name' => 'Varian Legacy',
                'selling_price' => 15000, 'current_stock' => 1, 'image' => 'products/legacy.jpg',
            ]);
            // Simulasikan baris lama yang telanjur menunjuk file tenant lain.
            $foreign = Product::withoutEvents(fn () => Product::create([
                'name' => 'Kopi Bocor', 'slug' => 'kopi-bocor', 'sku' => 'SKU-BOCOR',
                'barcode' => '8990000000999', 'selling_price' => 10000, 'cost_price' => 5000,
                'current_stock' => 1, 'active' => true, 'image' => 't/other/products/leak.jpg',
            ]));
        } finally {
            $db->restoreCentral();
        }

        $this->artisan('saas:products:isolate-media', ['--tenant' => 'toko_iso'])
            ->expectsOutputToContain('"migrated":2')
            ->expectsOutputToContain('"foreign":1')
            ->assertSuccessful();

        $db->useTenant($tenant->fresh());
        try {
            $product->refresh();
            $variant->refresh();
            $foreign->refresh();
            $this->assertSame('t/toko_iso/products/legacy.jpg', $product->image);
            $this->assertSame('t/toko_iso/products/variants/legacy.jpg', $variant->image);
            Storage::disk('public')->assertExists('t/toko_iso/products/legacy.jpg');
            Storage::disk('public')->assertExists('t/toko_iso/products/variants/legacy.jpg');
            $this->assertNotNull($product->image_url);
            $this->assertNotNull($variant->image_url);
            // File global lama tidak dihapus (kompatibilitas tenant lain yang belum dimigrasi).
            Storage::disk('public')->assertExists('products/legacy.jpg');
            // Path tenant lain tidak disalin dan tetap tidak bisa ditampilkan.
            $this->assertSame('t/other/products/leak.jpg', $foreign->image);
            $this->assertNull($foreign->image_url);
            Storage::disk('public')->assertMissing('t/toko_iso/products/leak.jpg');
        } finally {
            $db->restoreCentral();
        }

        // Jalankan lagi idempoten: tidak ada migrasi/duplikasi baru.
        $this->artisan('saas:products:isolate-media', ['--tenant' => 'toko_iso'])
            ->expectsOutputToContain('"migrated":0')
            ->assertSuccessful();
        Storage::disk('public')->assertExists('t/toko_iso/products/legacy.jpg');
    }
}
