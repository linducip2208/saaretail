<?php

namespace App\Support\Saas;

use App\Models\Saas\Tenant;

/**
 * Menyimpan tenant aktif untuk request / job / command saat ini.
 * Satu proses = satu tenant (mencegah bocor antar request di PHP-FPM
 * dan antar pesan di worker yang di-restore per pesan).
 */
final class TenantContext
{
    private static ?Tenant $tenant = null;

    public static function set(?Tenant $tenant): void
    {
        self::$tenant = $tenant;
    }

    public static function get(): ?Tenant
    {
        return self::$tenant;
    }

    public static function clear(): void
    {
        self::$tenant = null;
    }

    public static function id(): ?string
    {
        return self::$tenant?->getKey();
    }
}
