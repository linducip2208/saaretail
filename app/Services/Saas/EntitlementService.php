<?php

namespace App\Services\Saas;

use App\Exceptions\Saas\QuotaExceededException;
use App\Models\Saas\Plan;
use App\Models\Saas\ProductBranchSeat;
use App\Models\Saas\ProductSubscription;
use App\Models\Saas\Subscription;
use App\Models\Saas\Tenant;
use App\Support\Saas\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Semua pemeriksaan entitlement terpusat di sini.
 * Dilarang hardcode limit plan di controller / view.
 */
class EntitlementService
{
    public function __construct(private TenantDatabaseManager $db) {}
    public function planOf(Tenant $tenant): ?Plan
    {
        $sub = $tenant->activeSubscription ?? Subscription::where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active', 'past_due'])->latest()->first();
        return $sub?->plan;
    }

    public function addonActiveFor(Tenant $tenant, string $featureKey)
    {
        return \App\Models\Saas\TenantAddon::with('addon')
            ->where('tenant_id', $tenant->getKey())
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereHas('addon', fn ($q) => $q->where('active', true)->where('feature_key', $featureKey))
            ->get();
    }

    public function limit(Tenant $tenant, string $key, mixed $default = null): mixed
    {
        $plan = $this->planOf($tenant);
        $numericKeys = ['max_outlets', 'max_users', 'max_products', 'max_storage_mb', 'max_transactions_monthly', 'api_quota_monthly'];
        if (in_array($key, $numericKeys, true)) {
            $base = $plan ? ($plan->{$key} ?? $default) : ($default ?? config('saas.defaults.'.$key));
            if ($base === null) {
                return null; // tanpa batas
            }
            $bonus = (int) $this->addonActiveFor($tenant, $key)
                ->sum(fn ($ta) => is_numeric($ta->addon->limit_value) ? (int) $ta->addon->limit_value : 0);
            return (int) $base + $bonus;
        }
        $base = $default;
        if ($plan) {
            $ent = $plan->entitlements()->where('feature_key', $key)->first();
            $base = (! $ent || ! $ent->enabled) ? $default : ($ent->limit_value ?? true);
        }
        if ($base === true) {
            return true;
        }
        $addons = $this->addonActiveFor($tenant, $key);
        if ($addons->isNotEmpty()) {
            foreach ($addons as $ta) {
                if ($ta->addon->limit_value === null) {
                    return true;
                }
                if (is_numeric($ta->addon->limit_value)) {
                    return (int) $ta->addon->limit_value;
                }
            }
            return true;
        }

        return $base;
    }

    public function canAddOutlet(Tenant $tenant, int $currentCount): bool
    {
        $max = (int) $this->limit($tenant, 'max_outlets', config('saas.defaults.max_outlets'));
        return $currentCount < $max;
    }

    public function canAddUser(Tenant $tenant, int $currentCount): bool
    {
        $max = (int) $this->limit($tenant, 'max_users', config('saas.defaults.max_users'));
        return $currentCount < $max;
    }

    /**
     * Jalankan $fn memakai database tenant — TAPI tanpa switch bila request
     * ini SUDAH berada dalam konteks tenant tersebut (mis. checkout).
     * Switch + restore di tengah request akan mengembalikan koneksi default
     * ke central dan merusak sisa request (lihat ResolveTenant).
     */
    private function onTenantDb(Tenant $tenant, callable $fn): mixed
    {
        if (TenantContext::get()?->getKey() === $tenant->getKey()) {
            return $fn();
        }
        $this->db->useTenant($tenant);
        try {
            return $fn();
        } finally {
            $this->db->restoreCentral();
        }
    }

    public function transactionCap(Tenant $tenant): ?int
    {
        $cap = $this->limit($tenant, 'max_transactions_monthly');
        return $cap === null ? null : (int) $cap;
    }

    public function monthlyOrderCount(Tenant $tenant): int
    {
        return (int) $this->onTenantDb(
            $tenant,
            fn () => DB::table('orders')
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count()
        );
    }

    /** @throws QuotaExceededException */
    public function assertTransactionAllowed(Tenant $tenant): void
    {
        $cap = $this->transactionCap($tenant);
        if ($cap === null) {
            return;
        }
        if ($this->monthlyOrderCount($tenant) >= $cap) {
            throw new QuotaExceededException(
                QuotaExceededException::TRANSACTION,
                'Batas transaksi bulanan plan tercapai ('.$cap.'/bulan). Hubungi pemilik tenant untuk upgrade plan.'
            );
        }
    }

    public function storageCapMb(Tenant $tenant): ?int
    {
        $cap = $this->limit($tenant, 'max_storage_mb');
        return $cap === null ? null : (int) $cap;
    }

