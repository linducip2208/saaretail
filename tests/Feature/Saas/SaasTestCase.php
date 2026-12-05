<?php

namespace Tests\Feature\Saas;

use App\Models\Saas\Plan;
use App\Models\Saas\SaasRole;
use App\Models\Saas\TenantDatabaseServer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class SaasTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Direktori sqlite tenant per-proses: run paralel (dev lain, CI,
        // watcher) tidak saling menghapus file tenant (dulu database/tenants
        // dipakai bersama + tearDown glob-hapus → "file does not exist"
        // intermiten). Produksi (MySQL) tidak terpengaruh (isSqliteMode).
        if (! config('saas.tenant_sqlite_dir')) {
            $dir = sys_get_temp_dir().'/saas_tenants_test_'.getmypid();
            config(['saas.tenant_sqlite_dir' => $dir]);
        }
        // Topologi SaaS meniru produksi: koneksi central :memory: terpisah
        // dimigrasi skema SaaS (default :memory: menampung skema tenant).
        \Illuminate\Support\Facades\Artisan::call('migrate', [
            '--database' => 'central',
            '--path' => 'database/saas-migrations',
            '--force' => true,
        ]);
        // Skema tenant + data acuan.
        SaasRole::firstOrCreate(['slug' => 'superadmin'], ['name' => 'Superadmin']);
        SaasRole::firstOrCreate(['slug' => 'customer'], ['name' => 'Pelanggan']);
        TenantDatabaseServer::firstOrCreate(['name' => 'test-server'], [
            'host' => '127.0.0.1', 'port' => 3306, 'is_default' => true, 'active' => true,
        ]);
        Plan::firstOrCreate(['slug' => 'starter'], [
            'name' => 'Starter', 'price_monthly' => 99000, 'price_yearly' => 990000,
            'trial_days' => 14, 'max_outlets' => 1, 'max_users' => 2,
            'max_storage_mb' => 512, 'active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        app(\App\Services\Saas\TenantDatabaseManager::class)->restoreCentral();
        $dir = (string) config('saas.tenant_sqlite_dir');
        if ($dir !== '') {
            foreach (glob($dir.'/*.sqlite*') ?: [] as $f) {
                @unlink($f);
            }
        } else {
            foreach (glob(database_path('tenants/*.sqlite')) ?: [] as $f) {
                @unlink($f);
            }
        }
        parent::tearDown();
    }

    protected function makeTenant(string $slug = 'toko_uji'): \App\Models\Saas\Tenant
    {
        return app(\App\Services\Saas\TenantProvisioner::class)->createTenant(
            'Toko '.$slug, $slug, $slug.'@test.local', 'starter'
        );
    }

    protected function makeSuperadmin(): \App\Models\Saas\SaasUser
    {
        $role = SaasRole::where('slug', 'superadmin')->first();
        return \App\Models\Saas\SaasUser::create([
            'name' => 'Super', 'email' => 'super@test.local',
            'password' => bcrypt('password123'), 'saas_role_id' => $role->getKey(), 'active' => true,
        ]);
    }
}
