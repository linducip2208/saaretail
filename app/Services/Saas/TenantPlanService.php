<?php

namespace App\Services\Saas;

use App\Models\Saas\BillingCreditNote;
use App\Models\Saas\PlanAddon;
use App\Models\Saas\Product;
use App\Models\Saas\ProductBranchSeat;
use App\Models\Saas\ProductInvoiceItem;
use App\Models\Saas\ProductPlan;
use App\Models\Saas\ProductSubscription;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantAddon;
use App\Models\Saas\TenantProductEntitlement;
use App\Models\Saas\TenantUsageRecord;
use App\Support\Saas\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Engine plan per aplikasi + per cabang (v2.35.0).
 *
 * Satu Company (billing account) dapat memiliki ProductSubscription per
 * aplikasi. Setiap aplikasi memiliki harga sendiri dan sudah termasuk
 * sejumlah outlet (default 1). Outlet tambahan = branch seat berbayar.
 * Invoice company berisi line item per aplikasi/cabang/prorasi.
 */
class TenantPlanService
{
    public const CYCLES = ['monthly', 'quarterly', 'yearly'];

    public function __construct(
        private TenantDatabaseManager $db,
        private BillingService $billing,
    ) {}

    /** Katalog default plan per aplikasi (harga & kuota berbeda tiap produk). */
    public function defaultPlans(): array
    {
        $products = [
            'pos-retail' => ['Retail', 99000, 49000],
            'pos-resto' => ['RestO', 149000, 59000],
            'pos-bengkel' => ['Bengkel', 129000, 55000],
            'pos-laundry' => ['Laundry', 119000, 52000],
            'pos-apotek' => ['Apotek', 139000, 57000],
        ];
        $industryFeatures = [
            'pos-retail' => ['kasir', 'inventory-dasar', 'barcode', 'pelanggan', 'laporan-dasar'],
            'pos-resto' => ['meja', 'kitchen-display', 'reservasi-meja', 'menu-resep', 'self-order-qr', 'laporan-dasar'],
            'pos-bengkel' => ['work-order', 'estimasi-approval', 'booking-servis', 'mekanik', 'sparepart', 'laporan-dasar'],
            'pos-laundry' => ['tahap-proses', 'pickup-delivery', 'tracking-pelanggan', 'timbangan', 'notifikasi-pelanggan', 'laporan-dasar'],
            'pos-apotek' => ['batch-fefo', 'resep', 'interaksi-obat', 'recall-batch', 'expiry-alert', 'laporan-dasar'],
        ];
        $rows = [];
        foreach ($products as $slug => [$label, $base, $extra]) {
            $baseFeatures = $industryFeatures[$slug] ?? ['laporan-dasar'];
            $rows[] = [
                'product_slug' => $slug, 'slug' => 'starter', 'name' => $label.' Starter',
                'description' => 'Paket '.$label.' untuk 1 toko: aplikasi + 1 outlet + kasir dasar.',
                'price_monthly' => $base, 'price_quarterly' => $base * 3, 'price_yearly' => $base * 10,
                'extra_outlet_price_monthly' => $extra, 'extra_outlet_price_quarterly' => $extra * 3,
                'extra_outlet_price_yearly' => $extra * 10,
                'included_outlets' => 1, 'max_users_per_outlet' => 3, 'max_devices_per_outlet' => 2,
                'max_transactions_monthly' => 3000, 'max_storage_mb' => 1024, 'api_quota_monthly' => 10000,
                'overage_transaction_price' => $base >= 140000 ? 700 : 500, 'soft_limit_percent' => 80,
                'trial_days' => 14, 'grace_days' => 7,
                'features' => array_values(array_unique(array_merge($baseFeatures, ['inventory-dasar']))),
                'active' => true, 'sort_order' => 1,
            ];
            $rows[] = [
                'product_slug' => $slug, 'slug' => 'pro', 'name' => $label.' Pro',
                'description' => 'Paket '.$label.' untuk 3 toko: multi cabang, laporan lengkap, kuota lebih besar.',
                'price_monthly' => $base * 3 - 48000, 'price_quarterly' => ($base * 3 - 48000) * 3,
                'price_yearly' => ($base * 3 - 48000) * 10,
                'extra_outlet_price_monthly' => $extra - 10000, 'extra_outlet_price_quarterly' => ($extra - 10000) * 3,
                'extra_outlet_price_yearly' => ($extra - 10000) * 10,
                'included_outlets' => 3, 'max_users_per_outlet' => 10, 'max_devices_per_outlet' => 5,
                'max_transactions_monthly' => 15000, 'max_storage_mb' => 5120, 'api_quota_monthly' => 50000,
                'overage_transaction_price' => $base >= 140000 ? 500 : 350, 'soft_limit_percent' => 80,
                'trial_days' => 14, 'grace_days' => 7,
                'features' => array_values(array_unique(array_merge($baseFeatures, ['inventory-lengkap', 'multi-cabang', 'api']))),
                'active' => true, 'sort_order' => 2,
            ];
            $rows[] = [
                'product_slug' => $slug, 'slug' => 'business', 'name' => $label.' Business',
                'description' => 'Paket '.$label.' untuk 10 toko: kuota besar/tanpa batas transaksi & API.',
                'price_monthly' => $base * 6 - 95000, 'price_quarterly' => ($base * 6 - 95000) * 3,
                'price_yearly' => ($base * 6 - 95000) * 10,
                'extra_outlet_price_monthly' => max(10000, $extra - 20000), 'extra_outlet_price_quarterly' => max(10000, $extra - 20000) * 3,
                'extra_outlet_price_yearly' => max(10000, $extra - 20000) * 10,
                'included_outlets' => 10, 'max_users_per_outlet' => 25, 'max_devices_per_outlet' => 10,
                'max_transactions_monthly' => null, 'max_storage_mb' => 20480, 'api_quota_monthly' => null,
                'overage_transaction_price' => 0, 'soft_limit_percent' => 80,
                'trial_days' => 14, 'grace_days' => 7,
                'features' => array_values(array_unique(array_merge($baseFeatures, ['inventory-lengkap', 'multi-cabang', 'api', 'white-label', 'priority-support']))),
                'active' => true, 'sort_order' => 3,
            ];
        }

        return $rows;
    }

    /**
     * Template fitur per industri/aplikasi untuk katalog paket.
     * @return array<string,list<string>>
     */
    public function featureTemplates(): array
    {
        return [
            'pos-retail' => ['kasir', 'inventory-dasar', 'barcode', 'pelanggan', 'laporan-dasar', 'multi-cabang', 'api', 'white-label', 'priority-support'],
            'pos-resto' => ['meja', 'kitchen-display', 'reservasi-meja', 'menu-resep', 'self-order-qr', 'laporan-dasar', 'multi-cabang', 'api', 'white-label', 'priority-support'],
            'pos-bengkel' => ['work-order', 'estimasi-approval', 'booking-servis', 'mekanik', 'sparepart', 'laporan-dasar', 'multi-cabang', 'api', 'white-label', 'priority-support'],
            'pos-laundry' => ['tahap-proses', 'pickup-delivery', 'tracking-pelanggan', 'timbangan', 'notifikasi-pelanggan', 'laporan-dasar', 'multi-cabang', 'api', 'white-label', 'priority-support'],
            'pos-apotek' => ['batch-fefo', 'resep', 'interaksi-obat', 'recall-batch', 'expiry-alert', 'laporan-dasar', 'multi-cabang', 'api', 'white-label', 'priority-support'],
        ];
    }

