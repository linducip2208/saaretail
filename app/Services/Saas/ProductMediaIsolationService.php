<?php

namespace App\Services\Saas;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Saas\ProductTenantContext;
use App\Support\Saas\TenantContext;
use App\Support\Saas\TenantFiles;
use Illuminate\Support\Facades\Storage;

/**
 * Menyalin foto produk/varian legacy yang masih memakai path global `products/...`
 * ke folder milik tenant/product tenant aktif, lalu memperbarui path di database.
 * Path milik tenant/produk lain tidak pernah disalin (dihitung sebagai foreign).
 */
class ProductMediaIsolationService
{
    public function isolateCurrentContext(): array
    {
        if (! TenantContext::get() && ! ProductTenantContext::get()) {
            throw new \RuntimeException('Konteks tenant atau product tenant diperlukan untuk isolasi media.');
        }
        $stats = ['analyzed' => 0, 'migrated' => 0, 'skipped' => 0, 'missing' => 0, 'foreign' => 0];
        $disk = Storage::disk('public');

        foreach (Product::whereNotNull('image')->cursor() as $product) {
            $stats['analyzed']++;
            $result = $this->isolatePath((string) $product->image, 'products');
            $stats[$result['status']]++;
            if ($result['status'] === 'migrated' && $result['path'] !== $product->image) {
                $product->image = $result['path'];
                $product->saveQuietly();
            }
        }

        foreach (ProductVariant::whereNotNull('image')->cursor() as $variant) {
            $stats['analyzed']++;
            $result = $this->isolatePath((string) $variant->image, 'products/variants');
            $stats[$result['status']]++;
            if ($result['status'] === 'migrated' && $result['path'] !== $variant->image) {
                $variant->image = $result['path'];
                $variant->saveQuietly();
            }
        }

        return $stats;
    }

    /** @return array{status: string, path: string} */
    public function isolatePath(string $path, string $folder): array
    {
        if (blank($path) || TenantFiles::isExternal($path)) {
            return ['status' => 'skipped', 'path' => $path];
        }
        $normalized = TenantFiles::normalizePublicPath($path);
        if ($normalized === '' || str_contains($normalized, '..')) {
            return ['status' => 'skipped', 'path' => $path];
        }
        if (TenantFiles::ownsPath($normalized)) {
            return ['status' => 'skipped', 'path' => $path];
        }
        if (! TenantFiles::allowsLegacyPublicAsset($normalized)) {
            return ['status' => 'foreign', 'path' => $path];
        }
        $disk = Storage::disk('public');
        if (! $disk->exists($normalized)) {
            return ['status' => 'missing', 'path' => $path];
        }
        $targetDir = TenantFiles::dir($folder);
        $base = pathinfo($normalized, PATHINFO_FILENAME) ?: 'image';
        $ext = pathinfo($normalized, PATHINFO_EXTENSION);
        $filename = $base.($ext !== '' ? '.'.$ext : '');
        $target = $targetDir.'/'.$filename;
        $sourceBytes = $disk->get($normalized);
        if (is_string($sourceBytes) && $disk->exists($target) && $disk->get($target) !== $sourceBytes) {
            $target = $targetDir.'/'.$base.'-'.substr(sha1($sourceBytes), 0, 8).($ext !== '' ? '.'.$ext : '');
        }
        if (! $disk->exists($target)) {
            $disk->put($target, $sourceBytes === null ? '' : $sourceBytes);
        }

        return ['status' => 'migrated', 'path' => $target];
    }
}
