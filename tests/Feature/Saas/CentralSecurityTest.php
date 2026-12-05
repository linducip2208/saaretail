<?php

namespace Tests\Feature\Saas;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

/**
 * Verifikasi email, MFA, undangan, reset password identitas pusat.
 */
class CentralSecurityTest extends SaasTestCase
{
    private function makeTenantUser(string $slug, string $email, string $role = 'kasir'): void
    {
        $tenant = \App\Models\Saas\Tenant::where('slug', $slug)->firstOrFail();
        $db = app(\App\Services\Saas\TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            if (DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                DB::connection('tenant')->table('users')->where('email', $email)
                    ->update(['password' => Hash::make('password'), 'role' => $role, 'active' => true]);
                return;
            }
            DB::connection('tenant')->table('users')->insert([
                'name' => 'U', 'email' => $email, 'password' => Hash::make('password'),
                'role' => $role, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } finally {
            $db->restoreCentral();
        }
    }

    private function central(string $email, string $password = 'password'): \App\Models\Saas\GlobalUser
    {
        return \App\Models\Saas\GlobalUser::create([
            'name' => 'U', 'email' => $email, 'password' => $password, 'email_verified_at' => now(),
        ]);
    }

    private function membership(string $slug, \App\Models\Saas\GlobalUser $user, string $role = 'kasir'): void
    {
        \App\Models\Saas\TenantMembership::create([
            'tenant_id' => \App\Models\Saas\Tenant::where('slug', $slug)->firstOrFail()->getKey(),
            'global_user_id' => $user->getKey(), 'role' => $role, 'active' => true, 'accepted_at' => now(),
        ]);
    }

    private function verified(string $email): \App\Models\Saas\GlobalUser
    {
        return \App\Models\Saas\GlobalUser::create([
            'name' => 'U', 'email' => $email, 'password' => 'password', 'email_verified_at' => now(),
        ]);
    }

    // ── Verifikasi email ──────────────────────────────────────────
    public function test_login_unverified_redirects_to_notice(): void
    {
        $this->makeTenant('toko_vmail');
        $this->makeTenantUser('toko_vmail', 'vmail@toko.test');
        \App\Models\Saas\GlobalUser::create(['name' => 'U', 'email' => 'vmail@toko.test', 'password' => 'password']);
        \App\Models\Saas\TenantMembership::create([
            'tenant_id' => \App\Models\Saas\Tenant::where('slug', 'toko_vmail')->first()->getKey(),
            'global_user_id' => \App\Models\Saas\GlobalUser::where('email', 'vmail@toko.test')->first()->getKey(),
            'role' => 'kasir', 'active' => true, 'accepted_at' => now(),
        ]);

        $this->post('/login', ['email' => 'vmail@toko.test', 'password' => 'password'])
            ->assertRedirect(route('central.verification.notice'));
    }

    public function test_verify_link_marks_email_verified(): void
    {
        $user = \App\Models\Saas\GlobalUser::create(['name' => 'U', 'email' => 'baru@toko.test', 'password' => 'password']);
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'central.verification.verify', now()->addHours(24),
            ['id' => $user->getKey(), 'hash' => sha1($user->email)]
        );
        $this->get($url)->assertRedirect('/lanjut');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    // ── MFA ───────────────────────────────────────────────────────
    public function test_mfa_enable_challenge_and_login_flow(): void
    {
        $this->makeTenant('toko_mfa');
        $this->makeTenantUser('toko_mfa', 'mfa@toko.test');
        $user = $this->verified('mfa@toko.test');
        \App\Models\Saas\TenantMembership::create([
            'tenant_id' => \App\Models\Saas\Tenant::where('slug', 'toko_mfa')->first()->getKey(),
            'global_user_id' => $user->getKey(), 'role' => 'owner', 'active' => true, 'accepted_at' => now(),
        ]);

        // Aktifkan MFA.
        $this->actingAs($user, 'central')->get(route('central.mfa.manage'))->assertOk();
        $secret = session('central.mfa_enroll');
        $this->assertNotEmpty($secret);
        $this->actingAs($user, 'central')->post(route('central.mfa.enable'), [
            'code' => \App\Support\Totp::codeAt($secret, time()),
        ])->assertOk();
        $this->assertTrue($user->fresh()->mfa_enabled);

        // Login ulang → tantangan MFA.
        Auth()->guard('central')->logout();
        $this->post('/login', ['email' => 'mfa@toko.test', 'password' => 'password'])
            ->assertRedirect(route('central.mfa.challenge'));
        // Kode salah ditolak.
        $this->post(route('central.mfa.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        // Kode benar → masuk.
        $this->post(route('central.mfa.verify'), [
            'code' => \App\Support\Totp::codeAt($user->fresh()->mfa_secret, time()),
        ])->assertRedirect('/lanjut');
        $this->get('/lanjut')->assertRedirect('/app');
    }

    // ── Reset password ────────────────────────────────────────────
    public function test_password_reset_request_and_reset(): void
    {
        $user = $this->verified('reset@toko.test');
        $this->post(route('central.password.email'), ['email' => 'reset@toko.test'])
            ->assertSessionHas('status');
        $this->assertDatabaseHas('global_password_resets', ['email' => 'reset@toko.test'], 'central');

        $token = Password::broker('global_users')->createToken($user);
        $this->post(route('central.password.update'), [
            'token' => $token, 'email' => 'reset@toko.test',
            'password' => 'baru-geulis-123', 'password_confirmation' => 'baru-geulis-123',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('baru-geulis-123', $user->fresh()->password));

        // Email tak dikenal: respons identik (tanpa bocoran).
        $this->post(route('central.password.email'), ['email' => 'takada@x.test'])
            ->assertSessionHas('status');
    }

    // ── Registrasi → identitas + membership ─────────────────────────
    public function test_daftar_creates_global_identity_and_owner_membership(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
        $this->post('/daftar', [
            'company_name' => 'Toko Baru', 'slug' => 'toko_baru',
            'owner_name' => 'Pemilik', 'owner_email' => 'pemilik@baru.test',
            'password' => 'rahasia123', 'plan_slug' => 'starter',
        ])->assertOk();
        $global = \App\Models\Saas\GlobalUser::where('email', 'pemilik@baru.test')->firstOrFail();
        $this->assertFalse($global->hasVerifiedEmail());
        $tenant = \App\Models\Saas\Tenant::where('slug', 'toko_baru')->firstOrFail();
        $this->assertNotNull(
            \App\Models\Saas\TenantMembership::where('tenant_id', $tenant->getKey())
                ->where('global_user_id', $global->getKey())->where('role', 'owner')->first()
        );
    }

    public function test_daftar_reuses_existing_global_identity_with_matching_password(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\Seeders\SaasSeeder', '--force' => true]);
        $this->central('lama@baru.test', 'rahasia123');
        $this->post('/daftar', [
            'company_name' => 'Toko Kedua', 'slug' => 'toko_kedua',
            'owner_name' => 'Pemilik', 'owner_email' => 'lama@baru.test',
            'password' => 'rahasia123', 'plan_slug' => 'starter',
        ])->assertOk();
        $this->assertEquals(1, \App\Models\Saas\GlobalUser::where('email', 'lama@baru.test')->count());
    }

    public function test_daftar_rejects_existing_email_with_wrong_password(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\Seeders\SaasSeeder', '--force' => true]);
        $this->central('ada@baru.test', 'benar1234');
        $this->post('/daftar', [
            'company_name' => 'Toko X', 'slug' => 'toko_xbaru',
            'owner_name' => 'Pemilik', 'owner_email' => 'ada@baru.test',
            'password' => 'salah-password', 'plan_slug' => 'starter',
        ])->assertSessionHasErrors('owner_email');
    }

    // ── Otoritas sesi ───────────────────────────────────────────────
    public function test_tampered_session_tenant_kicks_to_picker(): void
    {
        $prov = app(\App\Services\Saas\TenantProvisioner::class);
        $prov->createTenant('Toko A', 'toko_sa', 'sa@toko.test', 'starter');
        $prov->createTenant('Toko B', 'toko_sb', 'sb@toko.test', 'starter');
        foreach (['toko_sa' => 'sa@toko.test', 'toko_sb' => 'sb@toko.test'] as $slug => $email) {
            $this->makeTenantUser($slug, $email);
        }
        $user = $this->central('sa@toko.test');
        $this->membership('toko_sa', $user);
        // Login normal ke toko A.
        $this->post('/login', ['email' => 'sa@toko.test', 'password' => 'password'])
            ->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
        // Paksa sesi ke toko B (tanpa membership) → ditolak ke pilih-toko.
        session(['tenant_id' => \App\Models\Saas\Tenant::where('slug', 'toko_sb')->first()->getKey()]);
        $this->get('/app/team/users')->assertRedirect('/pilih-toko');
        $this->assertNull(session('tenant_id'));
    }

    public function test_logout_clears_both_guards(): void
    {
        $this->makeTenant('toko_lout');
        $this->makeTenantUser('toko_lout', 'lout@toko.test');
        $user = $this->central('lout@toko.test');
        $this->membership('toko_lout', $user);
        $this->post('/login', ['email' => 'lout@toko.test', 'password' => 'password'])->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertGuest('central');
    }

    // ── Undangan ──────────────────────────────────────────────────
    public function test_invitation_accept_creates_all_identities(): void
    {
        $this->makeTenant('toko_inv');
        $this->makeTenantUser('toko_inv', 'admin@toko.test', 'owner');
        $admin = \App\Models\Saas\GlobalUser::create([
            'name' => 'Admin', 'email' => 'admin@toko.test', 'password' => 'password', 'email_verified_at' => now(),
        ]);
        $tenant = \App\Models\Saas\Tenant::where('slug', 'toko_inv')->firstOrFail();
        \App\Models\Saas\TenantMembership::create([
            'tenant_id' => $tenant->getKey(), 'global_user_id' => $admin->getKey(),
            'role' => 'owner', 'active' => true, 'accepted_at' => now(),
        ]);

        // Masuk penuh via login pusat (sesi tenant, tanpa cookie manual).
        $this->post('/login', ['email' => 'admin@toko.test', 'password' => 'password'])
            ->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');

        // Buat undangan sebagai owner (sesi login pusat masih aktif).
        $response = $this->post(route('team.invitations.store'), [
            'email' => 'baru@toko.test', 'role' => 'kasir',
        ]);
        $response->assertSessionHas('success');
        $invite = \App\Models\Saas\TenantInvitation::where('email', 'baru@toko.test')->firstOrFail();
        // Token salah → 404.
        $this->get(route('invitations.accept', ['token' => 'salah']))->assertNotFound();

        // Terima sebagai pengguna baru.
        $plain = \Illuminate\Support\Str::random(32);
        $invite->update(['token_hash' => hash('sha256', $plain)]);
        $this->get(route('invitations.accept', ['token' => $plain]))->assertOk()->assertSee('Terima', false);
        $this->post(route('invitations.accept.store', ['token' => $plain]), [
            'name' => 'Baru', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect('/lanjut');
        $this->assertNotNull(\App\Models\Saas\GlobalUser::where('email', 'baru@toko.test')->first());
        $this->assertNotNull(\App\Models\Saas\TenantMembership::where('tenant_id', $tenant->getKey())->whereHas('user', fn ($q) => $q->where('email', 'baru@toko.test'))->first());
        $this->get('/lanjut')->assertRedirect('/app');
    }
}
