<?php

namespace App\Support\Saas;

/**
 * Lokasi file sqlite tenant (mode sqlite: testing/dev).
 * Produksi (MySQL) tidak memakai path ini.
 *
 * `config('saas.tenant_sqlite_dir')` meng-override direktori (dipakai suite
 * pengujian agar tiap proses punya direktori sendiri dan tidak saling
 * menghapus file tenant proses lain). Default: `database/tenants`.
 */
final class TenantPaths
{
    public static function dir(): string
    {
        $dir = (string) (config('saas.tenant_sqlite_dir') ?: database_path('tenants'));
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public static function file(string $databaseName): string
    {
        return self::dir().'/'.$databaseName.'.sqlite';
    }
}
