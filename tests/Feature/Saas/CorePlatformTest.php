<?php

namespace Tests\Feature\Saas;

use App\Exceptions\Saas\QuotaExceededException;
use App\Models\Saas\Product;
use App\Models\Saas\ProductLicense;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantProductEntitlement;
use App\Services\Saas\ProductLicenseService;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\TenantDatabaseManager;
use App\Services\Saas\TenantLifecycleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * SaaS Core v1: Product Registry, product entitlement, license/device,
 * tenant lifecycle state machine, Core API, Tenant Dashboard workspace.
 */
class CorePlatformTest extends SaasTestCase
{
    private function tenantUser(string $slug, string $email, string $role = 'owner', string $password = 'password'): void
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            if (DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->where('email', $email)
                    ->update(['password' => Hash::make($password), 'role' => $role, 'active' => true]);
            } else {
                DB::connection('tenant')->table('users')->insert([
                    'name' => 'Uji', 'email' => $email, 'password' => Hash::make($password),
                    'role' => $role, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        } finally {
            $db->restoreCentral();
        }
    }

    private function centralUser(string $email, string $password = 'password'): \App\Models\Saas\GlobalUser
    {
        return \App\Models\Saas\GlobalUser::create([
            'name' => 'Uji', 'email' => $email, 'password' => $password, 'email_verified_at' => now(),
        ]);
    }

    private function membership(string $slug, \App\Models\Saas\GlobalUser $user, string $role = 'owner'): void
    {
        \App\Models\Saas\TenantMembership::create([
            'tenant_id' => Tenant::where('slug', $slug)->firstOrFail()->getKey(),
            'global_user_id' => $user->getKey(), 'role' => $role,
            'active' => true, 'accepted_at' => now(),
        ]);
    }

    private function apiToken(string $slug, string $email, string $password = 'password'): string
    {
        $res = $this->withHeader('X-Tenant-Slug', $slug)
            ->postJson('/api/v1/login', ['email' => $email, 'password' => $password]);
        $res->assertOk();

        return $res->json('token');
    }

    // ── Product Registry ────────────────────────────────────────────────

    public function test_default_products_seeded_and_available(): void
    {
        $products = app(ProductRegistryService::class)->ensureDefaults();
        $this->assertGreaterThanOrEqual(6, $products->count());
        $this->assertNotNull(Product::where('slug', 'pos-retail')->first());
        $this->assertNotNull(Product::where('slug', 'pos-resto')->first());
        $this->assertNotNull(Product::where('slug', 'saas-core')->where('is_platform', true)->first());
        // Idempoten: panggil kedua kali tidak menggandakan.
        app(ProductRegistryService::class)->ensureDefaults();
        $this->assertSame($products->count(), Product::count());
    }

    public function test_product_registry_create_publish_and_invalid_transition(): void
    {
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->post(route('saas.products.store'), [
            'slug' => 'pos-kafe', 'name' => 'POS Kafe', 'category' => 'fnb',
            'version' => '1.0.0', 'status' => 'draft', 'api_base_path' => '/api/kafe/v1',
        ])->assertSessionHas('success');
        $product = Product::where('slug', 'pos-kafe')->firstOrFail();
        $this->assertSame('draft', $product->status);
        $this->assertDatabaseHas('saas_product_versions', ['product_id' => $product->getKey(), 'version' => '1.0.0'], 'central');

        // Draft tidak boleh langsung ke maintenance (state machine).
        $this->actingAs($super, 'saas')->post(route('saas.products.status', $product->getKey()), [
            'status' => 'maintenance',
        ])->assertSessionHasErrors('status');

        $this->actingAs($super, 'saas')->post(route('saas.products.status', $product->getKey()), [
            'status' => 'published',
        ])->assertSessionHas('success');
        $this->assertSame('published', $product->fresh()->status);
        $this->actingAs($super, 'saas')->get('/saas/products')->assertOk()->assertSee('POS Kafe', false);
    }

    // ── Provisioning & entitlement ─────────────────────────────────────

    public function test_provisioning_grants_default_product_and_branch_mapping(): void
    {
        $tenant = $this->makeTenant('toko_prod');
        $this->assertTrue(app(\App\Services\Saas\EntitlementService::class)->hasProduct($tenant->fresh(), 'pos-retail'));
        $this->assertFalse(app(\App\Services\Saas\EntitlementService::class)->hasProduct($tenant->fresh(), 'pos-resto'));

        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $outletId = DB::connection('tenant')->table('outlets')->value('id');
            $this->assertDatabaseHas('outlet_products', [
                'outlet_id' => $outletId, 'product_slug' => 'pos-retail', 'active' => 1,
            ], 'tenant');
        } finally {
            $db->restoreCentral();
        }
    }

