<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\GlobalUser;
use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantMembership;
use App\Services\Saas\ProductRegistryService;
use App\Services\Saas\ProductTenantDatabaseManager;
use App\Services\Saas\ProductTenantProvisioner;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

/**
 * Product Tenant: Company + Product = database terisolasi sendiri.
 */
class ProductTenantTest extends SaasTestCase
{
    private function tempMigrations(): string
    {
        $dir = storage_path('framework/testing/pt_mig_'.uniqid());
        File::ensureDirectoryExists($dir);
        File::put($dir.'/2026_01_01_000001_create_min_product_tables.php', <<<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('outlets', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('code')->unique(); $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->unique(); $t->string('password');
            $t->string('role')->default('owner'); $t->boolean('active')->default(true); $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('users'); Schema::dropIfExists('outlets'); }
};
PHP);

        return $dir;
    }

    private function loginTenant(string $slug, string $email): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    private function tenantUser(string $slug, string $email): void
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            if (! DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->insert([
                    'name' => 'Owner', 'email' => $email, 'password' => bcrypt('password'),
                    'role' => 'owner', 'active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        } finally {
            $db->restoreCentral();
        }
    }

    public function test_company_provisioning_registers_legacy_retail_product_tenant(): void
    {
        $tenant = $this->makeTenant('toko_ptlegacy');
        $pt = ProductTenant::where('tenant_id', $tenant->getKey())->whereHas('product', fn ($q) => $q->where('slug', 'pos-retail'))->firstOrFail();
        $this->assertSame('active', $pt->status);
        $this->assertSame($tenant->database_name, $pt->database_name);
        $this->assertTrue((bool) ($pt->metadata['legacy_shared_company_db'] ?? false));
        $this->assertSame('ok', $pt->health_status);
        $this->assertSame(1, ProductTenant::where('tenant_id', $tenant->getKey())->count());
    }

    public function test_second_product_gets_its_own_isolated_database(): void
    {
        $tenant = $this->makeTenant('toko_ptmulti');
        app(ProductRegistryService::class)->ensureDefaults();
        $dir = $this->tempMigrations();
        config(['saas.product_adapters.pos-resto.migrations_path' => $dir]);

        try {
            $pt = app(ProductTenantProvisioner::class)->create($tenant->fresh(), 'pos-resto');
            $pt->refresh();
            $this->assertSame('active', $pt->status);
            $this->assertSame('ok', $pt->health_status);
            $this->assertNotSame($tenant->database_name, $pt->database_name);
            $this->assertStringContainsString('pt_', $pt->database_name);
            $this->assertTrue(file_exists(\App\Support\Saas\TenantPaths::file($pt->database_name)));
            $this->assertGreaterThan(0, $pt->migrationStatuses()->where('status', 'migrated')->count());

            // Data operasional ada di DB product tenant, bukan DB retail company.
            $ptDb = app(ProductTenantDatabaseManager::class);
            $ptDb->use($pt->fresh());
            try {
                $this->assertSame(1, DB::connection('product_tenant')->table('outlets')->where('code', 'PUSAT')->count());
                $this->assertTrue(DB::connection('product_tenant')->table('users')->where('email', $tenant->owner_email)->exists());
                $this->assertFalse(DB::connection('product_tenant')->getSchemaBuilder()->hasTable('products'));
            } finally {
                $ptDb->restore();
            }

            // DB retail company tetap utuh dan terpisah.
            $tenantDb = app(TenantDatabaseManager::class);
            $tenantDb->useTenant($tenant->fresh());
            try {
                $this->assertTrue(DB::connection('tenant')->getSchemaBuilder()->hasTable('products'));
                $this->assertFalse(DB::connection('tenant')->getSchemaBuilder()->hasTable('outlets') && DB::connection('tenant')->table('outlets')->where('code', 'PUSAT2')->exists());
            } finally {
                $tenantDb->restoreCentral();
            }

            // Health check bisa dijalankan ulang.
            $this->assertTrue(app(ProductTenantProvisioner::class)->healthCheck($pt->fresh()));

            // Idempoten: create ulang mengembalikan record sama.
            $again = app(ProductTenantProvisioner::class)->create($tenant->fresh(), 'pos-resto');
            $this->assertSame($pt->getKey(), $again->getKey());
            $this->assertSame(1, ProductTenant::where('tenant_id', $tenant->getKey())->whereHas('product', fn ($q) => $q->where('slug', 'pos-resto'))->count());
        } finally {
            File::deleteDirectory($dir);
        }
    }

    public function test_unavailable_product_adapter_fails_safely_without_fake_schema(): void
    {
        $tenant = $this->makeTenant('toko_ptblock');
        app(ProductRegistryService::class)->ensureDefaults();
        config(['saas.product_adapters.pos-bengkel.migrations_path' => null]);
        try {
            app(ProductTenantProvisioner::class)->create($tenant->fresh(), 'pos-bengkel');
            $this->fail('Seharusnya ditolak karena adapter belum tersedia.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('product', $e->errors());
        }
        $this->assertFalse(ProductTenant::where('tenant_id', $tenant->getKey())->whereHas('product', fn ($q) => $q->where('slug', 'pos-bengkel'))->exists());
    }

    public function test_superadmin_product_tenant_pages_and_actions(): void
    {
        $super = $this->makeSuperadmin();
        $tenant = $this->makeTenant('toko_ptadm');
        $pt = ProductTenant::where('tenant_id', $tenant->getKey())->firstOrFail();

        $this->actingAs($super, 'saas')->get('/saas/product-tenants')->assertOk()
            ->assertSee('Product Tenant Management', false)->assertSee('toko_ptadm', false);
        $this->actingAs($super, 'saas')->get(route('saas.product-tenants.show', $pt->getKey()))->assertOk()
            ->assertSee('Provisioning History', false)->assertSee('Migration Status', false);

        $this->actingAs($super, 'saas')->post(route('saas.product-tenants.suspend', $pt->getKey()))->assertSessionHas('success');
        $this->assertSame('suspended', $pt->fresh()->status);
        $this->actingAs($super, 'saas')->post(route('saas.product-tenants.reactivate', $pt->getKey()))->assertSessionHas('success');
        $this->assertSame('active', $pt->fresh()->status);
        $this->actingAs($super, 'saas')->post(route('saas.product-tenants.health', $pt->getKey()))->assertSessionHas('success');
        $this->actingAs($super, 'saas')->post(route('saas.product-tenants.retry', $pt->getKey()))->assertSessionHas('success');
    }

    public function test_company_workspace_and_core_api_expose_product_tenants(): void
    {
        $tenant = $this->makeTenant('toko_ptws');
        app(ProductRegistryService::class)->ensureDefaults();
        $this->tenantUser('toko_ptws', 'pt@toko.test');
        $global = GlobalUser::create(['name' => 'Owner', 'email' => 'pt@toko.test', 'password' => 'password', 'email_verified_at' => now()]);
        TenantMembership::create([
            'tenant_id' => $tenant->getKey(), 'global_user_id' => $global->getKey(),
            'role' => 'owner', 'active' => true, 'accepted_at' => now(),
        ]);
        $this->loginTenant('toko_ptws', 'pt@toko.test');

        $this->get('/app/workspace')->assertOk()->assertSee('Product Tenant', false)->assertSee('toko_ptws-pos-retail', false);

        $res = $this->postJson('/api/v1/login', ['email' => 'pt@toko.test', 'password' => 'password']);
        $res->assertOk();
        $token = $res->json('token');
        $headers = ['Authorization' => 'Bearer '.$token, 'X-Tenant-Slug' => 'toko_ptws'];
        $this->withHeaders($headers)->getJson('/api/core/v1/product-tenants')->assertOk()
            ->assertJsonPath('data.0.product_slug', 'pos-retail')
            ->assertJsonPath('data.0.status', 'active');
        // Provision produk belum entitled -> 403.
        $this->withHeaders($headers)->postJson('/api/core/v1/product-tenants/pos-resto/provision')
            ->assertForbidden()->assertJsonPath('code', 'PRODUCT_NOT_ENTITLED');
    }

    public function test_product_tenant_rbac_requires_tenants_manage(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true])->assertSuccessful();
        $role = \App\Models\Saas\SaasRole::where('slug', 'viewer')->firstOrFail();
        $viewer = \App\Models\Saas\SaasUser::create([
            'name' => 'Viewer', 'email' => 'ptviewer@test.local', 'password' => 'password123',
            'saas_role_id' => $role->getKey(), 'active' => true,
        ]);
        $this->actingAs($viewer, 'saas')->get('/saas/product-tenants')->assertForbidden();
    }
}
