<?php

namespace Tests\Feature;

use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use Tests\Feature\Saas\SaasTestCase;

/**
 * Regresi istilah UI: kata teknis "slug" tidak boleh tampil sebagai label
 * kepada pengguna (diganti ID Toko / Alamat Toko / Kode Produk / Alamat URL).
 */
class SlugTerminologyTest extends SaasTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
    }

    public function test_daftar_uses_friendly_store_address_wording_and_validation_message(): void
    {
        $this->get('/daftar')->assertOk()
            ->assertSee('Alamat Toko (subdomain)')
            ->assertDontSee('Slug tenant')
            ->assertDontSee('Slug menjadi');

        $this->post('/daftar', [
            'company_name' => 'PT Salah',
            'slug' => 'x',
            'owner_name' => 'Owner',
            'owner_email' => 'owner@invalid.test',
            'password' => 'password123',
            'plan_slug' => 'starter',
            'billing_cycle' => 'monthly',
        ])->assertSessionHasErrors('slug');

        $message = (string) session('errors')->first('slug');
        $this->assertStringContainsString('Alamat Toko', $message);
        $this->assertStringNotContainsString('Slug', $message);
    }

    public function test_blade_views_do_not_expose_slug_as_visible_label(): void
    {
        $dirs = [resource_path('views/saas'), resource_path('views/app'), resource_path('views/reseller')];
        $forbidden = [
            '/>\s*Slug\s*</i',
            '/Slug\s*\((?:opsional|kosongkan)/i',
            '/Slug\s+(?:tenant|plan|produk|halaman|artikel)/i',
            '/konfirmasi\s+slug/i',
            '/>\s*ketik\s+(?!\{\{)[^<]*\bslug\b[^<]*</i',
        ];

        foreach ($dirs as $dir) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                    continue;
                }
                $content = (string) file_get_contents($file->getPathname());
                foreach ($forbidden as $pattern) {
                    $this->assertDoesNotMatchRegularExpression(
                        $pattern,
                        $content,
                        'Label slug masih tampil di '.basename($file->getFilename())
                    );
                }
            }
        }
    }

    public function test_saas_admin_pages_use_friendly_terms(): void
    {
        $role = SaasRole::firstOrCreate(['slug' => 'superadmin'], ['name' => 'Superadmin']);
        $super = SaasUser::create([
            'name' => 'Super',
            'email' => 'super-slug@test.local',
            'password' => bcrypt('password'),
            'saas_role_id' => $role->getKey(),
            'active' => true,
        ]);

        $this->actingAs($super, 'saas')->get(route('saas.tenants'))->assertOk()
            ->assertSee('ID Toko')
            ->assertDontSee('>Slug<', false);

        $this->actingAs($super, 'saas')->get(route('saas.products'))->assertOk()
            ->assertDontSee('>Slug<', false);

        $this->actingAs($super, 'saas')->get(route('saas.products.list'))->assertOk()
            ->assertSee('Kode Produk')
            ->assertDontSee('>Slug<', false);

        $this->actingAs($super, 'saas')->get(route('saas.plans'))->assertOk()
            ->assertSee('Kode Paket')
            ->assertDontSee('>Slug<', false);

        $this->actingAs($super, 'saas')->get(route('saas.cms'))->assertOk()
            ->assertSee('Alamat URL')
            ->assertDontSee('Slug (opsional)');

        $this->actingAs($super, 'saas')->get(route('saas.gateways'))->assertOk();
    }
}
