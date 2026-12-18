<?php

namespace App\Support\Saas;

use App\Services\Saas\TenantProvisioner;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Direktori upload terisolasi per tenant dan per Product Tenant.
 *
 * Urutan cakupan:
 * 1. Product Tenant aktif (Company + Produk POS):
 *    - Produk legacy POS Retail (shared company DB): `t/{company}/...` (kompatibel data lama).
 *    - Produk lain: `pt/{productTenantSlug}/...` (tidak pernah bercampur antar produk).
 * 2. Company tenant: `t/{companySlug}/...`.
 * 3. Instalasi tunggal/central tanpa konteks: folder apa adanya.
 *
 * Helper `ownsPath`/`pathAllowed`/`deleteOwned` mencegah path milik tenant/produk lain
 * dipakai, ditampilkan, atau dihapus dari konteks yang salah.
 */
final class TenantFiles
{
    public static function scopePrefix(): string
    {
        $productTenant = ProductTenantContext::get();
        if ($productTenant && self::validProductTenantSlug((string) $productTenant->slug)) {
            if (($productTenant->metadata['legacy_shared_company_db'] ?? false) === true) {
                $companySlug = TenantContext::get()?->slug ?: $productTenant->tenant?->slug;
                if ($companySlug && TenantProvisioner::validSlug($companySlug)) {
                    return 't/'.$companySlug.'/';
                }
            }

            return 'pt/'.$productTenant->slug.'/';
        }

        $slug = TenantContext::get()?->slug;
        if ($slug && TenantProvisioner::validSlug($slug)) {
            return 't/'.$slug.'/';
        }

        return '';
    }

    public static function dir(string $folder): string
    {
        $folder = str_replace('\\', '/', trim($folder));
        $folder = trim($folder, '/');
        if ($folder === '' || str_contains($folder, '..')) {
            throw new InvalidArgumentException('Folder upload tidak valid.');
        }

        $prefix = self::scopePrefix();

        return $prefix !== '' ? $prefix.$folder : $folder;
    }

    public static function normalizePublicPath(?string $path): string
    {
        $path = str_replace('\\', '/', (string) $path);
        $path = ltrim((string) preg_replace('#^(/?storage/|/)+#', '', $path), '/');

        return $path;
    }

    public static function isExternal(?string $path): bool
    {
        $path = (string) $path;

        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://');
    }

    /** Apakah path lokal benar-benar berada di cakupan tenant/produk aktif. */
    public static function ownsPath(?string $path): bool
    {
        if (blank($path) || self::isExternal($path)) {
            return false;
        }
        $path = self::normalizePublicPath($path);
        if ($path === '' || str_contains($path, '..')) {
            return false;
        }
        $prefix = self::scopePrefix();
        if ($prefix !== '') {
            return str_starts_with($path, $prefix);
        }

        // Tanpa konteks (instalasi tunggal): jangan sentuh folder tenant/product tenant.
        return ! str_starts_with($path, 't/') && ! str_starts_with($path, 'pt/');
    }

    /**
     * Path aset publik lama (global `products/...`) hanya diizinkan untuk mode
     * single-tenant atau produk legacy POS Retail; produk tenant baru wajib
     * memakai path `pt/{slug}/...` miliknya sendiri.
     */
    public static function allowsLegacyPublicAsset(?string $path): bool
    {
        if (blank($path) || self::isExternal($path)) {
            return false;
        }
        $path = self::normalizePublicPath($path);
        if ($path === '' || str_contains($path, '..')) {
            return false;
        }
        if (str_starts_with($path, 't/') || str_starts_with($path, 'pt/')) {
            return false;
        }
        $productTenant = ProductTenantContext::get();
        if ($productTenant && (($productTenant->metadata['legacy_shared_company_db'] ?? false) !== true)) {
            return false;
        }

        return true;
    }

    public static function pathAllowed(?string $path): bool
    {
        if (blank($path)) {
            return false;
        }

        return self::ownsPath($path) || self::allowsLegacyPublicAsset($path);
    }

    public static function publicUrl(?string $path, bool $migrateFromLocal = false): ?string
    {
        if (blank($path)) {
            return null;
        }
        if (self::isExternal($path)) {
            return (string) $path;
        }
        $normalized = self::normalizePublicPath($path);
        if (! self::pathAllowed($normalized)) {
            return null;
        }
        $disk = Storage::disk('public');
        if ($disk->exists($normalized)) {
            return $disk->url($normalized);
        }
        if ($migrateFromLocal && Storage::disk('local')->exists($normalized)) {
            try {
                $disk->put($normalized, Storage::disk('local')->get($normalized));

                return $disk->url($normalized);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    public static function deleteOwned(?string $path): bool
    {
        if (blank($path) || self::isExternal($path)) {
            return false;
        }
        $path = self::normalizePublicPath($path);
        if ($path === '' || str_contains($path, '..')) {
            return false;
        }
        // Hapus hanya file yang benar-benar milik cakupan aktif (bukan aset global legacy).
        if (! self::ownsPath($path)) {
            return false;
        }
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return false;
        }

        return $disk->delete($path);
    }

    private static function validProductTenantSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9_-]{1,80}$/', $slug);
    }
}
