<?php

namespace App\Services\Saas;

use App\Models\Saas\ProductTenant;
use App\Support\Saas\ProductTenantContext;
use App\Support\Saas\TenantPaths;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Manajemen koneksi database Product Tenant (Company + Product).
 * Terpisah dari koneksi company tenant legacy; default connection di-switch
 * sementara ke `product_tenant` dan dikembalikan ke default sebelumnya.
 */
class ProductTenantDatabaseManager
{
    private ?string $previousDefault = null;

    public function use(ProductTenant $productTenant): void
    {
        if ($this->previousDefault === null) {
            $this->previousDefault = Config::get('database.default');
        }
        ProductTenantContext::set($productTenant);

        if ($this->isSqliteMode()) {
            Config::set('database.connections.product_tenant', [
                'driver' => 'sqlite',
                'database' => TenantPaths::file($productTenant->database_name),
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
        } else {
            $server = $productTenant->databaseServer;
            Config::set('database.connections.product_tenant', [
                'driver' => 'mysql',
                'host' => $server?->host ?: config('saas.tenant_db_host'),
                'port' => $server?->port ?: config('saas.tenant_db_port'),
                'database' => $productTenant->database_name,
                'username' => Crypt::decryptString($productTenant->database_username_enc),
                'password' => Crypt::decryptString($productTenant->database_password_enc),
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'prefix_indexes' => true,
                'strict' => true,
                'engine' => null,
            ]);
        }

        DB::purge('product_tenant');
        Config::set('database.default', 'product_tenant');
        DB::purge();
    }

    public function restore(): void
    {
        ProductTenantContext::clear();
        Config::set('database.default', $this->previousDefault ?: env('DB_CONNECTION', 'mysql'));
        $this->previousDefault = null;
        DB::purge('product_tenant');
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
}
