<?php

namespace Tests\Feature\Saas;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CentralApiAuthTest extends SaasTestCase
{
    private function tenantUser(string $slug, string $email, string $password = 'password'): void
    {
        $tenant = \App\Models\Saas\Tenant::where('slug', $slug)->firstOrFail();
        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            // Owner hasil provisioning sudah memakai email ini → samakan saja passwordnya.
            if (DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->where('email', $email)->update(['password' => Hash::make($password)]);
                return;
            }
            DB::connection('tenant')->table('users')->insert([
                'name' => 'Kasir API', 'email' => $email, 'password' => Hash::make($password),
                'role' => 'kasir', 'active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } finally {
            $db->restoreCentral();
        }
    }

    private function central(string $email, string $password = 'password'): \App\Models\Saas\GlobalUser
    {
        return \App\Models\Saas\GlobalUser::create([
            'name' => 'API', 'email' => $email, 'password' => $password, 'email_verified_at' => now(),
        ]);
    }

    public function test_api_login_single_tenant_returns_token(): void
    {
        $this->makeTenant('toko_api1');
        $this->tenantUser('toko_api1', 'api@toko.test');
        $user = $this->central('api@toko.test');
        \App\Models\Saas\TenantMembership::create([
            'tenant_id' => \App\Models\Saas\Tenant::where('slug', 'toko_api1')->first()->getKey(),
            'global_user_id' => $user->getKey(), 'role' => 'kasir', 'active' => true, 'accepted_at' => now(),
        ]);

        $res = $this->postJson('/api/v1/login', ['email' => 'api@toko.test', 'password' => 'password']);
        $res->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role', 'outlets']]);
    }

    public function test_api_login_with_tenant_header_selects_tenant(): void
    {
        $prov = app(\App\Services\Saas\TenantProvisioner::class);
        $prov->createTenant('Toko A', 'toko_apih', 'apih@toko.test', 'starter');
        $prov->createTenant('Toko B', 'toko_apib', 'apih@toko.test', 'starter');
        $this->tenantUser('toko_apih', 'apih@toko.test');
        $this->tenantUser('toko_apib', 'apih@toko.test');
        $user = $this->central('apih@toko.test');
        foreach (['toko_apih', 'toko_apib'] as $slug) {
            \App\Models\Saas\TenantMembership::create([
                'tenant_id' => \App\Models\Saas\Tenant::where('slug', $slug)->first()->getKey(),
                'global_user_id' => $user->getKey(), 'role' => 'kasir', 'active' => true, 'accepted_at' => now(),
            ]);
        }

        // Tanpa header: daftar toko (409, kontrak eksplisit untuk Flutter).
        $this->postJson('/api/v1/login', ['email' => 'apih@toko.test', 'password' => 'password'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'MULTIPLE_TENANTS')
            ->assertJsonCount(2, 'tenants');

        // Dengan header toko B: token milik toko B.
        $res = $this->withHeader('X-Tenant-Slug', 'toko_apib')
            ->postJson('/api/v1/login', ['email' => 'apih@toko.test', 'password' => 'password']);
        $res->assertOk()->assertJsonPath('user.email', 'apih@toko.test');
        $token = $res->json('token');
        // Token berlaku di konteks toko B.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Tenant-Slug', 'toko_apib')
            ->getJson('/api/v1/user')
            ->assertOk()->assertJsonPath('email', 'apih@toko.test');
    }

    public function test_api_login_wrong_tenant_header_is_forbidden(): void
    {
        $prov = app(\App\Services\Saas\TenantProvisioner::class);
        $prov->createTenant('Toko A', 'toko_af', 'af@toko.test', 'starter');
        $prov->createTenant('Toko B', 'toko_bf', 'lain@toko.test', 'starter');
        $this->tenantUser('toko_af', 'af@toko.test');
        $this->tenantUser('toko_bf', 'lain@toko.test');
        $user = $this->central('af@toko.test');
        \App\Models\Saas\TenantMembership::create([
            'tenant_id' => \App\Models\Saas\Tenant::where('slug', 'toko_af')->first()->getKey(),
            'global_user_id' => $user->getKey(), 'role' => 'kasir', 'active' => true, 'accepted_at' => now(),
        ]);

        // Header toko B padahal hanya anggota A → 403, bukan bocor.
        $this->withHeader('X-Tenant-Slug', 'toko_bf')
            ->postJson('/api/v1/login', ['email' => 'af@toko.test', 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('code', 'TENANT_FORBIDDEN');
    }

    public function test_api_login_single_db_legacy_still_works(): void
    {
        // Tanpa tenant SAMA SEKALI + tanpa identitas pusat: fallback legacy.
        // (Suite ini selalu punya tenant? Tidak — tiap test RefreshDatabase;
        // di sini kita sengaja TIDAK membuat tenant.)
        $this->assertSame(0, \App\Models\Saas\Tenant::count());
        \App\Models\User::create([
            'name' => 'Legacy', 'email' => 'legacy@toko.test', 'password' => 'password',
            'role' => 'kasir', 'active' => true,
        ]);
        $this->postJson('/api/v1/login', ['email' => 'legacy@toko.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user']);
    }
}
