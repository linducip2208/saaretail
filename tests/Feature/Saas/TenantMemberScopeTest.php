<?php

namespace Tests\Feature\Saas;

use App\Models\Outlet;
use App\Models\Saas\GlobalUser;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantInvitation;
use App\Models\Saas\TenantMembership;
use App\Models\User;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Scope anggota tenant per cabang/outlet dan aplikasi/produk.
 *
 * Skenario: Karyawan A di Toko A hanya cabang A dan aplikasi POS RestO;
 * tidak boleh membuka POS Retail, sedangkan undangan menyimpan scope.
 */
class TenantMemberScopeTest extends SaasTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SaasSeeder', '--force' => true]);
    }

    private function provisionRestoTenant(string $slug, string $email): Tenant
    {
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        $this->post('/daftar', [
            'company_name' => 'PT Scope '.$slug,
            'slug' => $slug,
            'owner_name' => 'Owner Scope',
            'owner_email' => $email,
            'password' => 'rahasia12345',
            'plan_slug' => 'pro',
            'product_slug' => 'pos-resto',
            'billing_cycle' => 'monthly',
        ])->assertOk();

        GlobalUser::where('email', $email)->firstOrFail()->update([
            'email_verified_at' => now(),
            'password' => 'password',
            'active' => true,
        ]);

        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant);
        try {
            DB::connection('tenant')->table('users')->where('email', $email)->update([
                'password' => bcrypt('password'),
                'role' => 'owner',
                'active' => true,
            ]);
        } finally {
            $db->restoreCentral();
        }

        return $tenant;
    }

    private function loginOwner(string $email): void
    {
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->post('/login', ['email' => $email, 'password' => 'password'])
            ->assertRedirect(route('tenant.continue'));
        $this->get('/lanjut')->assertRedirect('/app');
    }

    public function test_invitation_supports_outlet_and_app_scope_and_applies_it_on_accept(): void
    {
        $tenant = $this->provisionRestoTenant('scope_resto', 'owner_scope@test.local');

        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $cabangA = Outlet::create(['name' => 'Cabang A', 'code' => 'CAB-A', 'active' => true]);
            $cabangB = Outlet::create(['name' => 'Cabang B', 'code' => 'CAB-B', 'active' => true]);
        } finally {
            $db->restoreCentral();
        }

        $this->loginOwner('owner_scope@test.local');

        // Halaman undangan menampilkan pilihan cabang & aplikasi.
        $this->get(route('team.invitations'))->assertOk()
            ->assertSee('Cabang / Outlet yang boleh diakses')
            ->assertSee('Aplikasi / Produk yang boleh diakses')
            ->assertSee('CAB-A');

        $this->post(route('team.invitations.store'), [
            'email' => 'employee_a@test.local',
            'role' => 'kasir',
            'outlet_ids' => [$cabangA->id],
            'product_scopes' => ['pos-resto'],
        ])->assertRedirect()->assertSessionHas('success');

        $invite = TenantInvitation::where('tenant_id', $tenant->getKey())
            ->where('email', 'employee_a@test.local')->firstOrFail();
        $this->assertSame([(int) $cabangA->id], array_map('intval', (array) $invite->outlet_ids));
        $this->assertSame(['pos-resto'], $invite->product_scopes);

        // Terima undangan sebagai pengguna baru.
        $plain = Str::random(32);
        $invite->update(['token_hash' => hash('sha256', $plain)]);

        $this->post('/logout');
        $this->flushHeaders();

        $this->get(route('invitations.accept', ['token' => $plain]))->assertOk();
        $this->post(route('invitations.accept.store', ['token' => $plain]), [
            'name' => 'Karyawan A',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/lanjut');

        $employeeGlobal = GlobalUser::where('email', 'employee_a@test.local')->firstOrFail();
        $this->assertNotNull(TenantMembership::where('tenant_id', $tenant->getKey())
            ->where('global_user_id', $employeeGlobal->getKey())
            ->where('role', 'kasir')->first());

        $db->useTenant($tenant->fresh());
        try {
            $employee = User::where('email', 'employee_a@test.local')->firstOrFail();
            $this->assertSame(['pos-resto'], $employee->accessibleProductSlugs());
            $this->assertTrue($employee->canAccessProduct('pos-resto'));
            $this->assertFalse($employee->canAccessProduct('pos-retail'));
            $this->assertTrue($employee->outlets()->where('outlets.id', $cabangA->id)->exists());
            $this->assertFalse($employee->outlets()->where('outlets.id', $cabangB->id)->exists());
        } finally {
            $db->restoreCentral();
        }

        // Sesi employee sudah aktif setelah menerima undangan (/lanjut -> /app,
        // tapi POS Retail diblokir karena scope hanya pos-resto).
        $this->get('/lanjut')->assertRedirect('/app');
        $this->get('/app/workspace/vertical/pos-resto')->assertOk();
        $this->get('/app')->assertForbidden();
        $this->get('/pos')->assertForbidden();

        // API: endpoint vertikal pos-resto boleh, endpoint POS Retail ditolak.
        $db->useTenant($tenant->fresh());
        try {
            $employee = User::where('email', 'employee_a@test.local')->firstOrFail();
            $token = $employee->createToken('scope-test')->plainTextToken;
        } finally {
            $db->restoreCentral();
        }
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Tenant-Slug' => $tenant->slug,
            'Accept' => 'application/json',
        ])->getJson('/api/v1/vertical/pos-resto/summary')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Tenant-Slug' => $tenant->slug,
            'Accept' => 'application/json',
        ])->getJson('/api/v1/products')->assertStatus(403)->assertJsonPath('code', 'PRODUCT_FORBIDDEN');
    }

    public function test_team_user_creation_blocks_unentitled_app_and_owner_ignores_scope(): void
    {
        $tenant = $this->provisionRestoTenant('scope_team', 'owner_team@test.local');
        $this->loginOwner('owner_team@test.local');

        // Slug aplikasi yang tidak entitled untuk tenant ini ditolak validasi.
        $this->post(route('team.users.store'), [
            'name' => 'Staff Invalid',
            'email' => 'invalid_scope@test.local',
            'password' => 'password123',
            'role' => 'kasir',
            'product_scopes' => ['pos-apotek'],
        ])->assertSessionHasErrors('product_scopes.0');

        $this->post(route('team.users.store'), [
            'name' => 'Staff Resto',
            'email' => 'staff_resto@test.local',
            'password' => 'password123',
            'role' => 'kasir',
            'product_scopes' => ['pos-resto'],
        ])->assertRedirect()->assertSessionHas('success');

        $this->post(route('team.users.store'), [
            'name' => 'Owner Kedua',
            'email' => 'owner2_scope@test.local',
            'password' => 'password123',
            'role' => 'owner',
            'product_scopes' => ['pos-resto'],
        ])->assertRedirect()->assertSessionHas('success');

        $db = app(TenantDatabaseManager::class);
        $db->useTenant($tenant->fresh());
        try {
            $staff = User::where('email', 'staff_resto@test.local')->firstOrFail();
            $this->assertSame(['pos-resto'], $staff->accessibleProductSlugs());
            $this->assertFalse($staff->canAccessProduct('pos-retail'));
            $owner2 = User::where('email', 'owner2_scope@test.local')->firstOrFail();
            $this->assertNull($owner2->product_scopes);
            $this->assertTrue($owner2->canAccessProduct('pos-retail'));
        } finally {
            $db->restoreCentral();
        }
    }
}
