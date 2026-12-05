<?php

namespace Tests\Feature\Saas;

class TenantOwnerPasswordTest extends SaasTestCase
{
    public function test_reset_owner_password_sets_known_password(): void
    {
        $tenant = $this->makeTenant('toko_pwd');
        $this->artisan('saas:reset-tenant-owner-password', [
            'tenant' => 'toko_pwd', '--password' => 'Rahasia123!',
        ])->assertSuccessful();
        $hash = \Illuminate\Support\Facades\DB::connection('tenant')
            ->table('users')->where('email', $tenant->owner_email)->value('password');
        // Catatan: useTenant/restoreCentral di command; koneksi 'tenant'
        // di sini menunjuk file sqlite tenant yang sama.
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Rahasia123!', $hash));
        $this->assertDatabaseHas('saas_audit_logs', [
            'tenant_id' => $tenant->getKey(), 'action' => 'tenant.owner_password_reset',
        ], 'central');
    }

    public function test_reset_rejects_short_password_and_unknown_user(): void
    {
        $tenant = $this->makeTenant('toko_pwd2');
        $this->artisan('saas:reset-tenant-owner-password', [
            'tenant' => 'toko_pwd2', '--password' => 'pendek',
        ])->assertFailed();
        $this->artisan('saas:reset-tenant-owner-password', [
            'tenant' => 'toko_pwd2', '--email' => 'takada@x.id', '--password' => 'Rahasia123!',
        ])->assertFailed();
    }
}
