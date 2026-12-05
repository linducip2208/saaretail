<?php

namespace Tests\Feature\Saas;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Login global satu domain: email + password → identitas pusat →
 * otomatis masuk (1 toko) atau pilih toko (>1).
 */
class TenantWebLoginTest extends SaasTestCase
{
    private function makeTenantUser(string $slug, string $email, string $password = 'password'): void
    {
        $tenant = \App\Models\Saas\Tenant::where('slug', $slug)->firstOrFail();
        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            DB::connection('tenant')->table('users')->insert([
                'name' => 'Kasir Uji', 'email' => $email,
                'password' => Hash::make($password), 'role' => 'kasir',
                'active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } finally {
            $db->restoreCentral();
        }
    }

    private function setTenantPassword(string $slug, string $email, string $password = 'password'): void
    {
        $tenant = \App\Models\Saas\Tenant::where('slug', $slug)->firstOrFail();
        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            DB::connection('tenant')->table('users')->where('email', $email)->update([
                'password' => Hash::make($password),
            ]);
        } finally {
            $db->restoreCentral();
        }
    }

    private function central(string $email, string $password = 'password'): \App\Models\Saas\GlobalUser
    {
        return \App\Models\Saas\GlobalUser::create([
            'name' => 'Uji', 'email' => $email, 'password' => $password,
            'email_verified_at' => now(),
        ]);
    }

    private function membership(string $slug, \App\Models\Saas\GlobalUser $user, string $role = 'kasir'): void
    {
        $tenant = \App\Models\Saas\Tenant::where('slug', $slug)->firstOrFail();
        \App\Models\Saas\TenantMembership::create([
            'tenant_id' => $tenant->getKey(), 'global_user_id' => $user->getKey(),
            'role' => $role, 'active' => true, 'accepted_at' => now(),
        ]);
    }

    public function test_login_single_membership_auto_enters_tenant(): void
    {
        $this->makeTenant('toko_auto');
        $this->makeTenantUser('toko_auto', 'kasir@toko.test');
        $user = $this->central('kasir@toko.test');
        $this->membership('toko_auto', $user);

        $response = $this->post('/login', ['email' => 'kasir@toko.test', 'password' => 'password']);
        $response->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app')->assertCookie('tenant_slug', 'toko_auto');
        $this->assertAuthenticated();
        $this->assertEquals(
            \App\Models\Saas\Tenant::where('slug', 'toko_auto')->first()->getKey(),
            session('tenant_id')
        );
    }

    public function test_login_multi_membership_shows_picker(): void
    {
        $prov = app(\App\Services\Saas\TenantProvisioner::class);
        $prov->createTenant('Toko A', 'toko_ma', 'sama@toko.test', 'starter');
        $prov->createTenant('Toko B', 'toko_mb', 'sama@toko.test', 'starter');
        $this->setTenantPassword('toko_ma', 'sama@toko.test');
        $this->setTenantPassword('toko_mb', 'sama@toko.test');
        $user = $this->central('sama@toko.test');
        $this->membership('toko_ma', $user);
        $this->membership('toko_mb', $user);

        $this->post('/login', ['email' => 'sama@toko.test', 'password' => 'password'])
            ->assertRedirect(route('tenant.continue'));
        $this->assertAuthenticated('central');
        $this->assertGuest();
        // Lanjut → dialihkan ke pemilih toko (multi-membership).
        $this->get('/lanjut')->assertRedirect(route('tenant.pick'));
        $this->get(route('tenant.pick'))
            ->assertOk()
            ->assertSee('Toko A', false)
            ->assertSee('Toko B', false);

        $tenantA = \App\Models\Saas\Tenant::where('slug', 'toko_ma')->firstOrFail();
        $this->post('/pilih-toko', ['tenant_id' => $tenantA->getKey()])
            ->assertRedirect('/app')
            ->assertCookie('tenant_slug', 'toko_ma');
        $this->assertAuthenticated();
    }

    public function test_picker_enters_chosen_tenant_only(): void
    {
        $prov = app(\App\Services\Saas\TenantProvisioner::class);
        $prov->createTenant('Toko A', 'toko_pa', 'pilih@toko.test', 'starter');
        $prov->createTenant('Toko B', 'toko_pb', 'pilih@toko.test', 'starter');
        $this->setTenantPassword('toko_pa', 'pilih@toko.test');
        $this->setTenantPassword('toko_pb', 'pilih@toko.test');
        $user = $this->central('pilih@toko.test');
        $this->membership('toko_pa', $user);
        // B: tanpa membership — tidak boleh dimasuki.

        $this->post('/login', ['email' => 'pilih@toko.test', 'password' => 'password'])
            ->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
        $this->assertAuthenticated();
        // Mencoba masuk toko B tanpa membership → ditolak, sesi toko A utuh.
        $tenantB = \App\Models\Saas\Tenant::where('slug', 'toko_pb')->firstOrFail();
        $this->post('/pilih-toko', ['tenant_id' => $tenantB->getKey()])
            ->assertSessionHasErrors('tenant');
        $this->assertAuthenticated();
    }

    public function test_lazy_migration_from_legacy_tenant_password(): void
    {
        $this->makeTenant('toko_lama');
        $this->makeTenantUser('toko_lama', 'lama@toko.test', 'rahasia-lama');
        $this->assertNull(\App\Models\Saas\GlobalUser::where('email', 'lama@toko.test')->first());

        $this->post('/login', ['email' => 'lama@toko.test', 'password' => 'rahasia-lama'])
            ->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
        $this->assertAuthenticated();
        $global = \App\Models\Saas\GlobalUser::where('email', 'lama@toko.test')->firstOrFail();
        $this->assertTrue($global->hasVerifiedEmail());
        $this->assertNotNull(\App\Models\Saas\TenantMembership::where('global_user_id', $global->getKey())->first());
    }

    public function test_unknown_email_gives_generic_error(): void
    {
        $this->makeTenant('toko_rahasia');
        $this->post('/login', ['email' => 'asing@x.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertGuest('central');
    }

    public function test_lockout_after_repeated_failures(): void
    {
        $this->makeTenant('toko_kunci');
        $this->makeTenantUser('toko_kunci', 'kunci@toko.test', 'benar123');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'kunci@toko.test', 'password' => 'salah']);
        }
        // Upaya ke-6 dengan password BENAR tetap ditolak (terkunci).
        $this->post('/login', ['email' => 'kunci@toko.test', 'password' => 'benar123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_suspended_global_user_cannot_login(): void
    {
        $this->makeTenant('toko_sus2');
        $this->makeTenantUser('toko_sus2', 'sus@toko.test');
        $user = $this->central('sus@toko.test');
        $user->forceFill(['active' => false])->save();
        $this->membership('toko_sus2', $user);

        $this->post('/login', ['email' => 'sus@toko.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_unverified_user_sees_verification_notice(): void
    {
        $this->makeTenant('toko_unver');
        $this->makeTenantUser('toko_unver', 'unver@toko.test');
        $user = \App\Models\Saas\GlobalUser::create([
            'name' => 'Unver', 'email' => 'unver@toko.test', 'password' => 'password',
        ]);
        $this->membership('toko_unver', $user);

        $this->post('/login', ['email' => 'unver@toko.test', 'password' => 'password'])
            ->assertRedirect(route('central.verification.notice'));
    }
}
