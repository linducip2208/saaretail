<?php

namespace App\Services\Saas;

use App\Exceptions\Saas\QuotaExceededException;
use App\Models\Saas\Product;
use App\Models\Saas\ProductVersion;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantProductEntitlement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Product Registry: sumber kebenaran katalog produk SaaS.
 * Core tidak pernah hardcode nama produk dalam logika bisnis; semua
 * akses produk memakai slug/ID stabil dari tabel products.
 */
class ProductRegistryService
{
    /** Katalog bawaan yang didaftarkan idempoten. */
    public static function defaults(): array
    {
        return [
            ['slug' => 'pos-retail', 'name' => 'POS Retail', 'category' => 'retail', 'version' => '2.25.0', 'api_base_path' => '/api/v1', 'app_route' => '/app', 'status' => 'published'],
            ['slug' => 'pos-resto', 'name' => 'POS Resto', 'category' => 'fnb', 'version' => '1.0.0', 'api_base_path' => '/api/resto/v1', 'app_route' => '/resto', 'status' => 'published'],
            ['slug' => 'pos-laundry', 'name' => 'POS Laundry', 'category' => 'service', 'version' => '1.0.0', 'api_base_path' => '/api/laundry/v1', 'app_route' => '/laundry', 'status' => 'published'],
            ['slug' => 'pos-apotek', 'name' => 'POS Apotek', 'category' => 'pharmacy', 'version' => '1.0.0', 'api_base_path' => '/api/apotek/v1', 'app_route' => '/apotek', 'status' => 'published'],
            ['slug' => 'pos-grosir', 'name' => 'POS Grosir', 'category' => 'wholesale', 'version' => '1.0.0', 'api_base_path' => '/api/grosir/v1', 'app_route' => '/grosir', 'status' => 'published'],
            ['slug' => 'pos-salon', 'name' => 'POS Salon', 'category' => 'service', 'version' => '1.0.0', 'api_base_path' => '/api/salon/v1', 'app_route' => '/salon', 'status' => 'published'],
            ['slug' => 'pos-bengkel', 'name' => 'POS Bengkel', 'category' => 'service', 'version' => '1.0.0', 'api_base_path' => '/api/bengkel/v1', 'app_route' => '/bengkel', 'status' => 'published'],
            ['slug' => 'erp', 'name' => 'ERP', 'category' => 'enterprise', 'version' => '1.0.0', 'api_base_path' => '/api/erp/v1', 'app_route' => '/erp', 'status' => 'published'],
        ];
    }

    /** @return Collection<int, Product> */
    public function ensureDefaults(): Collection
    {
        $products = collect();
        foreach (self::defaults() as $row) {
            $products->push(Product::firstOrCreate(
                ['slug' => $row['slug']],
                $row + [
                    'description' => $row['name'].' — aplikasi bisnis di bawah platform SaaS Core.',
                    'icon' => 'bi-box',
                    'release_channel' => 'stable',
                    'maintenance_status' => 'operational',
                    'subscription_eligible' => true,
                    'docs_url' => '/docs',
                ]
            ));
        }

        return $products;
    }

