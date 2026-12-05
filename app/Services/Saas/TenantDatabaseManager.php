<?php

namespace App\Services\Saas;

use App\Models\Saas\Tenant;
use App\Support\Saas\TenantContext;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Mengelola koneksi database per tenant saat runtime.
 *
 * - Driver-aware: bila koneksi default sqlite (testing), tenant memakai
 *   file sqlite `database/tenants/{database}.sqlite` tanpa CREATE USER.
 * - Produksi (mysql): kredensial didekripsi dari central dan dipasang ke
 *   koneksi `tenant`, lalu koneksi default dialihkan ke tenant.
 * - `restoreCentral()` + `purge()` di terminate mencegah bocor antar request.
 */
class TenantDatabaseManager
{
    public function useTenant(Tenant $tenant): void
    {
        TenantContext::set($tenant);

        if ($this->isSqliteMode()) {
            $path = \App\Support\Saas\TenantPaths::file($tenant->database_name);
            Config::set('database.connections.tenant', [
                'driver' => 'sqlite',
                'database' => $path,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
        } else {
            // Host/port mengikuti server milik tenant (wajib untuk multi-server),
            // fallback ke config global bila server tidak terdaftar.
            $server = $tenant->databaseServer;
            Config::set('database.connections.tenant', [
                'driver' => 'mysql',
                'host' => $server?->host ?: config('saas.tenant_db_host'),
                'port' => $server?->port ?: config('saas.tenant_db_port'),
                'database' => $tenant->database_name,
                'username' => Crypt::decryptString($tenant->database_username_enc),
                'password' => Crypt::decryptString($tenant->database_password_enc),
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'prefix_indexes' => true,
                'strict' => true,
                'engine' => null,
            ]);
        }

        DB::purge('tenant');
        Config::set('database.default', 'tenant');
        DB::purge();
    }

    public function restoreCentral(): void
    {
        TenantContext::clear();
        Config::set('database.default', env('DB_CONNECTION', 'mysql'));
        DB::purge('tenant');
        // Jangan purge koneksi default bila sqlite :memory: (testing) —
        // purge = disconnect = seluruh database hilang.
        $conn = Config::get('database.default');
        $driver = Config::get("database.connections.{$conn}.driver");
        $database = Config::get("database.connections.{$conn}.database");
        if (! ($driver === 'sqlite' && ($database === ':memory:' || app()->runningUnitTests()))) {
            DB::purge();
        }
    }

    public function isSqliteMode(): bool
    {
        return Config::get('database.default') === 'sqlite'
            || Config::get('database.connections.mysql.database') === ':memory:'
            || app()->runningUnitTests();
    }

    public function testTenantConnection(Tenant $tenant): bool
    {
        try {
            $this->useTenant($tenant);
            DB::connection()->getPdo();
            $tables = DB::connection()->select('SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE()');
            return true;
        } catch (\Throwable) {
            return false;
        } finally {
            $this->restoreCentral();
        }
    }
}
