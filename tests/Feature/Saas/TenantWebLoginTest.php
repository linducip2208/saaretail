<?php

namespace Tests\Feature\Saas;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Login satu domain: cukup email + password, sistem yang mencari tokonya
 * (direktori pusat → pindai → database tunggal legacy).
 */
class TenantWebLoginTest extends SaasTestCase
{
    private function createTenantUser(string $slug, string $email, string $password = 'password'): void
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

    public function test_login_resolves_tenant_by_email_without_slug(): void
    {
        $this->makeTenant('toko_autologin');
        $this->createTenantUser('toko_autologin', 'kasir@toko.test');
        $this->artisan('saas:collect-usage', ['--tenant' => 'toko_autologin'])->assertSuccessful();

        $response = $this->post('/login', [
            'email' => 'kasir@toko.test', 'password' => 'password',
        ]);
        $response->assertRedirect('/app');
        $this->assertAuthenticated();
        $response->assertCookie('tenant_slug', 'toko_autologin');
    }

    public function test_same_email_in_two_tenants_lands_in_correct_one(): void
    {
        $prov = app(\App\Services\Saas\TenantProvisioner::class);
        $prov->createTenant('Toko A', 'toko_mta', 'sama@toko.test', 'starter');
        $prov->createTenant('Toko B', 'toko_mtb', 'sama@toko.test', 'starter');
        // Owner di-seed dengan password acak — samakan per tenant untuk uji.
        $this->setTenantPassword('toko_mta', 'sama@toko.test', 'password-a');
        $this->setTenantPassword('toko_mtb', 'sama@toko.test', 'password-b');
        $this->artisan('saas:collect-usage')->assertSuccessful();

        $this->post('/login', ['email' => 'sama@toko.test', 'password' => 'password-b'])
            ->assertRedirect('/app')
            ->assertCookie('tenant_slug', 'toko_mtb');
        $this->assertAuthenticated();
    }

    private function setTenantPassword(string $slug, string $email, string $password): void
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

    public function test_login_scans_when_directory_is_stale(): void
    {
        $this->makeTenant('toko_scan');
        $this->createTenantUser('toko_scan', 'baru@toko.test');
        // Direktori kosong (user dibuat setelah collect-usage terakhir).
        $this->assertDatabaseMissing('tenant_user_index', ['email' => 'baru@toko.test']);

        $this->post('/login', ['email' => 'baru@toko.test', 'password' => 'password'])
            ->assertRedirect('/app')
            ->assertCookie('tenant_slug', 'toko_scan');
        $this->assertAuthenticated();
    }

    public function test_unknown_email_gives_no_tenant_info(): void
    {
        $this->makeTenant('toko_rahasia');
        $response = $this->post('/login', [
            'email' => 'asing@x.test', 'password' => 'password',
        ]);
        $response->assertSessionHasErrors('email');
        $response->assertDontSee('toko_rahasia');
        $this->assertGuest();
    }

    public function test_explicit_slug_still_works_for_backward_compat(): void
    {
        $this->makeTenant('toko_eksplisit');
        $this->createTenantUser('toko_eksplisit', 'kasir@toko.test');
        $this->post('/login', [
            'email' => 'kasir@toko.test', 'password' => 'password',
            'tenant_slug' => 'toko_eksplisit',
        ])->assertRedirect('/app');
        $this->assertAuthenticated();
    }
}
