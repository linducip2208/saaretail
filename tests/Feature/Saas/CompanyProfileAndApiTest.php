<?php

namespace Tests\Feature\Saas;

use App\Models\Outlet;
use App\Models\Saas\CompanyApiKey;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\Product;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Models\User;
use App\Services\Saas\EventBusService;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;

/**
 * Company profile, branch location, report branch scope, dan API Core tambahan.
 */
class CompanyProfileAndApiTest extends SaasTestCase
{
    private function ensureTenantUser(string $slug, string $email, string $role = 'owner', array $outletIds = []): Tenant
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            if (! DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->insert([
                    'name' => 'User '.$role, 'email' => $email, 'password' => bcrypt('password'),
                    'role' => $role, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $user = User::where('email', $email)->firstOrFail();
            if ($outletIds !== []) {
                $user->outlets()->syncWithoutDetaching($outletIds);
            }
        } finally {
            $db->restoreCentral();
        }
        if (! GlobalUser::where('email', $email)->exists()) {
            GlobalUser::create(['name' => 'User '.$role, 'email' => $email, 'password' => 'password', 'email_verified_at' => now()]);
        }
        $global = GlobalUser::where('email', $email)->firstOrFail();
        TenantMembership::firstOrCreate(
            ['tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey()],
            ['role' => $role === 'owner' ? 'owner' : ($role === 'kasir' ? 'cashier' : $role), 'active' => true, 'accepted_at' => now()]
        );

        return $tenant;
    }

    private function loginTenant(string $slug, string $email): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    public function test_company_profile_and_branch_location_fields_via_admin_and_workspace(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_profil');
        $tenant->activeSubscription->plan->update(['max_outlets' => 5]);

        $payload = [
            'company_name' => 'PT Toko Profil', 'legal_name' => 'PT Toko Profil Sejahtera',
            'tax_id' => '01.234.567.8-901.000', 'business_type' => 'retail', 'phone' => '021-555',
            'website_url' => 'https://profil.contoh.id', 'address' => 'Jl. Merdeka No. 1',
            'province' => 'DKI Jakarta', 'city' => 'Jakarta Pusat', 'district' => 'Menteng',
            'postal_code' => '10110', 'timezone' => 'Asia/Jakarta',
            'billing_email' => 'billing@profil.id', 'billing_address' => 'Jl. Tagihan No. 2',
        ];
        $this->actingAs($super, 'saas')->post(route('saas.tenants.profile', $tenant->getKey()), $payload)
            ->assertSessionHas('success');
        $tenant->refresh();
        $this->assertSame('PT Toko Profil Sejahtera', $tenant->legal_name);
        $this->assertSame('Jakarta Pusat', $tenant->city);
        $this->assertTrue(SaasAuditLog::where('action', 'tenant.profile_updated')->exists());
        $this->actingAs($super, 'saas')->get(route('saas.tenants.show', $tenant->getKey()))->assertOk()
            ->assertSee('Profil Perusahaan', false)->assertSee('PT Toko Profil Sejahtera', false);

        // Owner mengubah profil dari workspace company.
        $this->ensureTenantUser('toko_profil', 'owner@profil.test');
        $this->loginTenant('toko_profil', 'owner@profil.test');
        $this->post(route('workspace.company-profile.update'), array_merge($payload, [
            'company_name' => 'Toko Profil Updated', 'city' => 'Bandung', 'province' => 'Jawa Barat', 'timezone' => 'Asia/Jakarta',
        ]))->assertSessionHas('success');
        $this->assertSame('Bandung', $tenant->fresh()->city);
        $this->assertSame('Toko Profil Updated', $tenant->fresh()->company_name);
        $this->assertTrue(SaasAuditLog::where('action', 'company.profile_updated')->exists());

        // Tambah cabang dengan alamat & lokasi lengkap.
        $this->post(route('workspace.branches.store'), [
            'name' => 'Cabang Bekasi', 'code' => 'BKS-01', 'address' => 'Jl. Ahmad Yani No. 3',
            'province' => 'Jawa Barat', 'city' => 'Bekasi', 'district' => 'Bekasi Selatan',
            'postal_code' => '17141', 'timezone' => 'Asia/Jakarta', 'phone' => '021-777',
            'location_notes' => 'Lantai 1 sebelah pintu masuk',
        ])->assertSessionHas('success');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $outlet = Outlet::where('code', 'BKS-01')->firstOrFail();
            $this->assertSame('Bekasi', $outlet->city);
            $this->assertSame('Bekasi Selatan', $outlet->district);
            $this->assertSame('17141', $outlet->postal_code);
            $this->assertSame('Asia/Jakarta', $outlet->timezone);
        } finally {
            $db->restoreCentral();
        }

        // Non-manager ditolak mengubah profil perusahaan.
        $this->post('/logout');
        $this->ensureTenantUser('toko_profil', 'kasir@profil.test', 'kasir');
        $this->loginTenant('toko_profil', 'kasir@profil.test');
        $this->post(route('workspace.company-profile.update'), $payload)->assertForbidden();
    }

    public function test_company_reports_are_scoped_to_accessible_outlets_for_cashier(): void
    {
        $tenant = $this->makeTenant('toko_scope');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $outlet1 = Outlet::firstOrFail();
            $outlet2 = Outlet::create([
                'name' => 'Cabang Dua', 'code' => 'CAB2', 'address' => 'Jl. Dua', 'active' => true,
                'city' => 'Depok', 'province' => 'Jawa Barat', 'timezone' => 'Asia/Jakarta',
            ]);
        } finally {
            $db->restoreCentral();
        }
        $this->ensureTenantUser('toko_scope', 'owner@scope.test', 'owner');
        $this->ensureTenantUser('toko_scope', 'kasir@scope.test', 'kasir', [$outlet1->getKey()]);

        $bus = app(EventBusService::class);
        $product = Product::where('slug', 'pos-retail')->firstOrFail();
        $today = now()->toDateString();
        $ctx = ['company_tenant_id' => $tenant->getKey(), 'product_id' => $product->getKey()];
        foreach ([[$outlet1->getKey(), 100000, 60000, 10000], [$outlet2->getKey(), 200000, 120000, 20000]] as [$oid, $gross, $cogs, $opex]) {
            $bus->ingest('sale.completed', [
                'outlet_id' => (string) $oid, 'currency' => 'IDR', 'occurred_at' => $today,
                'gross_sales' => $gross, 'discounts' => 0, 'cogs' => $cogs, 'cash_collected' => $gross, 'receivable' => 0,
            ], $ctx);
            $bus->ingest('expense.recorded', [
                'outlet_id' => (string) $oid, 'currency' => 'IDR', 'occurred_at' => $today, 'amount' => $opex,
            ], $ctx);
        }

        // Kasir hanya melihat angka outlet yang ditugaskan (bukan outlet 2).
        $this->loginTenant('toko_scope', 'kasir@scope.test');
        $res = $this->get('/app/workspace/reports/consolidated_sales?from='.$today.'&to='.$today);
        $res->assertOk()->assertSee('100000', false)->assertDontSee('200000', false);
        $this->get('/app/workspace/reports/consolidated_sales?outlet_id='.$outlet2->getKey())->assertForbidden();
        $this->get('/app/workspace/reports/consolidated_sales?format=csv&outlet_id='.$outlet2->getKey())->assertForbidden();
        $this->get('/app/workspace/reports/consolidated_profit_loss?from='.$today.'&to='.$today)->assertOk()
            ->assertSee('100000', false)->assertDontSee('200000', false);
        // Laporan tambahan tersedia & tetap ter-scope.
        foreach (['purchase_summary', 'cash_flow', 'tax_summary', 'payment_report', 'reconciliation', 'branch_performance'] as $key) {
            $this->get('/app/workspace/reports/'.$key.'?from='.$today.'&to='.$today)->assertOk();
        }
        $this->get('/app/workspace/reports/cash_flow?from='.$today.'&to='.$today)->assertOk()
            ->assertSee('100000', false)->assertDontSee('200000', false);

        // Owner melihat kedua outlet dan bisa memfilter outlet 2.
        $this->post('/logout');
        $this->loginTenant('toko_scope', 'owner@scope.test');
        $this->get('/app/workspace/reports/consolidated_sales?from='.$today.'&to='.$today)->assertOk()
            ->assertSee('100000', false)->assertSee('200000', false);
        $this->get('/app/workspace/reports/consolidated_sales?from='.$today.'&to='.$today.'&outlet_id='.$outlet2->getKey())->assertOk()
            ->assertSee('200000', false);
        // Export PDF/CSV tersedia dan memakai scope outlet yang sama.
        $this->get('/app/workspace/reports/cash_flow?format=csv&from='.$today.'&to='.$today)->assertOk();
        $this->get('/app/workspace/reports/cash_flow?format=xlsx&from='.$today.'&to='.$today)->assertOk();
        $this->get('/app/workspace/reports/cash_flow?format=pdf&from='.$today.'&to='.$today)->assertOk();
    }