    public function create(array $data): Product
    {
        $slug = strtolower(trim((string) ($data['slug'] ?? '')));
        if (! preg_match('/^[a-z0-9][a-z0-9_-]{1,48}$/', $slug)) {
            throw ValidationException::withMessages(['slug' => 'Slug produk tidak valid.']);
        }
        if (Product::where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'Slug produk sudah dipakai.']);
        }
        $data['slug'] = $slug;
        $data['status'] = $data['status'] ?? 'draft';

        return DB::connection('central')->transaction(function () use ($data) {
            $product = Product::create($data);
            ProductVersion::create([
                'product_id' => $product->getKey(),
                'version' => $product->version ?: '1.0.0',
                'min_core_version' => $product->min_core_version,
                'max_core_version' => $product->max_core_version,
                'release_channel' => $product->release_channel ?: 'stable',
                'status' => $product->status,
                'released_at' => $product->status === 'published' ? now() : null,
            ]);

            return $product;
        });
    }

    public function update(Product $product, array $data): Product
    {
        $product->fill($data);
        $product->save();

        return $product->fresh();
    }

    public function transition(Product $product, string $to): Product
    {
        $from = $product->status;
        if ($from === $to) {
            return $product;
        }
        $allowed = Product::TRANSITIONS[$from] ?? [];
        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => "Transisi produk {$from} → {$to} tidak diizinkan.",
            ]);
        }
        $product->update(['status' => $to]);
        if ($to === 'published' || $to === 'active') {
            ProductVersion::updateOrCreate(
                ['product_id' => $product->getKey(), 'version' => $product->version],
                [
                    'min_core_version' => $product->min_core_version,
                    'max_core_version' => $product->max_core_version,
                    'release_channel' => $product->release_channel,
                    'status' => $to,
                    'released_at' => now(),
                ]
            );
        }

        return $product->fresh();
    }

    /** @return Collection<int, Product> */
    public function availableProducts(): Collection
    {
        return Product::whereIn('status', ['published', 'active'])
            ->where('subscription_eligible', true)
            ->orderBy('name')
            ->get();
    }

    /** Produk yang boleh diakses tenant (entitlement enabled & belum kedaluwarsa). */
    public function productsForTenant(Tenant $tenant): Collection
    {
        return Product::whereIn('status', ['published', 'active'])
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) use ($tenant) {
                $ent = TenantProductEntitlement::where('tenant_id', $tenant->getKey())
                    ->where('product_id', $product->getKey())->first();
                $product->setAttribute('entitled', $ent?->isEnabled() ?? false);
                $product->setAttribute('entitlement_status', $ent?->status ?? 'none');
                $product->setAttribute('entitlement_source', $ent?->source ?? null);
                $product->setAttribute('entitlement_expires_at', $ent?->expires_at);

                return $product;
            });
    }

    /** Produk aktif tenant (dipakai API Core & integrasi). */
    public function entitledProducts(Tenant $tenant): Collection
    {
        return $this->productsForTenant($tenant)->filter(fn (Product $p) => (bool) $p->getAttribute('entitled'))->values();
    }

    public function activate(Tenant $tenant, Product|string $product, string $source = 'manual'): TenantProductEntitlement
    {
        $product = $product instanceof Product ? $product : Product::where('slug', $product)->firstOrFail();
        if (! $product->isAvailable()) {
            throw ValidationException::withMessages(['product' => 'Produk belum tersedia untuk diaktifkan.']);
        }
        $existing = TenantProductEntitlement::where('tenant_id', $tenant->getKey())
            ->where('product_id', $product->getKey())->first();
        if ($existing && $existing->isEnabled()) {
            return $existing;
        }
        $limit = app(EntitlementService::class)->productLimit($tenant);
        if ($limit !== null) {
            $active = TenantProductEntitlement::where('tenant_id', $tenant->getKey())
                ->where('status', 'enabled')->count();
            if ($active >= $limit) {
                throw new QuotaExceededException(
                    QuotaExceededException::PRODUCT,
                    'Batas jumlah produk plan tercapai ('.$limit.'). Upgrade plan untuk mengaktifkan produk lain.'
                );
            }
        }

        return TenantProductEntitlement::updateOrCreate(
            ['tenant_id' => $tenant->getKey(), 'product_id' => $product->getKey()],
            [
                'status' => 'enabled',
                'source' => $source,
                'activated_at' => now(),
                'expires_at' => null,
            ]
        );
    }

    public function deactivate(Tenant $tenant, Product|string $product): ?TenantProductEntitlement
    {
        $product = $product instanceof Product ? $product : Product::where('slug', $product)->first();
        if (! $product) {
            return null;
        }

        return tap(TenantProductEntitlement::where('tenant_id', $tenant->getKey())
            ->where('product_id', $product->getKey())->first(), function ($ent) {
                $ent?->update(['status' => 'disabled']);
            });
    }

    public function grantDefaultForNewTenant(Tenant $tenant): void
    {
        $this->ensureDefaults();
        $retail = Product::where('slug', 'pos-retail')->first();
        if ($retail) {
            TenantProductEntitlement::firstOrCreate(
                ['tenant_id' => $tenant->getKey(), 'product_id' => $retail->getKey()],
                ['status' => 'enabled', 'source' => 'trial', 'activated_at' => now()]
            );
        }
    }
}
