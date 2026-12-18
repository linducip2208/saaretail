<?php

namespace App\Services\Saas;

use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Services\Saas\TenantDatabaseManager;

/**
 * Adapter per produk POS: mendefinisikan sumber migrasi & bootstrap product tenant.
 * Integrasi produk eksternal hanya dianggap tersedia bila path migrasi produk
 * benar-benar ada (di-mount/disediakan); tidak ada mock schema palsu.
 */
class ProductAdapterRegistry
{
    public function __construct(private TenantDatabaseManager $tenantDb) {}

    /** @return array{migrations_path:?string, required_tables:array<int,string>, bootstrap:callable|string} */
    public function configFor(Product $product): array
    {
        $all = (array) config('saas.product_adapters', []);
        $cfg = $all[$product->slug] ?? [];
        $defaultPath = $cfg['migrations_path'] ?? null;
        if ($defaultPath === null && $product->slug === 'pos-retail') {
            $defaultPath = base_path('database/migrations');
        }
        if ($defaultPath && ! str_starts_with($defaultPath, '/') && ! preg_match('#^[A-Za-z]:[\\\\/]#', $defaultPath)) {
            $defaultPath = base_path($defaultPath);
        }

        return [
            'migrations_path' => ($defaultPath && is_dir($defaultPath)) ? $defaultPath : null,
            'required_tables' => $cfg['required_tables'] ?? ['users', 'outlets'],
            'outlet_table' => $cfg['outlet_table'] ?? 'outlets',
        ];
    }

    public function available(Product $product): bool
    {
        return $this->configFor($product)['migrations_path'] !== null;
    }

    public function migrationsPath(Product $product): string
    {
        $path = $this->configFor($product)['migrations_path'];
        if (! $path) {
            throw new \RuntimeException(
                'Adapter produk '.$product->slug.' belum terpasang: path migrasi produk tidak tersedia di host SAAS CORE. '.
                'Sediakan migrasi produk (config saas.product_adapters.'.$product->slug.'.migrations_path) atau implementasikan adapter di repo produk.'
            );
        }

        return $path;
    }
}