    public function ensureDefaults(): void
    {
        if (ProductPlan::query()->exists()) {
            return;
        }
        foreach ($this->defaultPlans() as $row) {
            ProductPlan::firstOrCreate(
                ['product_slug' => $row['product_slug'], 'slug' => $row['slug']],
                $row
            );
        }
    }

    /** @return Collection<int, ProductPlan> */
    public function catalog(?string $productSlug = null): Collection
    {
        $this->ensureDefaults();

        return ProductPlan::where('active', true)
            ->when($productSlug, fn ($q) => $q->where('product_slug', $productSlug))
            ->orderBy('product_slug')->orderBy('sort_order')->orderBy('price_monthly')->get();
    }

    public function normalizeCycle(string $cycle): string
    {
        $cycle = strtolower(trim($cycle));

        return in_array($cycle, self::CYCLES, true) ? $cycle : 'monthly';
    }

    public function priceFor(ProductPlan $plan, string $cycle = 'monthly'): int
    {
        return (int) match ($this->normalizeCycle($cycle)) {
            'yearly' => $plan->price_yearly ?: $plan->price_monthly * 12,
            'quarterly' => $plan->price_quarterly ?: $plan->price_monthly * 3,
            default => $plan->price_monthly,
        };
    }

    public function extraOutletPriceFor(ProductPlan $plan, string $cycle = 'monthly'): int
    {
        return (int) match ($this->normalizeCycle($cycle)) {
            'yearly' => $plan->extra_outlet_price_yearly ?: $plan->extra_outlet_price_monthly * 12,
            'quarterly' => $plan->extra_outlet_price_quarterly ?: $plan->extra_outlet_price_monthly * 3,
            default => $plan->extra_outlet_price_monthly,
        };
    }

    public function periodDays(string $cycle = 'monthly'): int
    {
        return match ($this->normalizeCycle($cycle)) {
            'yearly' => 365, 'quarterly' => 90, default => 30,
        };
    }

    public function periodEnds(string $cycle = 'monthly'): Carbon
    {
        return match ($this->normalizeCycle($cycle)) {
            'yearly' => now()->addYear(), 'quarterly' => now()->addMonths(3), default => now()->addMonth(),
        };
    }

    public function activeSubscription(Tenant $tenant, string $productSlug): ?ProductSubscription
    {
        $subs = ProductSubscription::with('plan')
            ->where('tenant_id', $tenant->getKey())
            ->where('product_slug', strtolower(trim($productSlug)))
            ->whereIn('status', ['trial', 'active', 'past_due'])
            ->orderByDesc('id')->get();

        return $subs->first(fn (ProductSubscription $s) => $s->isUsable());
    }

    public function hasAnySubscription(Tenant $tenant, string $productSlug): bool
    {
        return ProductSubscription::where('tenant_id', $tenant->getKey())
            ->where('product_slug', strtolower(trim($productSlug)))->exists();
    }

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

    /** @return array<int, array{id:int,name:string,code:?string}> */
    public function outletsForTenant(Tenant $tenant, ?string $productSlug = null): array
    {
        try {
            return $this->onTenantDb($tenant, function () use ($productSlug) {
                $query = DB::connection('tenant')->table('outlets')->where('active', true);
                if ($productSlug && DB::connection('tenant')->getSchemaBuilder()->hasTable('outlet_products')) {
                    $mapped = DB::connection('tenant')->table('outlet_products')
                        ->where('product_slug', $productSlug)->where('active', true)->pluck('outlet_id')->all();
                    if ($mapped !== []) {
                        $query->whereIn('id', $mapped);
                    }
                }

                return $query->orderBy('id')->get()->map(fn ($o) => [
                    'id' => (int) $o->id, 'name' => (string) $o->name, 'code' => $o->code ?? null,
                ])->all();
            });
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array{id:int,name:string,code:?string}> */
    private function outletMeta(Tenant $tenant, array $outletIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $outletIds)));
        if ($ids === []) {
            return [];
        }
        try {
            $rows = $this->onTenantDb($tenant, fn () => DB::connection('tenant')->table('outlets')
                ->whereIn('id', $ids)->where('active', true)->get());
        } catch (\Throwable) {
            return [];
        }
        $meta = [];
        foreach ($rows as $row) {
            $meta[(int) $row->id] = ['id' => (int) $row->id, 'name' => (string) $row->name, 'code' => $row->code ?? null];
        }