    /** Ukuran (byte) file milik tenant: upload + backup. */
    public function storageUsageBytes(Tenant $tenant): int
    {
        $total = 0;
        foreach ([
            storage_path('app/public/t/'.$tenant->slug),
            storage_path('app/backups/'.$tenant->slug),
        ] as $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->isFile()) {
                    $total += $file->getSize();
                }
            }
        }
        return $total;
    }

    /** @throws QuotaExceededException */
    public function assertStorageAllowed(Tenant $tenant, int $incomingBytes): void
    {
        $capMb = $this->storageCapMb($tenant);
        if ($capMb === null) {
            return;
        }
        if ($this->storageUsageBytes($tenant) + $incomingBytes > $capMb * 1048576) {
            throw new QuotaExceededException(
                QuotaExceededException::STORAGE,
                'Kapasitas penyimpanan plan penuh ('.$capMb.' MB). Hapus media lama atau upgrade plan.'
            );
        }
    }

    /**
     * Laporan pemakaian vs batas untuk panel superadmin.
     * @return list<array{label,value:string,limit:?string,over:bool}>
     */
    public function usageReport(Tenant $tenant): array
    {
        $counts = $this->onTenantDb($tenant, fn () => [
            'users' => (int) DB::table('users')->count(),
            'outlets' => (int) DB::table('outlets')->count(),
        ]);
        $txCap = $this->transactionCap($tenant);
        $txUsed = $this->monthlyOrderCount($tenant);
        $stCap = $this->storageCapMb($tenant);
        $stUsedMb = $this->storageUsageBytes($tenant) / 1048576;
        $maxOutlets = (int) $this->limit($tenant, 'max_outlets', config('saas.defaults.max_outlets'));
        $maxUsers = (int) $this->limit($tenant, 'max_users', config('saas.defaults.max_users'));

        $rows = [
            ['label' => 'Outlet', 'value' => (string) $counts['outlets'], 'limit' => (string) $maxOutlets, 'over' => $counts['outlets'] > $maxOutlets],
            ['label' => 'User', 'value' => (string) $counts['users'], 'limit' => (string) $maxUsers, 'over' => $counts['users'] > $maxUsers],
            ['label' => 'Transaksi bulan ini', 'value' => (string) $txUsed, 'limit' => $txCap === null ? 'tanpa batas' : (string) $txCap, 'over' => $txCap !== null && $txUsed >= $txCap],
            ['label' => 'Storage', 'value' => number_format($stUsedMb, 1).' MB', 'limit' => $stCap === null ? 'tanpa batas' : $stCap.' MB', 'over' => $stCap !== null && $stUsedMb >= $stCap],
        ];
        foreach (app(TenantPlanService::class)->usageSummary($tenant) as $u) {
            $rows[] = [
                'label' => 'Aplikasi '.$u['product_slug'].' ('.$u['plan_name'].')',
                'value' => $u['active_branches'].' cabang',
                'limit' => $u['included_outlets'].' termasuk'.($u['extra_branches'] > 0 ? ' + '.$u['extra_branches'].' berbayar' : ''),
                'over' => false,
            ];
        }

        return $rows;
    }

    public function productLimit(Tenant $tenant): ?int
    {
        $limit = $this->limit($tenant, 'max_products', config('saas.defaults.max_products'));
        return $limit === null ? null : (int) $limit;
    }

    /** Apakah tenant berhak memakai produk (entitlement aktif + produk tersedia). */
    public function hasProduct(Tenant $tenant, string $productSlug): bool
    {
        $product = \App\Models\Saas\Product::where('slug', $productSlug)
            ->whereIn('status', ['published', 'active'])->first();
        if (! $product) {
            return false;
        }
        // Bila tenant sudah mengadopsi plan per aplikasi (product_subscriptions),
        // status langganan aplikasi menjadi otoritas utama.
        if (ProductSubscription::where('tenant_id', $tenant->getKey())
            ->where('product_slug', $productSlug)->exists()) {
            return $this->productSubscription($tenant, $productSlug) !== null;
        }
        $ent = \App\Models\Saas\TenantProductEntitlement::where('tenant_id', $tenant->getKey())
            ->where('product_id', $product->getKey())->first();
        if ($ent?->isEnabled()) {
            return true;
        }
        // Add-on dapat membuka akses produk dengan feature_key `product:{slug}`.
        return $this->addonActiveFor($tenant, 'product:'.$productSlug)->isNotEmpty();
    }

    /** Langganan aplikasi aktif/trial/past_due yang masih berlaku. */
    public function productSubscription(Tenant $tenant, string $productSlug): ?ProductSubscription
    {
        return ProductSubscription::with('plan')
            ->where('tenant_id', $tenant->getKey())
            ->where('product_slug', strtolower(trim($productSlug)))
            ->whereIn('status', ['trial', 'active', 'past_due'])
            ->orderByDesc('id')->get()
            ->first(fn (ProductSubscription $sub) => $sub->isUsable());
    }

    /**
     * Cek akses cabang untuk aplikasi. Bila tenant belum memakai plan
     * per aplikasi, fallback true (batas cabang company plan tetap berlaku).
     */
    public function outletAllowedForProduct(Tenant $tenant, string $productSlug, int $outletId): bool
    {
        $productSlug = strtolower(trim($productSlug));
        $hasAny = ProductSubscription::where('tenant_id', $tenant->getKey())
            ->where('product_slug', $productSlug)->exists();
        if (! $hasAny) {
            return true;
        }
        $sub = $this->productSubscription($tenant, $productSlug);
        if (! $sub) {
            return false;
        }

        return ProductBranchSeat::where('product_subscription_id', $sub->getKey())
            ->where('outlet_id', $outletId)->where('status', 'active')->exists();
    }

    public function subscriptionActive(Tenant $tenant): bool
    {
        $sub = $tenant->activeSubscription;
        if (! $sub) {
            return false;
        }
        if ($sub->status === 'trial' && $sub->trial_ends_at && $sub->trial_ends_at->isPast()) {
            return false;
        }
        if (in_array($sub->status, ['suspended', 'cancelled', 'expired'], true)) {
            return false;
        }
        if ($sub->status === 'past_due' && $sub->grace_ends_at && $sub->grace_ends_at->isPast()) {
            return false;
        }
        return true;
    }
}
