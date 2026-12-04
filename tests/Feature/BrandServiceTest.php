<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\SystemSetting;
use App\Services\BrandService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Brand global tunggal: 1 instalasi = 1 brand, outlet tidak boleh
 * menimpa identitas brand.
 */
class BrandServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_dari_config(): void
    {
        $this->assertSame(config('app.name'), BrandService::get('business_name'));
        $this->assertSame('#4F46E5', BrandService::color('primary_color'));
        $this->assertSame('6281296052010', BrandService::get('whatsapp'));
    }

    public function test_set_get_roundtrip_global(): void
    {
        BrandService::set('business_name', 'Toko Maju Jaya');
        BrandService::set('legal_name', 'PT Maju Jaya Abadi');

        $this->assertSame('Toko Maju Jaya', BrandService::get('business_name'));
        $this->assertSame(1, SystemSetting::where('key', 'business_name')->whereNull('outlet_id')->count());
    }

    public function test_override_outlet_diabaikan_untuk_brand(): void
    {
        BrandService::set('business_name', 'Brand Pusat');
        $outlet = Outlet::create(['name' => 'Cabang', 'code' => 'CBG', 'active' => true]);
        SystemSetting::create(['key' => 'business_name', 'value' => 'Brand Cabang', 'outlet_id' => $outlet->id]);

        $this->assertSame('Brand Pusat', BrandService::get('business_name'));
    }

    public function test_warna_tidak_valid_fallback(): void
    {
        BrandService::set('primary_color', 'bukan-warna');

        $this->assertSame('#4F46E5', BrandService::color('primary_color'));
    }

    public function test_api_array_hanya_data_publik(): void
    {
        $arr = BrandService::toApiArray();

        foreach (['business_name', 'logo_url', 'primary_color', 'contact_email', 'whatsapp'] as $key) {
            $this->assertArrayHasKey($key, $arr);
        }
        foreach (['signature', 'activation_key', 'lock', 'expires_at', 'installation_id'] as $secret) {
            $this->assertArrayNotHasKey($secret, $arr, 'API brand tidak boleh membocorkan: '.$secret);
        }
    }

    public function test_outlet_tidak_punya_kolom_brand(): void
    {
        foreach (['logo', 'brand_name', 'primary_color', 'business_name'] as $col) {
            $this->assertFalse(Schema::hasColumn('outlets', $col), "outlets.$col tidak boleh ada.");
        }

        Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        Outlet::create(['name' => 'Cabang', 'code' => 'CBG', 'active' => true]);
        BrandService::set('business_name', 'Satu Brand');

        $this->assertSame(2, Outlet::count());
        $this->assertSame('Satu Brand', BrandService::get('business_name'));
    }

    public function test_missing_items_checklist(): void
    {
        $missing = BrandService::missingItems();

        $this->assertNotEmpty($missing);
        $this->assertTrue(collect($missing)->contains(fn ($m) => str_contains($m, 'legal_name')));
    }
}
