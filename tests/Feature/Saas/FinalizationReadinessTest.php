<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use App\Services\Saas\ReportCatalogService;
use App\Services\Saas\TenantPlanService;

class FinalizationReadinessTest extends SaasTestCase
{
    public function test_superadmin_can_open_readiness_dashboard_and_json(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        app(TenantPlanService::class)->ensureDefaults();
        app(ReportCatalogService::class)->ensureCatalog();
        $tenant = $this->makeTenant('toko_ready');

        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get('/saas/readiness')->assertOk()
            ->assertSee('Finalization Readiness', false)
            ->assertSee('Central DB', false)
            ->assertSee('toko_ready', false)
            ->assertSee('Skor Fitur Aktual', false)
            ->assertSee('Blocker', false)
            ->assertSee('Restore drill', false);

        $json = $this->actingAs($super, 'saas')->getJson('/saas/readiness')->assertOk();
        $data = $json->json('data');
        $this->assertArrayHasKey('checks', $data);
        $this->assertArrayHasKey('features', $data);
        $this->assertArrayHasKey('blockers', $data);
        $this->assertGreaterThan(0, $data['summary']['checks_total']);
        $this->assertEqualsCanonicalizing(
            ['F-01', 'F-28'],
            [collect($data['features'])->first()['id'], collect($data['features'])->last()['id']]
        );
        $tenantRow = collect($data['tenants'])->firstWhere('slug', 'toko_ready');
        $this->assertNotNull($tenantRow);
        $this->assertTrue($tenantRow['subscription_active']);
        $this->assertTrue($tenantRow['has_pos_retail']);
        // Skor aktual bukan klaim 100 tanpa bukti.
        $this->assertLessThan(100, collect($data['features'])->max('score'));
    }

    public function test_non_monitoring_role_cannot_open_readiness(): void
    {
        $role = SaasRole::firstOrCreate(['slug' => 'customer'], ['name' => 'Pelanggan SaaS']);
        $user = SaasUser::create([
            'name' => 'Customer', 'email' => 'customer@ready.test',
            'password' => bcrypt('password123'), 'saas_role_id' => $role->getKey(), 'active' => true,
        ]);

        $this->actingAs($user, 'saas')->get('/saas/readiness')->assertForbidden();
        $this->actingAs($user, 'saas')->getJson('/saas/readiness')->assertForbidden();
    }
}