    public function test_product_limit_enforced_by_plan(): void
    {
        $tenant = $this->makeTenant('toko_plim');
        $plan = $tenant->activeSubscription->plan;
        $plan->update(['max_products' => 1]);
        $registry = app(ProductRegistryService::class);
        $registry->ensureDefaults();

        // Starter sudah punya pos-retail (1 produk) -> produk kedua ditolak 402.
        try {
            $registry->activate($tenant->fresh(), 'pos-resto', 'manual');
            $this->fail('Seharusnya kena batas produk.');
        } catch (QuotaExceededException $e) {
            $this->assertSame(402, $e->getStatusCode());
            $this->assertSame(QuotaExceededException::PRODUCT, $e->quotaCode);
        }
        $this->assertFalse(app(\App\Services\Saas\EntitlementService::class)->hasProduct($tenant->fresh(), 'pos-resto'));

        $plan->update(['max_products' => 2]);
        $registry->activate($tenant->fresh(), 'pos-resto', 'manual');
        $this->assertTrue(app(\App\Services\Saas\EntitlementService::class)->hasProduct($tenant->fresh(), 'pos-resto'));
    }

    // ── Lifecycle state machine ────────────────────────────────────────

    public function test_tenant_lifecycle_transitions_validated(): void
    {
        $tenant = $this->makeTenant('toko_life');
        $svc = app(TenantLifecycleService::class);

        $suspended = $svc->suspend($tenant->fresh(), 'uji');
        $this->assertSame('suspended', $suspended->status);
        // Suspended tidak boleh langsung ke pending.
        try {
            $svc->transition($suspended, 'pending');
            $this->fail('Transisi suspended -> pending harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        $archived = $svc->archive($suspended->fresh(), 'arsip');
        $this->assertSame('archived', $archived->status);
        $this->assertNotNull($archived->archived_at);
        // Archived tidak bisa kembali active.
        try {
            $svc->transition($archived->fresh(), 'active');
            $this->fail('Transisi archived -> active harus ditolak.');
        } catch (ValidationException) {
        }
        $pendingDelete = $svc->requestDeletion($archived->fresh(), 'hapus');
        $this->assertSame('deletion_pending', $pendingDelete->status);
        $this->assertNotNull($pendingDelete->deletion_requested_at);
        // Data tenant tidak dihapus otomatis.
        $this->assertNotNull(Tenant::find($tenant->getKey()));
    }

    public function test_superadmin_archive_and_deletion_routes(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_arch');
        $this->actingAs($super, 'saas')->post(route('saas.tenants.archive', $tenant->getKey()), ['reason' => 'uji'])
            ->assertSessionHas('success');
        $this->assertSame('archived', $tenant->fresh()->status);
        $this->actingAs($super, 'saas')->post(route('saas.tenants.deletion', $tenant->getKey()), ['reason' => 'uji'])
            ->assertSessionHas('success');
        $this->assertSame('deletion_pending', $tenant->fresh()->status);
        $this->actingAs($super, 'saas')->get(route('saas.tenants.show', $tenant->getKey()))
            ->assertOk()->assertSee('Produk &amp; Entitlement', false);
    }

    public function test_superadmin_can_activate_product_for_tenant(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_padm');
        app(ProductRegistryService::class)->ensureDefaults();
        $this->actingAs($super, 'saas')->post(route('saas.tenants.products.activate', $tenant->getKey()), [
            'product_slug' => 'pos-resto',
        ])->assertSessionHas('success');
        $this->assertTrue(app(\App\Services\Saas\EntitlementService::class)->hasProduct($tenant->fresh(), 'pos-resto'));
    }

    // ── License & device ───────────────────────────────────────────────

    public function test_license_issue_validate_device_limit_and_revoke(): void
    {
        $tenant = $this->makeTenant('toko_lic');
        app(ProductRegistryService::class)->ensureDefaults();
        $svc = app(ProductLicenseService::class);

        // Tanpa entitlement -> tidak boleh menerbitkan lisensi.
        try {
            $svc->issue($tenant->fresh(), 'pos-resto', 1);
            $this->fail('Issue tanpa entitlement harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('product', $e->errors());
        }

        app(ProductRegistryService::class)->activate($tenant->fresh(), 'pos-resto', 'manual');
        $license = $svc->issue($tenant->fresh(), 'pos-resto', 1);
        $this->assertSame('active', $license->status);

        $result = $svc->validate($tenant->fresh(), 'pos-resto', $license->license_key);
        $this->assertTrue($result['valid']);
        $this->assertNotEmpty($result['token']);
        $payload = $svc->verifyToken($result['token']);
        $this->assertSame($license->getKey(), $payload['lid']);

        $svc->activateDevice($license, 'device-1', 'HP Kasir', 'android');
        try {
            $svc->activateDevice($license, 'device-2', 'HP Kedua', 'android');
            $this->fail('Batas perangkat harus menolak perangkat kedua.');
        } catch (QuotaExceededException $e) {
            $this->assertSame(QuotaExceededException::DEVICE, $e->quotaCode);
        }
        // Idempoten untuk perangkat yang sama.
        $again = $svc->activateDevice($license, 'device-1');
        $this->assertSame('device-1', $again->device_id);

        $svc->revoke($license);
        $after = $svc->validate($tenant->fresh(), 'pos-resto', $license->license_key);
        $this->assertFalse($after['valid']);
        $this->assertSame('LICENSE_INACTIVE', $after['reason']);
        // Token lama otomatis tidak berlaku setelah lisensi dicabut.
        $this->assertNull($svc->verifyToken($result['token']));
    }

    public function test_superadmin_license_panel_and_issue(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_ladm');
        app(ProductRegistryService::class)->ensureDefaults();
        $this->actingAs($super, 'saas')->post(route('saas.licenses.store', $tenant->getKey()), [
            'product_slug' => 'pos-retail', 'device_limit' => 2, 'expires_days' => 30,
        ])->assertSessionHas('success');
        $this->assertSame(1, ProductLicense::where('tenant_id', $tenant->getKey())->count());
        $this->actingAs($super, 'saas')->get('/saas/licenses')->assertOk()->assertSee('POS Retail', false);
    }

    // ── Core API ───────────────────────────────────────────────────────

    public function test_core_api_context_products_branch_and_isolation(): void
    {
        $tenant = $this->makeTenant('toko_core');
        $this->tenantUser('toko_core', 'core@toko.test', 'owner');
        $global = $this->centralUser('core@toko.test');
        $this->membership('toko_core', $global, 'owner');
        app(ProductRegistryService::class)->ensureDefaults();
        $token = $this->apiToken('toko_core', 'core@toko.test');

        $headers = ['Authorization' => 'Bearer '.$token, 'X-Tenant-Slug' => 'toko_core'];
        $res = $this->withHeaders($headers)->getJson('/api/core/v1/context');
        $res->assertOk()
            ->assertJsonPath('data.tenant.slug', 'toko_core')
            ->assertJsonPath('data.user.email', 'core@toko.test')
            ->assertJsonPath('data.user.membership_role', 'owner');
        $slugs = collect($res->json('data.products'))->pluck('slug')->all();
        $this->assertContains('pos-retail', $slugs);
        $this->assertNotContains('pos-resto', $slugs);

        // Cabang valid & tidak valid.
        $outletId = TenantProductEntitlement::where('tenant_id', $tenant->getKey())->value('tenant_id');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        $outletId = DB::connection('tenant')->table('outlets')->value('id');
        $db->restoreCentral();

        $this->withHeaders($headers + ['X-Branch-Id' => $outletId])->getJson('/api/core/v1/context')
            ->assertOk()->assertJsonPath('data.branch_id', (int) $outletId);
        $this->withHeaders($headers + ['X-Branch-Id' => 99999])->getJson('/api/core/v1/context')
            ->assertForbidden()->assertJsonPath('code', 'BRANCH_FORBIDDEN');
        $this->flushHeaders();

        // Aktivasi produk (owner) lalu entitlement terbaca.
        $this->withHeaders($headers)->postJson('/api/core/v1/products/pos-resto/activate')
            ->assertOk()->assertJsonPath('data.product', 'pos-resto');
        $this->withHeaders($headers)->getJson('/api/core/v1/context?x=1')
            ->assertOk();
        $this->withHeaders($headers + ['X-Product' => 'pos-resto'])->getJson('/api/core/v1/products')
            ->assertOk();
        // Produk tanpa entitlement ditolak di endpoint produk.
        $this->withHeaders($headers + ['X-Product' => 'pos-laundry'])
            ->postJson('/api/core/v1/licenses/validate', ['license_key' => 'x'])
            ->assertForbidden()->assertJsonPath('code', 'PRODUCT_NOT_ENTITLED');

        // Health check.
        $this->withHeaders($headers)->getJson('/api/core/v1/health')
            ->assertOk()->assertJsonPath('data.status', 'ok');

        // Kontrak publik ada.
        $this->withHeaders($headers)->getJson('/api/core/v1/contract')
            ->assertOk()->assertJsonPath('data.core_api_version', config('saas.core_api_version'));
    }

    public function test_core_api_rejects_non_member_token(): void
    {
        $tenant = $this->makeTenant('toko_nomem');
        $this->tenantUser('toko_nomem', 'outsider@toko.test', 'kasir');
        $this->centralUser('outsider@toko.test');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        $user = \App\Models\User::where('email', 'outsider@toko.test')->firstOrFail();
        $token = $user->createToken('uji')->plainTextToken;
        $db->restoreCentral();

        $this->withHeaders(['Authorization' => 'Bearer '.$token, 'X-Tenant-Slug' => 'toko_nomem'])
            ->getJson('/api/core/v1/context')
            ->assertForbidden()->assertJsonPath('code', 'TENANT_FORBIDDEN');
    }

    public function test_core_api_license_validate_and_device_limit(): void
    {
        $tenant = $this->makeTenant('toko_clic');
        $this->tenantUser('toko_clic', 'clic@toko.test', 'owner');
        $global = $this->centralUser('clic@toko.test');
        $this->membership('toko_clic', $global, 'owner');
        app(ProductRegistryService::class)->ensureDefaults();
        app(ProductRegistryService::class)->activate($tenant->fresh(), 'pos-resto', 'manual');
        $license = app(ProductLicenseService::class)->issue($tenant->fresh(), 'pos-resto', 1);
        $token = $this->apiToken('toko_clic', 'clic@toko.test');

        $headers = [
            'Authorization' => 'Bearer '.$token, 'X-Tenant-Slug' => 'toko_clic',
            'X-Product' => 'pos-resto',
        ];
        $this->withHeaders($headers)->postJson('/api/core/v1/licenses/validate', [
            'license_key' => $license->license_key, 'device_id' => 'dev-a', 'device_name' => 'Kasir 1',
        ])->assertOk()->assertJsonPath('data.valid', true)->assertJsonPath('data.device.device_id', 'dev-a');

        $this->withHeaders($headers)->postJson('/api/core/v1/licenses/validate', [
            'license_key' => $license->license_key, 'device_id' => 'dev-b',
        ])->assertStatus(402)->assertJsonPath('code', 'DEVICE_LIMIT_REACHED');

        $this->withHeaders($headers)->postJson('/api/core/v1/licenses/validate', [
            'license_key' => 'LIC-SALAH',
        ])->assertStatus(422)->assertJsonPath('data.valid', false);
    }

    // ── Tenant Dashboard workspace ────────────────────────────────────

    public function test_tenant_workspace_renders_and_manages_branches_products(): void
    {
        $tenant = $this->makeTenant('toko_work');
        $this->tenantUser('toko_work', 'owner@toko.test', 'owner');
        $global = $this->centralUser('owner@toko.test');
        $this->membership('toko_work', $global, 'owner');
        app(ProductRegistryService::class)->ensureDefaults();
        $tenant->activeSubscription->plan->update(['max_outlets' => 3, 'max_products' => 3]);

        $this->post('/login', ['email' => 'owner@toko.test', 'password' => 'password'])
            ->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');

        $this->get('/app/workspace')->assertOk()
            ->assertSee('Toko toko_work', false)
            ->assertSee('POS Retail', false)
            ->assertSee('POS RestO', false);

        // Aktivasi produk dari Tenant Dashboard.
        $this->post(route('workspace.products.activate', 'pos-resto'))->assertSessionHas('success');
        $this->assertTrue(app(\App\Services\Saas\EntitlementService::class)->hasProduct($tenant->fresh(), 'pos-resto'));

        // Tambah cabang (masih dalam batas plan 3).
        $this->post(route('workspace.branches.store'), [
            'name' => 'Cabang Bekasi', 'code' => 'BKS', 'address' => 'Bekasi',
        ])->assertSessionHas('success');
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $outlet = \App\Models\Outlet::where('code', 'BKS')->firstOrFail();
            $this->assertSame('Cabang Bekasi', $outlet->name);
        } finally {
            $db->restoreCentral();
        }

        // Mapping produk cabang hanya menerima produk yang entitled.
        $this->post(route('workspace.branches.products', $outlet->getKey()), [
            'product_slugs' => ['pos-retail', 'pos-resto', 'pos-laundry'],
        ])->assertSessionHas('success');
        $db->useTenant($tenant->fresh());
        try {
            $rows = DB::connection('tenant')->table('outlet_products')
                ->where('outlet_id', $outlet->getKey())->pluck('product_slug')->sort()->values()->all();
            $this->assertSame(['pos-resto', 'pos-retail'], $rows);
        } finally {
            $db->restoreCentral();
        }
    }

    public function test_tenant_workspace_rejects_non_manager_mutation(): void
    {
        $tenant = $this->makeTenant('toko_kasir');
        $this->tenantUser('toko_kasir', 'kasir@toko.test', 'kasir');
        $global = $this->centralUser('kasir@toko.test');
        $this->membership('toko_kasir', $global, 'kasir');
        app(ProductRegistryService::class)->ensureDefaults();

        $this->post('/login', ['email' => 'kasir@toko.test', 'password' => 'password'])
            ->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
        $this->get('/app/workspace')->assertOk();
        $this->post(route('workspace.products.activate', 'pos-resto'))->assertForbidden();
        $this->post(route('workspace.branches.store'), ['name' => 'X', 'code' => 'X1'])->assertForbidden();
    }

    public function test_retail_access_blocked_when_retail_entitlement_disabled(): void
    {
        $tenant = $this->makeTenant('toko_noent');
        $this->tenantUser('toko_noent', 'noent@toko.test', 'owner');
        $global = $this->centralUser('noent@toko.test');
        $this->membership('toko_noent', $global, 'owner');
        app(ProductRegistryService::class)->deactivate($tenant->fresh(), 'pos-retail');

        $this->post('/login', ['email' => 'noent@toko.test', 'password' => 'password'])
            ->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
        $this->get('/app/workspace')->assertForbidden();
    }

    // ── Admin platform alias & fixed-domain hardening ────────────────

    public function test_admin_platform_alias_and_web_header_ignored(): void
    {
        $this->get('/admin/platform/products')->assertRedirect('/saas/products');
        $super = $this->makeSuperadmin();
        $this->actingAs($super, 'saas')->get('/saas/products')->assertOk();
        $this->actingAs($super, 'saas')->get('/saas/licenses')->assertOk();

        $this->makeTenant('toko_hdr2');
        // Header tenant dari client di jalur web tidak boleh membentuk konteks.
        $this->withHeaders(['X-Tenant-Slug' => 'toko_hdr2'])->get('/daftar')->assertOk();
        $this->assertNull(\App\Support\Saas\TenantContext::get());
    }
}
