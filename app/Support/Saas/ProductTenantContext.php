<?php

namespace App\Support\Saas;

use App\Models\Saas\ProductTenant;

/**
 * Konteks Product Tenant aktif (Company + Product) untuk request/job.
 */
final class ProductTenantContext
{
    private static ?ProductTenant $productTenant = null;

    public static function set(?ProductTenant $pt): void
    {
        self::$productTenant = $pt;
    }

    public static function get(): ?ProductTenant
    {
        return self::$productTenant;
    }

    public static function clear(): void
    {
        self::$productTenant = null;
    }

    public static function id(): ?string
    {
        return self::$productTenant?->getKey();
    }
}
