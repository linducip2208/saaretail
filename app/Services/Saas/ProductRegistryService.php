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
    /** Katalog produk resmi SAAS CORE (6 produk; SAAS CORE = platform induk, bukan tenant POS). */
    public static function defaults(): array
    {
        $appVersion = (string) config('saas.app_version', '2.27.0');

        return [
            [
                'slug' => 'saas-core', 'product_code' => 'SAASCORE', 'name' => 'SAAS CORE', 'category' => 'platform',
                'version' => $appVersion, 'api_base_path' => '/api/core/v1', 'app_route' => '/saas', 'status' => 'published',
                'repository_url' => 'https://github.com/linducip2208/saaretail', 'repository_visibility' => 'public',
                'framework' => 'Laravel 13 + Blade + Tailwind 4', 'tech_stack' => 'Laravel 13, PHP 8.3, MySQL 8, Blade, Tailwind 4, Alpine.js',
                'development_status' => 'stable', 'production_status' => 'ready', 'integration_status' => 'integrated',
                'is_platform' => true, 'is_tenant_product' => false, 'sort_order' => 0,
                'description' => 'Platform induk SAAS CORE: identitas pusat, tenant, produk, langganan, lisensi, billing, audit, integrasi.',
                'icon' => 'bi-diagram-3', 'docs_url' => '/docs/SAAS_CORE/MASTER_ARCHITECTURE.md',
            ],
            [
                'slug' => 'pos-retail', 'product_code' => 'SAARETAIL', 'name' => 'SAARetail', 'category' => 'retail',
                'version' => $appVersion, 'api_base_path' => '/api/v1', 'app_route' => '/app', 'status' => 'published',
                'repository_url' => 'https://github.com/linducip2208/saaretail', 'repository_visibility' => 'public',
                'flutter_repo_url' => 'https://github.com/linducip2208/posretailflutter',
                'framework' => 'Laravel 13 + Tillora', 'tech_stack' => 'Laravel 13, PHP 8.3, MySQL 8, Blade, Tailwind 4, Alpine.js, Sanctum',
                'development_status' => 'stable', 'production_status' => 'ready', 'integration_status' => 'integrated',
                'is_platform' => false, 'is_tenant_product' => true, 'sort_order' => 1,
                'description' => 'POS Retail (SAARetail): kasir, inventory, purchasing, CRM, keuangan, laporan, CMS, API Flutter.',
                'icon' => 'bi-shop', 'docs_url' => '/docs/API.md',
            ],
            [
                'slug' => 'pos-resto', 'product_code' => 'POSRESTO', 'name' => 'POS RestO', 'category' => 'fnb',
                'version' => '1.0.0', 'api_base_path' => '/api/resto/v1', 'app_route' => '/resto', 'status' => 'published',
                'repository_url' => 'https://github.com/linducip2208/posresto', 'repository_visibility' => 'public',
                'flutter_repo_url' => 'https://github.com/linducip2208/posrestoflutter',
                'framework' => 'Laravel 13 + Tillora', 'tech_stack' => 'Laravel 13, PHP 8.3, MySQL 8, Blade, Tailwind 4, Sanctum',
                'development_status' => 'stable', 'production_status' => 'not_ready', 'integration_status' => 'not_integrated',
                'is_platform' => false, 'is_tenant_product' => true, 'sort_order' => 2,
                'description' => 'POS RestO: floor plan, KDS, reservasi, resep & food cost, QR order, laporan restoran.',
                'icon' => 'bi-egg-fried', 'docs_url' => '/docs',
            ],
            [
                'slug' => 'pos-bengkel', 'product_code' => 'POSBENGKEL', 'name' => 'POS Bengkel', 'category' => 'service',
                'version' => '1.0.0', 'api_base_path' => '/api/bengkel/v1', 'app_route' => '/bengkel', 'status' => 'published',
                'repository_url' => 'https://github.com/linducip2208/bengkel', 'repository_visibility' => 'public',
                'flutter_repo_url' => 'https://github.com/linducip2208/bengkelflutter',
                'framework' => 'Laravel 13 + Tailwind 4', 'tech_stack' => 'Laravel 13, PHP 8.3, MySQL 8, Blade, Tailwind 4, Spatie Permission',
                'development_status' => 'stable', 'production_status' => 'not_ready', 'integration_status' => 'not_integrated',
                'is_platform' => false, 'is_tenant_product' => true, 'sort_order' => 3,
                'description' => 'POS Bengkel: ERP bengkel multi-cabang (servis kendaraan, jobcard, estimasi, invoice, inventory, akuntansi).',
                'icon' => 'bi-tools', 'docs_url' => '/docs',
            ],
            [
                'slug' => 'pos-laundry', 'product_code' => 'POSLAUNDRY', 'name' => 'POS Laundry', 'category' => 'service',
                'version' => '1.0.0', 'api_base_path' => '/api/laundry/v1', 'app_route' => '/laundry', 'status' => 'published',
                'repository_url' => 'https://github.com/linducip2208/laundrypro', 'repository_visibility' => 'private',
                'flutter_repo_url' => 'https://github.com/linducip2208/laundrypro-flutter',
                'framework' => 'Laravel', 'tech_stack' => 'Laravel, PHP, MySQL',
                'development_status' => 'development', 'production_status' => 'not_ready', 'integration_status' => 'not_integrated',
                'is_platform' => false, 'is_tenant_product' => true, 'sort_order' => 4,
                'description' => 'POS Laundry (LaundryPro): manajemen order laundry, pelanggan, cabang, pembayaran (repository private).',
                'icon' => 'bi-basket', 'docs_url' => '/docs',
            ],
            [
                'slug' => 'pos-apotek', 'product_code' => 'POSAPOTEK', 'name' => 'POS Apotek', 'category' => 'pharmacy',
                'version' => '1.0.0', 'api_base_path' => '/api/apotek/v1', 'app_route' => '/apotek', 'status' => 'published',
                'repository_url' => 'https://github.com/linducip2208/apotik', 'repository_visibility' => 'public',
                'flutter_repo_url' => null,
                'framework' => 'Laravel 13 + Tillora', 'tech_stack' => 'Laravel 13, PHP 8.3, MySQL 8, Blade, Tailwind 4, Sanctum',
                'development_status' => 'stable', 'production_status' => 'not_ready', 'integration_status' => 'not_integrated',
                'is_platform' => false, 'is_tenant_product' => true, 'sort_order' => 5,
                'description' => 'POS Apotek (Pharma POS): batch/lot FEFO, resep, racikan, pembelian, retur, laporan keuangan apotek.',
                'icon' => 'bi-capsule', 'docs_url' => '/docs',
            ],
        ];
    }

    /** @return Collection<int, Product> */
    public function ensureDefaults(): Collection
    {
        $products = collect();
        foreach (self::defaults() as $row) {
            $defaults = $row + [
                'release_channel' => 'stable',
                'maintenance_status' => 'operational',
                'subscription_eligible' => true,
            ];
            $product = Product::firstOrCreate(['slug' => $row['slug']], $defaults);
            // Backfill metadata untuk row lama (mis. pos-retail sebelum Product Management).
            if (! $product->product_code) {
                $product->fill($defaults)->save();
            }
            $products->push($product->fresh());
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
            ->where('is_platform', false)
            ->where('is_tenant_product', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get();
    }

    /** Produk yang boleh diakses tenant (entitlement enabled & belum kedaluwarsa). */
    public function productsForTenant(Tenant $tenant): Collection
    {
        return Product::whereIn('status', ['published', 'active'])
            ->where('is_platform', false)
            ->where('is_tenant_product', true)
            ->orderBy('sort_order')->orderBy('name')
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
        if ($product->is_platform || ! $product->is_tenant_product) {
            throw ValidationException::withMessages(['product' => 'Produk platform tidak dapat diaktifkan sebagai produk tenant.']);
        }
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