    public function test_core_api_subscription_branches_users_reports_and_api_key_integration(): void
    {
        $tenant = $this->makeTenant('toko_apiplus');
        $this->ensureTenantUser('toko_apiplus', 'owner@apiplus.test');
        $login = $this->postJson('/api/v1/login', ['email' => 'owner@apiplus.test', 'password' => 'password'])->assertOk();
        $token = $login->json('token');
        $headers = ['Authorization' => 'Bearer '.$token, 'X-Tenant-Slug' => 'toko_apiplus'];

        $this->withHeaders($headers)->getJson('/api/core/v1/subscription')->assertOk()
            ->assertJsonPath('data.tenant.slug', 'toko_apiplus')
            ->assertJsonStructure(['data' => ['subscription', 'products']]);
        $this->withHeaders($headers)->getJson('/api/core/v1/branches')->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'code', 'province', 'city', 'timezone']]]);
        $this->withHeaders($headers)->getJson('/api/core/v1/users')->assertOk()
            ->assertJsonFragment(['email' => 'owner@apiplus.test']);
        $this->withHeaders($headers)->getJson('/api/core/v1/reports/metadata')->assertOk()
            ->assertJsonPath('data.formats', ['html', 'pdf', 'xlsx', 'csv', 'print'])
            ->assertJsonStructure(['data' => ['company_reports', 'platform_reports']]);
        $this->withHeaders($headers)->getJson('/api/core/v1/financial/summary')->assertOk()
            ->assertJsonPath('data.meta.data_completeness', 'no_data');

        // API key integration (hash SHA-256, key dicabut ditolak, tenant mismatch ditolak).
        $plain = 'sk_live_'.str_repeat('a', 48);
        CompanyApiKey::create([
            'tenant_id' => $tenant->getKey(), 'name' => 'Integrasi Bengkel',
            'key_prefix' => substr($plain, 0, 14), 'key_hash' => hash('sha256', $plain), 'abilities' => ['*'],
        ]);
        $this->flushHeaders();
        $this->withHeaders(['X-Api-Key' => $plain])->getJson('/api/core/v1/integration/context')->assertOk()
            ->assertJsonPath('data.tenant.slug', 'toko_apiplus')
            ->assertJsonPath('data.api_key.name', 'Integrasi Bengkel');
        $this->assertNotNull(CompanyApiKey::where('tenant_id', $tenant->getKey())->value('last_used_at'));
        $this->flushHeaders();
        $this->getJson('/api/core/v1/integration/context')->assertUnauthorized();

        $other = $this->makeTenant('toko_apilain');
        $this->flushHeaders();
        $this->withHeaders(['X-Api-Key' => $plain, 'X-Tenant-Slug' => 'toko_apilain'])
            ->getJson('/api/core/v1/integration/context')->assertForbidden();
        CompanyApiKey::where('tenant_id', $tenant->getKey())->update(['revoked_at' => now()]);
        $this->flushHeaders();
        $this->withHeaders(['X-Api-Key' => $plain])->getJson('/api/core/v1/integration/context')->assertUnauthorized();
    }
}
