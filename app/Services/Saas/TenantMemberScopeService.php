<?php

namespace App\Services\Saas;

use App\Models\Saas\Product;
use App\Models\Saas\Tenant;
use Illuminate\Support\Collection;

/**
 * Normalisasi scope aplikasi/produk untuk anggota tenant.
 *
 * Aplikasi yang dapat dipilih adalah produk yang entitled untuk tenant.
 * Nilai null/array kosong berarti "semua aplikasi aktif" (kompatibel mundur).
 */
class TenantMemberScopeService
{
    public function __construct(private ProductRegistryService $registry) {}

    /** @return Collection<int,Product> */
    public function productsForTenant(?Tenant $tenant, bool $onlyEntitled = true): Collection
    {
        if (! $tenant) {
            return collect();
        }

        $products = $this->registry->productsForTenant($tenant);

        if ($onlyEntitled) {
            $products = $products->filter(fn (Product $product): bool => (bool) $product->getAttribute('entitled'));
        }

        return $products->values();
    }

    /** @return string[] */
    public function allowedProductSlugs(?Tenant $tenant): array
    {
        return $this->productsForTenant($tenant, true)
            ->map(fn (Product $product): string => strtolower((string) $product->slug))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  mixed  $input  array|string|null
     * @return string[]|null  null = semua aplikasi aktif
     */
    public function normalizeProductScopes(mixed $input, ?Tenant $tenant, ?string $role = null): ?array
    {
        if (strtolower(trim((string) $role)) === 'owner' || ! $tenant) {
            return null;
        }

        $allowed = $this->allowedProductSlugs($tenant);
        $values = is_array($input) ? $input : (is_string($input) ? explode(',', $input) : []);
        $clean = [];

        foreach ($values as $value) {
            if (! is_string($value)) {
                continue;
            }
            $slug = strtolower(trim($value));
            if ($slug === '') {
                continue;
            }
            if ($allowed !== [] && ! in_array($slug, $allowed, true)) {
                continue;
            }
            $clean[] = $slug;
        }

        $clean = array_values(array_unique($clean));

        return $clean === [] ? null : $clean;
    }
}