        return $meta;
    }

    public function productPlan(string $productSlug, string $planSlug): ProductPlan
    {
        $this->ensureDefaults();
        $plan = ProductPlan::where('product_slug', strtolower(trim($productSlug)))
            ->where('slug', strtolower(trim($planSlug)))->where('active', true)->first();
        if (! $plan) {
            throw ValidationException::withMessages(['plan_slug' => 'Plan aplikasi tidak ditemukan/nonaktif: '.$productSlug.'/'.$planSlug.'.']);
        }
        if (! Product::where('slug', $plan->product_slug)->whereIn('status', ['published', 'active'])->exists()) {
            throw ValidationException::withMessages(['product_slug' => 'Produk tidak tersedia di registry: '.$productSlug.'.']);
        }

        return $plan;
    }

    /**
     * Simulasi harga (tanpa mengubah data).
     *
     * @param list<int|string>|null $outletIds null = pakai semua outlet aktif terpetakan produk
     * @return array<string,mixed>
     */
    public function quote(Tenant $tenant, string $productSlug, string $planSlug, string $cycle = 'monthly', ?array $outletIds = null): array
    {
        $plan = $this->productPlan($productSlug, $planSlug);
        $cycle = $this->normalizeCycle($cycle);
        $current = $this->activeSubscription($tenant, $plan->product_slug);
        $currentSeatIds = $current ? $current->activeSeats()->orderBy('id')->pluck('outlet_id')->map(fn ($v) => (int) $v)->all() : [];

        if ($outletIds === null) {
            $outletIds = $this->defaultOutletIds($tenant, $plan->product_slug);
        } else {
            $outletIds = array_values(array_unique(array_filter(array_map('intval', $outletIds), fn ($id) => $id > 0)));
        }
        $seatCount = count($outletIds);
        $included = (int) $plan->included_outlets;
        $billableSeats = max(0, $seatCount - $included);
        $base = $this->priceFor($plan, $cycle);
        $extraUnit = $this->extraOutletPriceFor($plan, $cycle);
        $extraTotal = $billableSeats * $extraUnit;
        $gross = $base + $extraTotal;

        $credit = 0;
        if ($current && $current->plan && $current->current_period_ends_at && $current->current_period_ends_at->isFuture()) {
            $oldPlan = $current->plan;
            $oldSeats = $current->activeSeats()->count();
            $oldExtra = max(0, $oldSeats - (int) $oldPlan->included_outlets) * $this->extraOutletPriceFor($oldPlan, $current->billing_cycle);
            $oldTotal = $this->priceFor($oldPlan, $current->billing_cycle) + $oldExtra;
            $days = max(1, $this->periodDays($current->billing_cycle));
            $remaining = min($days, max(0, (int) now()->diffInDays($current->current_period_ends_at, false)));
            $credit = (int) floor($oldTotal * $remaining / $days);
        }

        $creditApplied = min($credit, $gross);
        $total = $gross - $creditApplied;
        $creditRemaining = max(0, $credit - $gross);

        $lines = [[
            'item_type' => 'app_base', 'description' => 'Aplikasi '.$plan->name.' ('.$cycle.')',
            'quantity' => 1, 'unit_price' => $base, 'amount' => $base,
        ]];
        if ($billableSeats > 0) {
            $lines[] = [
                'item_type' => 'branch_seat', 'description' => 'Outlet tambahan '.$billableSeats.' (di luar '.$included.' outlet termasuk)',
                'quantity' => $billableSeats, 'unit_price' => $extraUnit, 'amount' => $extraTotal,
            ];
        }
        if ($creditApplied > 0) {
            $lines[] = [
                'item_type' => 'proration', 'description' => 'Kredit prorasi langganan lama',
                'quantity' => 1, 'unit_price' => -$creditApplied, 'amount' => -$creditApplied,
            ];
        }

        return [
            'product_slug' => $plan->product_slug,
            'plan' => $plan,
            'plan_slug' => $plan->slug,
            'plan_name' => $plan->name,
            'billing_cycle' => $cycle,
            'currency' => 'IDR',
            'included_outlets' => $included,
            'seats' => $seatCount,
            'billable_seats' => $billableSeats,
            'outlet_ids' => $outletIds,
            'current_outlet_ids' => $currentSeatIds,
            'base_price' => $base,
            'extra_outlet_unit_price' => $extraUnit,
            'gross' => $gross,
            'proration_credit' => $credit,
            'credit_applied' => $creditApplied,
            'credit_remaining' => $creditRemaining,
            'total' => $total,
            'lines' => $lines,
            'is_change' => (bool) $current,
            'current_subscription_id' => $current?->getKey(),
        ];
    }

    /**
     * Default outlet bila klien tidak memilih: hanya outlet pertama (1 toko)
     * agar tidak otomatis menagihkan outlet tambahan.
     * @return list<int>
     */
    public function defaultOutletIds(Tenant $tenant, ?string $productSlug = null): array
    {
        $outlets = $this->outletsForTenant($tenant, $productSlug);

        return $outlets !== [] ? [(int) $outlets[0]['id']] : [];
    }

    private function anchorSubscription(Tenant $tenant): ?Subscription
    {
        return $tenant->activeSubscription
            ?? Subscription::where('tenant_id', $tenant->getKey())->latest('id')->first();
    }

    /**
     * Berlangganan / ganti plan aplikasi (termasuk pembuatan branch seat + invoice).
     *
     * @param list<int|string>|null $outletIds null = semua outlet aktif terpetakan
     * @return array{subscription:ProductSubscription, seats:Collection, quote:array, invoice:?SubscriptionInvoice, credit_note:?BillingCreditNote}
     */
    public function subscribe(
        Tenant $tenant,
        string $productSlug,
        string $planSlug,
        string $cycle = 'monthly',
        ?array $outletIds = null,
        ?int $actorId = null,
        bool $startTrial = true
    ): array {
        $plan = $this->productPlan($productSlug, $planSlug);
        $cycle = $this->normalizeCycle($cycle);
        $current = $this->activeSubscription($tenant, $plan->product_slug);
        if ($outletIds === null) {
            $outletIds = $current
                ? $current->activeSeats()->orderBy('id')->pluck('outlet_id')->map(fn ($v) => (int) $v)->all()
                : $this->defaultOutletIds($tenant, $plan->product_slug);
        }
        $outletIds = array_values(array_unique(array_filter(array_map('intval', $outletIds), fn ($id) => $id > 0)));
        $meta = $this->outletMeta($tenant, $outletIds);
        foreach ($outletIds as $oid) {
            if ($meta !== [] && ! isset($meta[$oid])) {
                throw ValidationException::withMessages(['outlet_ids' => 'Outlet #'.$oid.' tidak ditemukan/nonaktif di tenant ini.']);
            }
        }
        $quote = $this->quote($tenant, $plan->product_slug, $plan->slug, $cycle, $outletIds);
        $isChange = $current !== null;
        $oldPlanSlug = $current?->plan?->slug;
        $oldPrice = (int) ($current?->plan?->price_monthly ?? 0);

        $result = DB::connection('central')->transaction(function () use ($tenant, $plan, $cycle, $outletIds, $meta, $quote, $current, $isChange, $actorId, $startTrial) {
            $previousCount = ProductSubscription::where('tenant_id', $tenant->getKey())
                ->where('product_slug', $plan->product_slug)->count();
            if ($current) {
                $current->update(['status' => 'cancelled', 'cancelled_at' => now()]);
                ProductBranchSeat::where('product_subscription_id', $current->getKey())
                    ->where('status', 'active')
                    ->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            }

            $isTrial = $startTrial && ! $isChange && $previousCount === 0 && (int) $plan->trial_days > 0;
            $sub = ProductSubscription::create([
                'tenant_id' => $tenant->getKey(), 'product_slug' => $plan->product_slug,
                'product_plan_id' => $plan->getKey(), 'billing_cycle' => $cycle,
                'status' => $isTrial ? 'trial' : 'active',
                'trial_ends_at' => $isTrial ? now()->addDays((int) $plan->trial_days) : null,
                'current_period_ends_at' => $isTrial ? null : $this->periodEnds($cycle),
                'auto_renew' => true,
            ]);

            $seats = collect();
            foreach ($outletIds as $index => $outletId) {
                $included = $index < (int) $plan->included_outlets;
                $m = $meta[$outletId] ?? ['name' => null, 'code' => null];
                $seats->push(ProductBranchSeat::create([
                    'tenant_id' => $tenant->getKey(), 'product_slug' => $plan->product_slug,
                    'product_subscription_id' => $sub->getKey(), 'outlet_id' => $outletId,
                    'outlet_name' => $m['name'], 'outlet_code' => $m['code'], 'status' => 'active',
                    'is_included' => $included,
                    'unit_price' => $included ? 0 : $this->extraOutletPriceFor($plan, $cycle),
                    'activated_at' => now(),
                ]));
            }

            $product = Product::where('slug', $plan->product_slug)->first();
            if ($product) {
                TenantProductEntitlement::updateOrCreate(
                    ['tenant_id' => $tenant->getKey(), 'product_id' => $product->getKey()],
                    ['status' => 'enabled', 'source' => 'product_plan', 'activated_at' => now(), 'expires_at' => null]
                );
            }

            $invoice = null;
            $creditNote = null;
            if (! $isTrial && $quote['total'] > 0) {
                $anchor = $this->anchorSubscription($tenant);
                if ($anchor) {
                    $invoice = $this->billing->createInvoice(
                        $anchor, (int) $quote['total'], 7, null, 0,
                        'Langganan aplikasi '.$plan->name.' ('.$cycle.')'.($isChange ? ' — ganti plan' : ''),
                        'manual', $actorId, null, 'product_subscription'
                    );
                    foreach ($quote['lines'] as $line) {
                        ProductInvoiceItem::create([
                            'subscription_invoice_id' => $invoice->getKey(), 'tenant_id' => $tenant->getKey(),
                            'product_slug' => $plan->product_slug, 'item_type' => $line['item_type'],
                            'description' => $line['description'], 'quantity' => max(0, (int) $line['quantity']),
                            'unit_price' => (int) $line['unit_price'], 'amount' => (int) $line['amount'],
                            'metadata' => ['plan_slug' => $plan->slug, 'billing_cycle' => $cycle],
                        ]);
                    }
                    $sub->update(['last_invoice_at' => now()]);
                }
            } elseif (! $isTrial && $quote['credit_remaining'] > 0) {
                $creditNote = BillingCreditNote::create([
                    'tenant_id' => $tenant->getKey(),
                    'number' => 'CN-'.now()->format('Ymd').'-'.strtoupper(\Illuminate\Support\Str::random(6)),
                    'amount' => (int) $quote['credit_remaining'],
                    'reason' => 'Kredit prorasi lebih besar dari tagihan plan '.$plan->name.'.',
                    'status' => 'issued', 'issued_by_saas_user_id' => $actorId,
                ]);
            }

            SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(), 'saas_user_id' => $actorId,
                'action' => $isChange ? 'product_plan.changed' : 'product_plan.subscribed',
                'detail' => ($isChange ? 'Ganti' : 'Berlangganan').' aplikasi '.$plan->product_slug.' plan '.$plan->name
                    .' ('.$cycle.', '.count($outletIds).' outlet, status '.$sub->status.', total Rp'.number_format((int) $quote['total']).').',
            ]);

            return [
                'subscription' => $sub->fresh(['plan', 'seats']), 'seats' => $seats,
                'quote' => $quote, 'invoice' => $invoice, 'credit_note' => $creditNote,
            ];
        });

        $newPrice = (int) $plan->price_monthly;
        $event = $isChange && $newPrice < $oldPrice ? 'plan.downgraded' : 'plan.upgraded';
        try {
            app(PlanAlertService::class)->dispatchPlanChange($tenant, $event, [
                'product_slug' => $plan->product_slug,
                'plan_slug' => $plan->slug,
                'plan_name' => $plan->name,
                'billing_cycle' => $cycle,
                'from_plan' => $oldPlanSlug,
                'from_plan_price' => $oldPrice,
                'to_plan_price' => $newPrice,
                'status' => $result['subscription']->status,
                'invoice_number' => $result['invoice']?->number,
            ]);
        } catch (\Throwable) {
        }

        return $result;
    }

    public function changePlan(Tenant $tenant, string $productSlug, string $planSlug, string $cycle = 'monthly', ?array $outletIds = null, ?int $actorId = null): array
    {
        $current = $this->activeSubscription($tenant, $productSlug);
        if (! $current) {
            throw ValidationException::withMessages(['product_slug' => 'Belum ada langganan aplikasi aktif untuk diubah.']);
        }
        $plan = $this->productPlan($productSlug, $planSlug);
        $seatCount = $outletIds !== null
            ? count(array_unique(array_map('intval', $outletIds)))
            : $current->activeSeats()->count();
        if ((int) $plan->included_outlets < $seatCount && (int) $plan->extra_outlet_price_monthly <= 0) {
            throw ValidationException::withMessages([
                'plan_slug' => 'Downgrade ditolak: '.$seatCount.' cabang aktif melebihi '.$plan->included_outlets.' outlet termasuk dan plan tujuan tidak mengizinkan outlet tambahan. Nonaktifkan cabang terlebih dahulu.',
            ]);
        }

        return $this->subscribe($tenant, $plan->product_slug, $plan->slug, $cycle, $outletIds, $actorId, false);
    }

    /**
     * Tambah cabang (branch seat) pada aplikasi yang sudah berlangganan.
     * Cabang di luar jatah termasuk akan ditagihkan (kecuali masih trial).
     *
     * @return array{seat:ProductBranchSeat, invoice:?SubscriptionInvoice, created:bool}
     */
    public function addBranch(Tenant $tenant, string $productSlug, int $outletId, ?int $actorId = null): array
    {
        $productSlug = strtolower(trim($productSlug));
        $current = $this->activeSubscription($tenant, $productSlug);
        if (! $current || ! $current->plan) {
            throw ValidationException::withMessages(['product_slug' => 'Berlangganan aplikasi terlebih dahulu sebelum menambah cabang.']);
        }
        $existing = ProductBranchSeat::where('product_subscription_id', $current->getKey())
            ->where('outlet_id', $outletId)->where('status', 'active')->first();
        if ($existing) {
            return ['seat' => $existing, 'invoice' => null, 'created' => false];
        }
        $meta = $this->outletMeta($tenant, [$outletId]);
        if ($meta === []) {
            throw ValidationException::withMessages(['outlet_id' => 'Cabang tidak ditemukan/nonaktif di tenant ini.']);
        }
        $plan = $current->plan;
        $activeCount = $current->activeSeats()->count();
        $included = $activeCount < (int) $plan->included_outlets;
        $unitPrice = $included ? 0 : $this->extraOutletPriceFor($plan, $current->billing_cycle);

        return DB::connection('central')->transaction(function () use ($tenant, $current, $plan, $productSlug, $outletId, $meta, $included, $unitPrice, $actorId) {
            $seat = ProductBranchSeat::create([
                'tenant_id' => $tenant->getKey(), 'product_slug' => $productSlug,
                'product_subscription_id' => $current->getKey(), 'outlet_id' => $outletId,
                'outlet_name' => $meta[$outletId]['name'] ?? null, 'outlet_code' => $meta[$outletId]['code'] ?? null,
                'status' => 'active', 'is_included' => $included, 'unit_price' => $unitPrice,
                'activated_at' => now(),
            ]);
            $invoice = null;
            if (! $included && $unitPrice > 0 && $current->status !== 'trial') {
                $anchor = $this->anchorSubscription($tenant);
                if ($anchor) {
                    $invoice = $this->billing->createInvoice(
                        $anchor, $unitPrice, 7, null, 0,
                        'Outlet tambahan aplikasi '.$plan->name.' (outlet #'.$outletId.')',
                        'manual', $actorId, null, 'product_branch'
                    );
                    ProductInvoiceItem::create([
                        'subscription_invoice_id' => $invoice->getKey(), 'tenant_id' => $tenant->getKey(),
                        'product_slug' => $productSlug, 'item_type' => 'branch_seat',
                        'description' => 'Outlet tambahan #'.$outletId.' ('.$plan->name.')',
                        'quantity' => 1, 'unit_price' => $unitPrice, 'amount' => $unitPrice,
                        'metadata' => ['outlet_id' => $outletId, 'billing_cycle' => $current->billing_cycle],
                    ]);
                }
            }
            SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(), 'saas_user_id' => $actorId,
                'action' => 'product_branch.added',
                'detail' => 'Cabang #'.$outletId.' ditambahkan ke aplikasi '.$productSlug.' ('.($included ? 'termasuk' : 'berbayar Rp'.number_format($unitPrice)).').',
            ]);

            return ['seat' => $seat, 'invoice' => $invoice, 'created' => true];
        });
    }

    public function removeBranch(Tenant $tenant, string $productSlug, int $outletId, ?int $actorId = null): ProductBranchSeat
    {
        $current = $this->activeSubscription($tenant, $productSlug);
        if (! $current) {
            throw ValidationException::withMessages(['product_slug' => 'Tidak ada langganan aktif untuk aplikasi ini.']);
        }
        $seat = ProductBranchSeat::where('product_subscription_id', $current->getKey())
            ->where('outlet_id', $outletId)->where('status', 'active')->first();
        if (! $seat) {
            throw ValidationException::withMessages(['outlet_id' => 'Cabang tidak terdaftar pada langganan aplikasi ini.']);
        }
        DB::connection('central')->transaction(function () use ($seat, $current, $productSlug, $outletId, $actorId) {
            $seat->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $this->rebalanceSeats($current);
            SaasAuditLog::create([
                'tenant_id' => $seat->tenant_id, 'saas_user_id' => $actorId,
                'action' => 'product_branch.removed',
                'detail' => 'Cabang #'.$outletId.' dilepas dari aplikasi '.$productSlug.'.',
            ]);
        });

        return $seat->fresh();
    }

    private function rebalanceSeats(ProductSubscription $sub): void
    {
        $plan = $sub->plan;
        if (! $plan) {
            return;
        }
        $seats = $sub->activeSeats()->orderBy('id')->get();
        foreach ($seats as $index => $seat) {
            $included = $index < (int) $plan->included_outlets;
            $seat->update([
                'is_included' => $included,
                'unit_price' => $included ? 0 : $this->extraOutletPriceFor($plan, $sub->billing_cycle),
            ]);
        }
    }

    public function cancel(Tenant $tenant, string $productSlug, ?int $actorId = null): ?ProductSubscription
    {
        $current = $this->activeSubscription($tenant, $productSlug);
        if (! $current) {
            return null;
        }
        $planSlug = $current->plan?->slug;
        $planName = $current->plan?->name;
        $cancelled = DB::connection('central')->transaction(function () use ($tenant, $current, $productSlug, $actorId) {
            $current->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            ProductBranchSeat::where('product_subscription_id', $current->getKey())
                ->where('status', 'active')->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $product = Product::where('slug', $productSlug)->first();
            if ($product) {
                TenantProductEntitlement::where('tenant_id', $tenant->getKey())
                    ->where('product_id', $product->getKey())->where('source', 'product_plan')
                    ->update(['status' => 'disabled']);
            }
            SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(), 'saas_user_id' => $actorId,
                'action' => 'product_plan.cancelled',
                'detail' => 'Langganan aplikasi '.$productSlug.' dibatalkan.',
            ]);

            return $current->fresh();
        });
        try {
            app(PlanAlertService::class)->dispatchPlanChange($tenant, 'plan.cancelled', [
                'product_slug' => $productSlug,
                'plan_slug' => $planSlug,
                'plan_name' => $planName,
                'from_plan' => $planSlug,
            ]);
        } catch (\Throwable) {
        }

        return $cancelled;
    }

    /**
     * Sinkronkan branch seat dengan outlet tenant. Hanya menambah seat gratis
     * dalam jatah included_outlets; outlet berlebih dilaporkan sebagai unseated
     * agar pemilik tenant memilih sendiri cabang berbayar.
     *
     * @return array{added:int, removed:int, unseated:list<int>}
     */
    public function syncOutletSeats(Tenant $tenant, ?string $productSlug = null, ?int $actorId = null): array
    {
        $summary = ['added' => 0, 'removed' => 0, 'unseated' => []];
        $subs = ProductSubscription::with('plan')->where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active', 'past_due'])
            ->when($productSlug, fn ($q) => $q->where('product_slug', $productSlug))
            ->orderByDesc('id')->get();
        $seen = [];
        foreach ($subs as $sub) {
            if (isset($seen[$sub->product_slug])) {
                continue;
            }
            $seen[$sub->product_slug] = true;
            if (! $sub->isUsable() || ! $sub->plan) {
                continue;
            }
            $outlets = $this->outletsForTenant($tenant, $sub->product_slug);
            $validIds = collect($outlets)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $activeSeats = $sub->activeSeats()->orderBy('id')->get();
            foreach ($activeSeats as $seat) {
                if (! in_array((int) $seat->outlet_id, $validIds, true)) {
                    $seat->update(['status' => 'cancelled', 'cancelled_at' => now()]);
                    $summary['removed']++;
                }
            }
            $seatedIds = $sub->activeSeats()->pluck('outlet_id')->map(fn ($v) => (int) $v)->all();
            $availableSlots = max(0, (int) $sub->plan->included_outlets - count($seatedIds));
            foreach ($outlets as $outlet) {
                $oid = (int) $outlet['id'];
                if (in_array($oid, $seatedIds, true)) {
                    continue;
                }
                if ($availableSlots > 0 && ! in_array($oid, $summary['unseated'], true)) {
                    ProductBranchSeat::create([
                        'tenant_id' => $tenant->getKey(), 'product_slug' => $sub->product_slug,
                        'product_subscription_id' => $sub->getKey(), 'outlet_id' => $oid,
                        'outlet_name' => $outlet['name'], 'outlet_code' => $outlet['code'],
                        'status' => 'active', 'is_included' => true, 'unit_price' => 0, 'activated_at' => now(),
                    ]);
                    $seatedIds[] = $oid;
                    $availableSlots--;
                    $summary['added']++;
                } else {
                    $summary['unseated'][] = $oid;
                }
            }
            $this->rebalanceSeats($sub);
        }
        if ($summary['added'] > 0 || $summary['removed'] > 0) {
            SaasAuditLog::create([
                'tenant_id' => $tenant->getKey(), 'saas_user_id' => $actorId,
                'action' => 'product_branch.synced',
                'detail' => 'Sinkron branch seat: +'.$summary['added'].' / -'.$summary['removed'].'.',
            ]);
        }

        return $summary;
    }

    public function recordUsage(Tenant $tenant, string $productSlug, string $metricKey, int $value, int $outletId = 0, ?Carbon $period = null): TenantUsageRecord
    {
        $period = ($period ?: now()->startOfMonth())->copy()->startOfDay();
        return $this->saveUsage($tenant, $productSlug, $metricKey, $value, $outletId, $period);
    }

    public function incrementUsage(Tenant $tenant, string $productSlug, string $metricKey, int $by = 1, int $outletId = 0, ?Carbon $period = null): TenantUsageRecord
    {
        $period = ($period ?: now()->startOfMonth())->copy()->startOfDay();
        $row = $this->findUsage($tenant, $productSlug, $metricKey, $outletId, $period);

        return $this->saveUsage($tenant, $productSlug, $metricKey, (int) ($row?->value ?? 0) + $by, $outletId, $period);
    }

    private function findUsage(Tenant $tenant, string $productSlug, string $metricKey, int $outletId, Carbon $period): ?TenantUsageRecord
    {
        return TenantUsageRecord::where('tenant_id', $tenant->getKey())
            ->where('product_slug', $productSlug)
            ->where('outlet_id', $outletId)
            ->where('metric_key', $metricKey)
            ->whereDate('period', $period->toDateString())
            ->first();
    }

    private function saveUsage(Tenant $tenant, string $productSlug, string $metricKey, int $value, int $outletId, Carbon $period): TenantUsageRecord
    {
        $row = $this->findUsage($tenant, $productSlug, $metricKey, $outletId, $period);
        if (! $row) {
            $row = new TenantUsageRecord([
                'tenant_id' => $tenant->getKey(), 'product_slug' => $productSlug,
                'outlet_id' => $outletId, 'metric_key' => $metricKey, 'period' => $period->toDateString(),
            ]);
        }
        $row->value = $value;
        $row->save();

        return $row;
    }

    /** Ringkasan pemakaian per aplikasi untuk UI/API. */
    public function usageSummary(Tenant $tenant, ?string $productSlug = null): array
    {
        $subs = ProductSubscription::with(['plan', 'activeSeats'])
            ->where('tenant_id', $tenant->getKey())
            ->whereIn('status', ['trial', 'active', 'past_due'])
            ->when($productSlug, fn ($q) => $q->where('product_slug', $productSlug))
            ->orderByDesc('id')->get();
        $seen = [];
        $rows = [];
        foreach ($subs as $sub) {
            if (isset($seen[$sub->product_slug]) || ! $sub->isUsable()) {
                continue;
            }
            $seen[$sub->product_slug] = true;
            $plan = $sub->plan;
            $seats = $sub->activeSeats;
            $included = $plan ? (int) $plan->included_outlets : 0;
            $extra = max(0, $seats->count() - $included);
            $extraUnit = $plan ? $this->extraOutletPriceFor($plan, $sub->billing_cycle) : 0;
            $rows[] = [
                'product_slug' => $sub->product_slug,
                'plan_slug' => $plan?->slug,
                'plan_name' => $plan?->name,
                'status' => $sub->status,
                'billing_cycle' => $sub->billing_cycle,
                'trial_ends_at' => $sub->trial_ends_at?->toDateString(),
                'current_period_ends_at' => $sub->current_period_ends_at?->toDateString(),
                'included_outlets' => $included,
                'active_branches' => $seats->count(),
                'extra_branches' => $extra,
                'branch_price' => $extraUnit,
                'estimated_period_total' => $plan ? $this->priceFor($plan, $sub->billing_cycle) + $extra * $extraUnit : 0,
                'scheduled_plan' => $sub->scheduled_plan_id ? [
                    'plan_id' => $sub->scheduled_plan_id,
                    'plan_slug' => ProductPlan::find($sub->scheduled_plan_id)?->slug,
                    'billing_cycle' => $sub->scheduled_billing_cycle,
                    'effective_at' => $sub->scheduled_at?->toIso8601String(),
                ] : null,
                'quota' => $this->quotaSummary($tenant, $sub->product_slug),
                'seats' => $seats->map(fn ($s) => [
                    'outlet_id' => (int) $s->outlet_id, 'outlet_name' => $s->outlet_name,
                    'outlet_code' => $s->outlet_code, 'is_included' => (bool) $s->is_included,
                    'status' => $s->status, 'unit_price' => (int) $s->unit_price,
                ])->values()->all(),
                'usage' => TenantUsageRecord::where('tenant_id', $tenant->getKey())
                    ->where('product_slug', $sub->product_slug)
                    ->whereDate('period', now()->startOfMonth()->toDateString())
                    ->get()->map(fn ($u) => ['metric_key' => $u->metric_key, 'value' => (int) $u->value, 'outlet_id' => (int) $u->outlet_id])->all(),
            ];
        }

        return $rows;
    }

    /**
     * Ringkasan kuota aplikasi (transaksi, storage, API) + estimasi overage.
     * Sumber transaksi POS Retail: orders bulan berjalan (tenant DB) atau
     * usage record; aplikasi lain memakai tenant_usage_records.
     */
    public function quotaSummary(Tenant $tenant, string $productSlug): array
    {
        $productSlug = strtolower(trim($productSlug));
        $sub = $this->activeSubscription($tenant, $productSlug);
        $period = now()->startOfMonth()->toDateString();
        if (! $sub || ! $sub->plan) {
            return ['product_slug' => $productSlug, 'plan_slug' => null, 'plan_name' => null,
                'status' => null, 'period' => $period, 'soft_limit_percent' => 80, 'metrics' => [],
                'estimated_overage_total' => 0, 'active_branches' => 0, 'included_outlets' => 0];
        }
        $plan = $sub->plan;
        $records = TenantUsageRecord::where('tenant_id', $tenant->getKey())
            ->where('product_slug', $productSlug)
            ->whereDate('period', now()->startOfMonth()->toDateString())->get();
        $sum = fn (string $key) => (int) $records->where('metric_key', $key)->sum('value');
        $transactions = $sum('transactions');
        if ($productSlug === 'pos-retail') {
            try {
                $orders = (int) $this->onTenantDb($tenant, fn () => DB::connection('tenant')->table('orders')
                    ->whereYear('created_at', now()->year)->whereMonth('created_at', now()->month)->count());
                $transactions = max($transactions, $orders);
            } catch (\Throwable) {
            }
        }
        $soft = (int) ($plan->soft_limit_percent ?: 80);
        $spendCap = $plan->max_overage_amount !== null ? (int) $plan->max_overage_amount : null;
        $branchCount = $sub->activeSeats()->count();
        $metrics = [];
        $add = function (string $key, string $label, int $used, ?int $limit, int $overagePrice = 0, string $unit = '') use (&$metrics, $soft) {
            $status = 'ok';
            $percent = null;
            $overageUnits = 0;
            if ($limit === null) {
                $status = 'unlimited';
            } else {
                $percent = $limit > 0 ? round($used / $limit * 100, 1) : ($used > 0 ? 100.0 : 0.0);
                $status = $used >= $limit ? 'hard' : ($percent >= $soft ? 'soft' : 'ok');
                $overageUnits = max(0, $used - $limit);
            }
            $metrics[] = [
                'metric_key' => $key, 'label' => $label, 'unit' => $unit,
                'used' => $used, 'limit' => $limit, 'percent' => $percent,
                'status' => $status, 'overage_units' => $overageUnits,
                'overage_price' => $overagePrice,
                'overage_estimate' => $overageUnits * $overagePrice,
            ];
        };
        $add('transactions', 'Transaksi bulan ini', $transactions, $plan->max_transactions_monthly === null ? null : (int) $plan->max_transactions_monthly, (int) $plan->overage_transaction_price);
        $add('storage_mb', 'Storage (MB)', $sum('storage_mb'), $plan->max_storage_mb === null ? null : (int) $plan->max_storage_mb);
        $add('api_calls', 'API call', $sum('api_calls'), $plan->api_quota_monthly === null ? null : (int) $plan->api_quota_monthly);
        $estimatedOverage = (int) array_sum(array_column($metrics, 'overage_estimate'));

        return [
            'product_slug' => $productSlug, 'plan_slug' => $plan->slug, 'plan_name' => $plan->name,
            'status' => $sub->status, 'period' => $period, 'soft_limit_percent' => $soft,
            'metrics' => $metrics,
            'estimated_overage_total' => $estimatedOverage,
            'overage_price_per_transaction' => (int) $plan->overage_transaction_price,
            'spend_cap' => $spendCap,
            'spend_cap_reached' => $spendCap !== null && $spendCap > 0 && $estimatedOverage >= $spendCap,
            'active_branches' => $branchCount, 'included_outlets' => (int) $plan->included_outlets,
        ];
    }

    /** Jadwalkan perubahan plan aplikasi pada periode mendatang. */
    public function scheduledChange(Tenant $tenant, string $productSlug, string $planSlug, string $cycle, \DateTimeInterface $effectiveAt, ?int $actorId = null): ProductSubscription
    {
        $current = $this->activeSubscription($tenant, $productSlug);
        if (! $current) {
            throw ValidationException::withMessages(['product_slug' => 'Belum ada langganan aplikasi aktif untuk dijadwalkan.']);
        }
        $plan = $this->productPlan($productSlug, $planSlug);
        $cycle = $this->normalizeCycle($cycle);
        $effective = Carbon::parse($effectiveAt);
        if ($effective->isPast()) {
            throw ValidationException::withMessages(['effective_at' => 'Waktu efektif harus di masa depan.']);
        }
        if ((int) $plan->getKey() === (int) $current->product_plan_id && $cycle === $current->billing_cycle) {
            throw ValidationException::withMessages(['plan_slug' => 'Plan dan siklus tujuan sama dengan langganan aktif.']);
        }
        $current->update([
            'scheduled_plan_id' => $plan->getKey(),
            'scheduled_billing_cycle' => $cycle,
            'scheduled_at' => $effective,
        ]);
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(), 'saas_user_id' => $actorId,
            'action' => 'product_plan.scheduled',
            'detail' => 'Jadwal ganti '.$current->product_slug.' ke '.$plan->name.' ('.$cycle.') pada '.$effective->toDateTimeString().'.',
        ]);

        return $current->fresh('plan');
    }

    public function cancelScheduledChange(Tenant $tenant, string $productSlug, ?int $actorId = null): ?ProductSubscription
    {
        $current = $this->activeSubscription($tenant, $productSlug);
        if (! $current) {
            return null;
        }
        $current->update(['scheduled_plan_id' => null, 'scheduled_billing_cycle' => null, 'scheduled_at' => null]);
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(), 'saas_user_id' => $actorId,
            'action' => 'product_plan.schedule_cancelled',
            'detail' => 'Jadwal ganti plan aplikasi '.$current->product_slug.' dibatalkan.',
        ]);

        return $current->fresh();
    }

    public function processLifecycle(): array
    {
        $stats = ['product_scheduled_applied' => 0, 'product_trial_expired' => 0, 'product_past_due' => 0, 'product_expired' => 0, 'product_recurring_invoices' => 0];
        foreach (ProductSubscription::with(['scheduledPlan'])->whereIn('status', ['trial', 'active', 'past_due'])
            ->whereNotNull('scheduled_plan_id')->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())->orderBy('id')->get() as $sub) {
            $tenant = Tenant::find($sub->tenant_id);
            $plan = $sub->scheduledPlan;
            if (! $tenant || ! $plan) {
                continue;
            }
            try {
                $this->changePlan($tenant, $sub->product_slug, $plan->slug, $sub->scheduled_billing_cycle ?: 'monthly', null, null);
                $stats['product_scheduled_applied']++;
            } catch (\Throwable $e) {
                SaasAuditLog::create([
                    'tenant_id' => $sub->tenant_id, 'action' => 'product_plan.scheduled_failed',
                    'detail' => 'Gagal menerapkan jadwal '.$sub->product_slug.': '.$e->getMessage(),
                ]);
            }
        }
        foreach (ProductSubscription::with('plan')->where('status', 'trial')
            ->whereNotNull('trial_ends_at')->where('trial_ends_at', '<', now())->get() as $sub) {
            $sub->update(['status' => 'expired']);
            $this->disableEntitlement($sub);
            SaasAuditLog::create(['tenant_id' => $sub->tenant_id, 'action' => 'product_plan.trial_expired', 'detail' => 'Trial aplikasi '.$sub->product_slug.' berakhir.']);
            $stats['product_trial_expired']++;
        }
        foreach (ProductSubscription::with('plan')->where('status', 'active')
            ->whereNotNull('current_period_ends_at')->where('current_period_ends_at', '<', now())->get() as $sub) {
            $grace = (int) ($sub->plan?->grace_days ?? 7);
            $sub->update(['status' => 'past_due', 'grace_ends_at' => now()->addDays($grace)]);
            SaasAuditLog::create(['tenant_id' => $sub->tenant_id, 'action' => 'product_plan.past_due', 'detail' => 'Langganan aplikasi '.$sub->product_slug.' menunggu pembayaran (grace '.$grace.' hari).']);
            $stats['product_past_due']++;
        }
        foreach (ProductSubscription::where('status', 'past_due')
            ->whereNotNull('grace_ends_at')->where('grace_ends_at', '<', now())->get() as $sub) {
            $sub->update(['status' => 'expired']);
            $this->disableEntitlement($sub);
            SaasAuditLog::create(['tenant_id' => $sub->tenant_id, 'action' => 'product_plan.expired', 'detail' => 'Langganan aplikasi '.$sub->product_slug.' kedaluwarsa.']);
            $stats['product_expired']++;
        }
        foreach (ProductSubscription::with('plan')->where('status', 'active')->where('auto_renew', true)
            ->whereNotNull('current_period_ends_at')
            ->whereBetween('current_period_ends_at', [now(), now()->addDays(3)])->get() as $sub) {
            $plan = $sub->plan;
            if (! $plan) {
                continue;
            }
            $periodKey = 'product:'.$sub->getKey().':'.$sub->current_period_ends_at->format('Y-m-d').':'.$sub->billing_cycle;
            if (SubscriptionInvoice::where('period_key', $periodKey)->exists()) {
                continue;
            }
            $anchor = $this->anchorSubscription(Tenant::find($sub->tenant_id));
            if (! $anchor) {
                continue;
            }
            $seats = $sub->activeSeats;
            $extra = max(0, $seats->count() - (int) $plan->included_outlets);
            $base = $this->priceFor($plan, $sub->billing_cycle);
            $extraUnit = $this->extraOutletPriceFor($plan, $sub->billing_cycle);
            $tenant = Tenant::find($sub->tenant_id);
            $overage = $tenant ? $this->overageForInvoice($tenant, $sub, $plan) : ['units' => 0, 'price' => 0, 'amount' => 0, 'period' => now()->format('Y-m'), 'raw_estimate' => 0, 'spend_cap' => null];
            $total = $base + $extra * $extraUnit + (int) $overage['amount'];
            if ($total <= 0) {
                continue;
            }
            $invoice = $this->billing->createInvoice(
                $anchor, $total, 7, null, 0,
                'Perpanjangan aplikasi '.$plan->name.' ('.$sub->billing_cycle.') s.d. '.$sub->current_period_ends_at->toDateString(),
                'manual', null, $periodKey, 'product_renewal'
            );
            ProductInvoiceItem::create([
                'subscription_invoice_id' => $invoice->getKey(), 'tenant_id' => $sub->tenant_id,
                'product_slug' => $sub->product_slug, 'item_type' => 'app_base',
                'description' => 'Perpanjangan '.$plan->name.' ('.$sub->billing_cycle.')',
                'quantity' => 1, 'unit_price' => $base, 'amount' => $base,
                'metadata' => ['product_subscription_id' => $sub->getKey()],
            ]);
            if ($extra > 0) {
                ProductInvoiceItem::create([
                    'subscription_invoice_id' => $invoice->getKey(), 'tenant_id' => $sub->tenant_id,
                    'product_slug' => $sub->product_slug, 'item_type' => 'branch_seat',
                    'description' => 'Outlet tambahan '.$sub->product_slug.' x'.$extra,
                    'quantity' => $extra, 'unit_price' => $extraUnit, 'amount' => $extra * $extraUnit,
                    'metadata' => ['product_subscription_id' => $sub->getKey()],
                ]);
            }
            if ((int) $overage['amount'] > 0) {
                ProductInvoiceItem::create([
                    'subscription_invoice_id' => $invoice->getKey(), 'tenant_id' => $sub->tenant_id,
                    'product_slug' => $sub->product_slug, 'item_type' => 'overage',
                    'description' => 'Overage transaksi '.$sub->product_slug.' periode '.$overage['period'].' x'.$overage['units'],
                    'quantity' => (int) $overage['units'], 'unit_price' => (int) $overage['price'], 'amount' => (int) $overage['amount'],
                    'metadata' => ['product_subscription_id' => $sub->getKey()] + $overage,
                ]);
            }
            $sub->update(['last_invoice_at' => now()]);
            $stats['product_recurring_invoices']++;
        }

        return $stats;
    }

    /**
     * Hitung tagihan overage transaksi bulan berjalan yang akan masuk ke
     * invoice perpanjangan (dibatasi spend cap bila dikonfigurasi).
     *
     * @return array{units:int,price:int,amount:int,period:string,raw_estimate:int,spend_cap:?int}
     */
    public function overageForInvoice(Tenant $tenant, ProductSubscription $sub, ?ProductPlan $plan = null): array
    {
        $plan ??= $sub->plan;
        $units = 0;
        $price = (int) ($plan?->overage_transaction_price ?? 0);
        $spendCap = $plan?->max_overage_amount !== null ? (int) $plan->max_overage_amount : null;
        $period = now()->format('Y-m');
        if ($plan && $price > 0) {
            try {
                $summary = $this->quotaSummary($tenant, $sub->product_slug);
                $metric = collect($summary['metrics'] ?? [])->firstWhere('metric_key', 'transactions');
                $units = (int) ($metric['overage_units'] ?? 0);
                $price = (int) ($metric['overage_price'] ?? $price);
                if ($units > 0 && $price > 0) {
                    $raw = $units * $price;
                    $amount = ($spendCap !== null && $spendCap > 0) ? min($raw, $spendCap) : $raw;

                    return [
                        'units' => $units, 'price' => $price, 'amount' => $amount,
                        'period' => (string) ($summary['period'] ?? $period),
                        'raw_estimate' => $raw, 'spend_cap' => $spendCap,
                    ];
                }
            } catch (\Throwable) {
            }
        }

        return ['units' => 0, 'price' => $price, 'amount' => 0, 'period' => $period, 'raw_estimate' => 0, 'spend_cap' => $spendCap];
    }

    /**
     * Pembelian add-on / top-up kuota mandiri oleh tenant (dibayar dari saldo
     * prepaid wallet; saldo kurang = ditolak sebelum invoice dibuat).
     *
     * @return array{addon:TenantAddon,invoice:?SubscriptionInvoice,price:int,expires_at:Carbon}
     */
    public function purchaseAddon(Tenant $tenant, string $addonCode, string $cycle = 'monthly', ?int $actorId = null): array
    {
        $addon = PlanAddon::where('code', trim($addonCode))->where('active', true)->first();
        if (! $addon) {
            throw ValidationException::withMessages(['addon_code' => 'Add-on tidak ditemukan/nonaktif.']);
        }
        $cycle = in_array($cycle, self::CYCLES, true) ? $cycle : 'monthly';
        if ($addon->product_slug) {
            $product = Product::where('slug', $addon->product_slug)->first();
            $entitled = $product && TenantProductEntitlement::where('tenant_id', $tenant->getKey())
                ->where('product_id', $product->getKey())->where('status', 'enabled')->exists();
            if (! $entitled) {
                throw ValidationException::withMessages(['addon_code' => 'Aplikasi '.$addon->product_slug.' belum aktif untuk tenant ini.']);
            }
        }
        $price = (int) match ($cycle) {
            'yearly' => $addon->price_yearly,
            'quarterly' => $addon->price_quarterly,
            default => $addon->price_monthly,
        };
        if ($price > 0) {
            $balance = app(WalletService::class)->balance($tenant);
            if ($balance < $price) {
                throw ValidationException::withMessages([
                    'addon_code' => 'Saldo wallet tidak cukup (Rp'.number_format($balance).'). Top-up wallet minimal Rp'.number_format($price).' untuk membeli add-on ini.',
                ]);
            }
        }
        $existing = TenantAddon::where('tenant_id', $tenant->getKey())->where('addon_id', $addon->getKey())->first();
        $baseDate = ($existing && $existing->isActive() && $existing->expires_at && $existing->expires_at->isFuture())
            ? $existing->expires_at->copy() : now();
        $expiresAt = match ($cycle) {
            'yearly' => $baseDate->copy()->addYear(),
            'quarterly' => $baseDate->copy()->addMonths(3),
            default => $baseDate->copy()->addMonth(),
        };

        $invoice = null;
        if ($price > 0) {
            $anchor = $this->anchorSubscription($tenant);
            if (! $anchor) {
                throw ValidationException::withMessages(['addon_code' => 'Belum ada langganan aktif untuk menagih add-on.']);
            }
            $invoice = $this->billing->createInvoice(
                $anchor, $price, 7, null, 0,
                'Add-on '.$addon->name.' ('.$cycle.')', 'manual', $actorId, null, 'addon_purchase'
            );
            ProductInvoiceItem::create([
                'subscription_invoice_id' => $invoice->getKey(), 'tenant_id' => $tenant->getKey(),
                'product_slug' => $addon->product_slug ?: 'saas-core', 'item_type' => 'addon',
                'description' => 'Add-on/Top-up '.$addon->name.' ('.$cycle.')',
                'quantity' => 1, 'unit_price' => $price, 'amount' => $price,
                'metadata' => [
                    'addon_code' => $addon->code, 'feature_key' => $addon->feature_key,
                    'limit_value' => $addon->limit_value, 'billing_cycle' => $cycle,
                    'expires_at' => $expiresAt->toIso8601String(),
                ],
            ]);
            $invoice = $invoice->fresh();
            if ($invoice && $invoice->status !== 'paid') {
                // Saldo dicek di atas; bila gagal auto-pay jangan aktifkan add-on.
                throw ValidationException::withMessages(['addon_code' => 'Invoice '.$invoice->number.' belum lunas. Selesaikan pembayaran lalu hubungi admin.']);
            }
        }
        $tenantAddon = TenantAddon::updateOrCreate(
            ['tenant_id' => $tenant->getKey(), 'addon_id' => $addon->getKey()],
            [
                'status' => 'active', 'price' => $price ?: (int) $addon->price_monthly,
                'activated_at' => $existing?->activated_at ?: now(), 'expires_at' => $expiresAt,
            ]
        );
        SaasAuditLog::create([
            'tenant_id' => $tenant->getKey(), 'saas_user_id' => $actorId,
            'action' => 'tenant.addon_purchased',
            'detail' => 'Add-on '.$addon->name.' ('.$cycle.') aktif sampai '.$expiresAt->toDateString()
                .($invoice ? ', invoice '.$invoice->number.' lunas dari wallet.' : '.'),
        ]);

        return ['addon' => $tenantAddon->load('addon'), 'invoice' => $invoice, 'price' => $price, 'expires_at' => $expiresAt];
    }

    private function disableEntitlement(ProductSubscription $sub): void
    {
        $product = Product::where('slug', $sub->product_slug)->first();
        if (! $product) {
            return;
        }
        $otherActive = ProductSubscription::where('tenant_id', $sub->tenant_id)
            ->where('product_slug', $sub->product_slug)->whereIn('status', ['trial', 'active', 'past_due'])
            ->where('id', '!=', $sub->getKey())->exists();
        if ($otherActive) {
            return;
        }
        TenantProductEntitlement::where('tenant_id', $sub->tenant_id)
            ->where('product_id', $product->getKey())->where('source', 'product_plan')
            ->update(['status' => 'disabled']);
    }
}
