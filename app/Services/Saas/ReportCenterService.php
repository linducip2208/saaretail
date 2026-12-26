<?php

namespace App\Services\Saas;

use App\Models\Saas\CompanyWebhook;
use App\Models\Saas\FinancialEntry;
use App\Models\Saas\LicenseDevice;
use App\Models\Saas\Plan;
use App\Models\Saas\Product;
use App\Models\Saas\ProductAudit;
use App\Models\Saas\ProductLicense;
use App\Models\Saas\ProductSubscription;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\ProductTenantProvisioningJob;
use App\Models\Saas\SaasAuditLog;
use App\Models\Saas\Subscription;
use App\Models\Saas\SubscriptionInvoice;
use App\Models\Saas\SubscriptionPayment;
use App\Models\Saas\Tenant;
use App\Models\Saas\TenantProvisioningJob;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Report Center: laporan platform & company, dengan sumber data yang sama
 * untuk tampilan, PDF, XLSX, CSV, dan browser print.
 */
class ReportCenterService
{
    public function __construct(private FinancialReportService $financial) {}

    public const PLATFORM_REPORTS = [
        'executive' => 'Executive Dashboard',
        'companies' => 'Company Register',
        'products' => 'Product Register',
        'product_tenants' => 'Product Tenant Register',
        'subscriptions' => 'Subscription Register',
        'renewals' => 'Renewal Forecast',
        'invoices' => 'Invoice Register',
        'payments' => 'Payment Collection',
        'reconciliation' => 'Payment Reconciliation',
        'refunds' => 'Refund Report',
        'revenue_by_product' => 'Revenue by Product',
        'revenue_by_company' => 'Revenue by Company',
        'licenses' => 'License Report',
        'devices' => 'Device Activation Report',
        'provisioning' => 'Provisioning Report',
        'tenant_health' => 'Tenant Health Report',
        'integration_health' => 'Integration Health Report',
        'audit_activity' => 'Audit Activity Report',
        'plan_adoption' => 'Plan Adoption Report',
        'plan_quota_pressure' => 'Plan Quota Pressure',
        'mrr_by_plan' => 'MRR by Plan',
    ];

    public const COMPANY_REPORTS = [
        'consolidated_sales' => 'Consolidated Sales Report',
        'consolidated_expense' => 'Consolidated Expense Report',
        'consolidated_profit_loss' => 'Consolidated Profit and Loss',
        'sales_by_product' => 'Sales by Product',
        'sales_by_outlet' => 'Sales by Outlet',
        'expense_by_product' => 'Expense by Product',
        'expense_by_outlet' => 'Expense by Outlet',
        'product_performance' => 'Product Performance',
        'outlet_performance' => 'Outlet Performance',
        'branch_performance' => 'Branch Performance',
        'purchase_summary' => 'Purchase Summary',
        'cash_flow' => 'Cash Flow Report',
        'tax_summary' => 'Tax Summary',
        'tax_detail' => 'Tax Detail (Per Event)',
        'payment_report' => 'Payment Collection Report',
        'reconciliation' => 'Financial Reconciliation Report',
        'stock_balance' => 'Stock Balance Report',
        'stock_card' => 'Stock Card Report',
        'stock_movement' => 'Stock Movement Report',
        'stock_transfer' => 'Stock Transfer Report',
        'stock_adjustment' => 'Stock Adjustment Report',
        'stock_opname' => 'Stock Opname Report',
        'low_stock' => 'Low Stock Report',
        'stock_valuation' => 'Stock Valuation Report',
        'expired_stock' => 'Expired Stock Report',
        'batch_report' => 'Batch / Lot Report',
        'warehouse_report' => 'Warehouse Report',
        'branch_stock_comparison' => 'Branch Stock Comparison',
        'data_completeness' => 'Data Completeness Report',
    ];

    private function make(string $key, string $title, array $columns, array $rows, array $numericColumns = [], array $meta = [], string $orientation = 'landscape'): array
    {
        return [
            'key' => $key, 'title' => $title, 'columns' => $columns, 'rows' => $rows,
            'numeric_columns' => $numericColumns, 'meta' => array_merge([
                'generated_at' => now()->toIso8601String(),
                'currency' => 'IDR',
            ], $meta),
            'orientation' => $orientation,
        ];
    }

    public function platformReport(string $key, Request $request): array
    {
        $from = $request->input('from') ? Carbon::parse($request->input('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->input('to') ? Carbon::parse($request->input('to'))->endOfDay() : now()->endOfDay();
        $meta = ['from' => $from->toDateString(), 'to' => $to->toDateString()];

        return match ($key) {
            'executive' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Metrik', 'Nilai'], [
                ['Total Company', Tenant::count()],
                ['Company Active', Tenant::where('status', 'active')->count()],
                ['Total Produk', Product::count()],
                ['Produk POS Tenant', Product::where('is_tenant_product', true)->where('is_platform', false)->where('is_related_repository', false)->count()],
                ['Product Tenant', ProductTenant::count()],
                ['Product Tenant Active', ProductTenant::where('status', 'active')->count()],
                ['Subscription Active', Subscription::where('status', 'active')->count()],
                ['Subscription Trial', Subscription::where('status', 'trial')->count()],
                ['Invoice Paid (Rp)', (int) SubscriptionInvoice::where('status', 'paid')->whereBetween('paid_at', [$from, $to])->sum('amount')],
                ['Invoice Pending', SubscriptionInvoice::where('status', 'pending')->count()],
                ['Payment Verified', SubscriptionPayment::where('status', 'verified')->count()],
                ['Product Audits', ProductAudit::count()],
                ['License Active', ProductLicense::where('status', 'active')->count()],
            ], [1], $meta, 'portrait'),
            'companies' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Company', 'Slug', 'Status', 'Subscription', 'Plan', 'Created'], Tenant::with('activeSubscription.plan')->orderBy('company_name')->get()->map(fn ($t) => [$t->company_name, $t->slug, $t->status, $t->activeSubscription?->status, $t->activeSubscription?->plan?->name, $t->created_at?->toDateString()])->all(), [], $meta),
            'products' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Nama', 'Kode', 'Slug', 'Repo', 'Status', 'Dev', 'Produksi', 'Integrasi', 'Versi'], Product::orderBy('sort_order')->get()->map(fn ($p) => [$p->name, $p->product_code, $p->slug, $p->repository_url, $p->status, $p->development_status, $p->production_status, $p->integration_status, $p->version])->all(), [], $meta),
            'product_tenants' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Company', 'Produk', 'Product Tenant', 'Database', 'Status', 'Health', 'Provisioned'], ProductTenant::with(['tenant', 'product'])->orderBy('id')->get()->map(fn ($pt) => [$pt->tenant?->company_name, $pt->product?->name, $pt->slug, $pt->database_name, $pt->status, $pt->health_status, $pt->provisioned_at?->toDateString()])->all(), [], $meta),
            'subscriptions' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Company', 'Plan', 'Siklus', 'Status', 'Trial s.d.', 'Periode s.d.', 'Harga'], Subscription::with(['tenant', 'plan'])->orderBy('id')->get()->map(fn ($s) => [$s->tenant?->company_name, $s->plan?->name, $s->billing_cycle, $s->status, $s->trial_ends_at?->toDateString(), $s->current_period_ends_at?->toDateString(), (int) ($s->plan?->price_monthly ?? 0)])->all(), [6], $meta),
            'renewals' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Company', 'Plan', 'Status', 'Jatuh tempo', 'Hari lagi'], Subscription::with(['tenant', 'plan'])->whereIn('status', ['trial', 'active', 'past_due'])->where(function ($q) use ($to) {
                $q->whereBetween('trial_ends_at', [now(), $to])->orWhereBetween('current_period_ends_at', [now(), $to]);
            })->get()->map(fn ($s) => [$s->tenant?->company_name, $s->plan?->name, $s->status, ($s->current_period_ends_at ?? $s->trial_ends_at)?->toDateString(), (int) now()->diffInDays($s->current_period_ends_at ?? $s->trial_ends_at, false)])->all(), [4], $meta),
            'invoices' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Nomor', 'Company', 'Amount', 'Currency', 'Status', 'Due', 'Paid'], SubscriptionInvoice::with('subscription.tenant')->whereBetween('created_at', [$from, $to])->orderBy('id')->get()->map(fn ($i) => [$i->number, $i->subscription?->tenant?->company_name, (int) $i->amount, $i->currency ?? 'IDR', $i->status, $i->due_at?->toDateString(), $i->paid_at?->toDateString()])->all(), [2], $meta),
            'payments' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Invoice', 'Company', 'Provider', 'Amount', 'Refunded', 'Currency', 'Status', 'Verified'], SubscriptionPayment::with('invoice.subscription.tenant')->whereBetween('created_at', [$from, $to])->orderBy('id')->get()->map(fn ($p) => [$p->invoice?->number, $p->invoice?->subscription?->tenant?->company_name, $p->provider_code, (int) $p->amount, (int) $p->refunded_amount, $p->currency ?? 'IDR', $p->status, $p->verified_at?->toDateString()])->all(), [3, 4], $meta),
            'reconciliation' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Invoice', 'Company', 'Amount', 'Terbayar Verified', 'Refund', 'Status Rekonsiliasi'], SubscriptionInvoice::with(['subscription.tenant', 'payments'])->whereBetween('created_at', [$from, $to])->orderBy('id')->get()->map(function ($i) {
                $verified = (int) $i->payments->where('status', 'verified')->sum('amount');
                $refund = (int) $i->payments->sum('refunded_amount');
                $status = $i->status === 'paid' && $verified >= (int) $i->amount ? 'match' : ($i->status === 'pending' ? 'pending' : 'review');
                return [$i->number, $i->subscription?->tenant?->company_name, (int) $i->amount, $verified, $refund, $status];
            })->all(), [2, 3, 4], $meta),
            'refunds' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Nomor', 'Company', 'Amount', 'Alasan', 'Status', 'Tanggal'], \App\Models\Saas\BillingCreditNote::with('tenant')->whereBetween('created_at', [$from, $to])->orderBy('id')->get()->map(fn ($c) => [$c->number, $c->tenant?->company_name, (int) $c->amount, $c->reason, $c->status, $c->created_at?->toDateString()])->all(), [2], $meta),
            'revenue_by_product' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Produk', 'Currency', 'Gross Sales', 'Net Sales', 'Refunds', 'Entries'], FinancialEntry::whereBetween('occurred_on', [$from->toDateString(), $to->toDateString()])->get()->groupBy(fn ($e) => ($e->product_id ?? '0').'|'.$e->currency)->map(function ($g) {
                $product = Product::find($g->first()->product_id);
                $sum = fn ($t) => (float) $g->where('entry_type', $t)->sum('amount');
                return [$product?->name ?? 'Tidak diketahui', $g->first()->currency, $sum('gross_sales'), $sum('net_sales'), $sum('refunds'), $g->count()];
            })->values()->all(), [2, 3, 4, 5], $meta + ['note' => 'Sumber: financial_entries dari event POS; bukan revenue langganan platform.']),
            'revenue_by_company' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Company', 'Invoice Paid', 'Total Paid', 'Currency'], SubscriptionInvoice::with('subscription.tenant')->where('status', 'paid')->whereBetween('paid_at', [$from, $to])->get()->groupBy('subscription.tenant_id')->map(function ($g) {
                $tenant = $g->first()->subscription?->tenant;
                return [$tenant?->company_name, $g->count(), (int) $g->sum('amount'), $g->first()->currency ?? 'IDR'];
            })->values()->all(), [1, 2], $meta),
            'licenses' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Company', 'Produk', 'Status', 'Device', 'Expires', 'Revoked'], ProductLicense::with(['tenant', 'product', 'devices'])->orderBy('id')->get()->map(fn ($l) => [$l->tenant?->company_name, $l->product?->name, $l->status, $l->devices->whereNull('revoked_at')->count().'/'.$l->device_limit, $l->expires_at?->toDateString(), $l->revoked_at?->toDateString()])->all(), [], $meta),
            'devices' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Company', 'Produk', 'Device ID', 'Device', 'Platform', 'Last Seen', 'Status'], LicenseDevice::with('license.tenant', 'license.product')->orderBy('id')->get()->map(fn ($d) => [$d->license?->tenant?->company_name, $d->license?->product?->name, $d->device_id, $d->device_name, $d->platform, $d->last_seen_at?->toDateTimeString(), $d->revoked_at ? 'revoked' : 'active'])->all(), [], $meta),
            'provisioning' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Product Tenant', 'Company', 'Produk', 'Status', 'Attempts', 'Error', 'Finished'], ProductTenantProvisioningJob::with('productTenant.tenant', 'productTenant.product')->latest('id')->limit(200)->get()->map(fn ($j) => [$j->productTenant?->slug, $j->productTenant?->tenant?->company_name, $j->productTenant?->product?->name, $j->status, $j->attempts, $j->last_error, $j->finished_at?->toDateTimeString()])->all(), [4], $meta),
            'tenant_health' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Product Tenant', 'Company', 'Produk', 'Status', 'Health', 'Last Check', 'Error'], ProductTenant::with(['tenant', 'product'])->orderBy('id')->get()->map(fn ($pt) => [$pt->slug, $pt->tenant?->company_name, $pt->product?->name, $pt->status, $pt->health_status, $pt->last_health_check_at?->toDateTimeString(), $pt->last_error])->all(), [], $meta),
            'integration_health' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Produk', 'Integrasi', 'Repo Status', 'Last Sync', 'Commit', 'Skor Audit', 'Status Audit'], Product::with('latestAudit')->orderBy('sort_order')->get()->map(fn ($p) => [$p->name, $p->integration_status, $p->repository_status, $p->repository_last_synced_at?->toDateTimeString(), $p->repository_last_commit_sha ? substr($p->repository_last_commit_sha, 0, 7) : '-', $p->latestAudit?->overall_score, $p->latestAudit?->overall_status ?? 'not_audited'])->all(), [5], $meta),
            'audit_activity' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Waktu', 'Aksi', 'Detail', 'Tenant', 'Admin', 'IP'], SaasAuditLog::with('tenant')->whereBetween('created_at', [$from, $to])->latest('id')->limit(200)->get()->map(fn ($a) => [$a->created_at?->toDateTimeString(), $a->action, $a->detail, $a->tenant?->slug, $a->saas_user_id, $a->ip])->all(), [], $meta),
            'plan_adoption' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Company', 'Aplikasi', 'Plan', 'Siklus', 'Status', 'Trial s.d.', 'Periode s.d.', 'Estimasi Nilai', 'Currency'], (function () {
                $service = app(TenantPlanService::class);
                return ProductSubscription::with(['tenant', 'plan', 'activeSeats'])
                    ->whereIn('status', ['trial', 'active', 'past_due'])->orderBy('product_slug')->orderBy('id')->get()
                    ->map(function ($s) use ($service) {
                        $plan = $s->plan;
                        $extra = max(0, $s->activeSeats->count() - (int) ($plan?->included_outlets ?? 0));
                        $value = $plan ? $service->priceFor($plan, $s->billing_cycle) + $extra * $service->extraOutletPriceFor($plan, $s->billing_cycle) : 0;
                        return [$s->tenant?->company_name, $s->product_slug, $plan?->name, $s->billing_cycle, $s->status, $s->trial_ends_at?->toDateString(), $s->current_period_ends_at?->toDateString(), $value, 'IDR'];
                    })->values()->all();
            })(), [7], $meta),
            'plan_quota_pressure' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Company', 'Aplikasi', 'Plan', 'Transaksi', 'Limit', 'Persen', 'Status', 'Estimasi Overage'], (function () {
                $service = app(TenantPlanService::class);
                $rows = [];
                foreach (Tenant::where('status', 'active')->orderBy('company_name')->get() as $tenant) {
                    foreach ($service->usageSummary($tenant) as $sub) {
                        $quota = $sub['quota'] ?? [];
                        $tx = collect($quota['metrics'] ?? [])->firstWhere('metric_key', 'transactions') ?? [];
                        $rows[] = [
                            $tenant->company_name, $sub['product_slug'], $sub['plan_name'],
                            $tx['used'] ?? 0, $tx['limit'] ?? null, $tx['percent'] ?? null,
                            $tx['status'] ?? 'unlimited', $quota['estimated_overage_total'] ?? 0,
                        ];
                    }
                }
                return $rows;
            })(), [3, 4, 5, 7], $meta),
            'mrr_by_plan' => $this->make($key, self::PLATFORM_REPORTS[$key], ['Aplikasi', 'Plan', 'Langganan Aktif', 'MRR (Rp)', 'Currency'], (function () {
                $service = app(TenantPlanService::class);
                $rows = [];
                $groups = ProductSubscription::with(['plan', 'activeSeats'])->where('status', 'active')->get()
                    ->groupBy(fn ($s) => $s->product_slug.'|'.($s->plan?->slug ?? '-'));
                foreach ($groups as $group) {
                    $first = $group->first();
                    $plan = $first->plan;
                    if (! $plan) {
                        continue;
                    }
                    $mrr = 0;
                    foreach ($group as $sub) {
                        $extra = max(0, $sub->activeSeats->count() - (int) $plan->included_outlets);
                        $value = $service->priceFor($plan, $sub->billing_cycle) + $extra * $service->extraOutletPriceFor($plan, $sub->billing_cycle);
                        $months = match ($sub->billing_cycle) { 'yearly' => 12, 'quarterly' => 3, default => 1 };
                        $mrr += (int) round($value / $months);
                    }
                    $rows[] = [$first->product_slug, $plan->name, $group->count(), $mrr, 'IDR'];
                }
                return $rows;
            })(), [2, 3], $meta),
            default => abort(404, 'Report tidak ditemukan.'),
        };
    }

    public function companyReport(Tenant $company, string $key, Request $request, ?array $allowedOutletIds = null): array
    {
        $from = $request->input('from') ? Carbon::parse($request->input('from'))->toDateString() : now()->startOfMonth()->toDateString();
        $to = $request->input('to') ? Carbon::parse($request->input('to'))->toDateString() : now()->toDateString();
        $currency = strtoupper((string) $request->input('currency', 'IDR'));
        $productId = $request->integer('product_id') ?: null;
        $outletId = $request->input('outlet_id') ?: $request->input('branch_id') ?: null;
        $data = $this->financial->consolidated($company, $from, $to, $currency, $productId, $outletId, $allowedOutletIds);
        $rows = $data['rows'];
        $meta = $data['meta'];
        $meta['generated_by'] = auth()->check() ? (string) auth()->user()->name : 'system';
        $meta['timezone'] = $company->timezone ?: 'Asia/Jakarta';
        $numericSales = [2, 3, 4, 5, 6, 7];
        $numericPnl = [2, 3, 4, 5, 6];

        $res = match ($key) {
            'consolidated_sales' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Outlet', 'Gross Sales', 'Discounts', 'Refunds', 'Net Sales', 'Cash Collected', 'Receivables', 'Currency'], array_map(fn ($r) => [$r['product'], $r['outlet'], $r['gross_sales'], $r['discounts'], $r['refunds'], $r['net_sales'], $r['cash_collected'], $r['receivables'], $r['currency']], $rows), $numericSales, $meta),
            'consolidated_expense' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Outlet', 'Operating Expense', 'Purchase Cost', 'Currency'], array_map(fn ($r) => [$r['product'], $r['outlet'], $r['operating_expenses'], $r['purchase_costs'], $r['currency']], $rows), [2, 3], $meta),
            'consolidated_profit_loss' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Outlet', 'Net Sales', 'COGS', 'Gross Profit', 'Operating Expense', 'Net Profit', 'Complete', 'Missing'], array_map(fn ($r) => [$r['product'], $r['outlet'], $r['net_sales'], $r['cogs'], $r['gross_profit'], $r['operating_expenses'], $r['net_profit'], $r['complete'] ? 'ya' : 'tidak', implode(',', $r['missing'])], $rows), $numericPnl, $meta),
            'sales_by_product' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Gross Sales', 'Discounts', 'Refunds', 'Net Sales', 'Cash Collected', 'Receivables', 'Currency'], $this->aggregate($rows, 'product', ['gross_sales', 'discounts', 'refunds', 'net_sales', 'cash_collected', 'receivables'], 'currency'), [1, 2, 3, 4, 5, 6], $meta),
            'sales_by_outlet' => $this->make($key, self::COMPANY_REPORTS[$key], ['Outlet', 'Gross Sales', 'Discounts', 'Refunds', 'Net Sales', 'Cash Collected', 'Receivables', 'Currency'], $this->aggregate($rows, 'outlet', ['gross_sales', 'discounts', 'refunds', 'net_sales', 'cash_collected', 'receivables'], 'currency'), [1, 2, 3, 4, 5, 6], $meta),
            'expense_by_product' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Operating Expense', 'Purchase Cost', 'COGS', 'Currency'], $this->aggregate($rows, 'product', ['operating_expenses', 'purchase_costs', 'cogs'], 'currency'), [1, 2, 3], $meta),
            'expense_by_outlet' => $this->make($key, self::COMPANY_REPORTS[$key], ['Outlet', 'Operating Expense', 'Purchase Cost', 'COGS', 'Currency'], $this->aggregate($rows, 'outlet', ['operating_expenses', 'purchase_costs', 'cogs'], 'currency'), [1, 2, 3], $meta),
            'product_performance' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Gross Sales', 'Net Sales', 'COGS', 'Gross Profit', 'Operating Expense', 'Net Profit', 'Complete'], array_map(fn ($r) => [$r[0], $r[1], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8] ?? ''], $this->aggregate($rows, 'product', ['gross_sales', 'discounts', 'refunds', 'net_sales', 'cogs', 'operating_expenses', 'gross_profit', 'net_profit'], 'currency', true)), [1, 2, 3, 4, 5, 6], $meta),
            'outlet_performance', 'branch_performance' => $this->make($key, self::COMPANY_REPORTS[$key], ['Outlet', 'Gross Sales', 'Net Sales', 'COGS', 'Gross Profit', 'Operating Expense', 'Net Profit', 'Complete'], array_map(fn ($r) => [$r[0], $r[1], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8] ?? ''], $this->aggregate($rows, 'outlet', ['gross_sales', 'discounts', 'refunds', 'net_sales', 'cogs', 'operating_expenses', 'gross_profit', 'net_profit'], 'currency', true)), [1, 2, 3, 4, 5, 6], $meta),
            'purchase_summary' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Outlet', 'Purchase Cost', 'Cash Collected', 'Receivables', 'Currency'], array_map(fn ($r) => [$r['product'], $r['outlet'], $r['purchase_costs'], $r['cash_collected'], $r['receivables'], $r['currency']], $rows), [2, 3, 4], $meta),
            'cash_flow' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Outlet', 'Cash Collected', 'Operating Expense', 'Net Cash', 'Currency'], array_map(fn ($r) => [$r['product'], $r['outlet'], $r['cash_collected'], $r['operating_expenses'], ($r['cash_collected'] !== null && $r['operating_expenses'] !== null) ? round((float) $r['cash_collected'] - (float) $r['operating_expenses'], 2) : null, $r['currency']], $rows), [2, 3, 4], $meta),
            'tax_summary' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Outlet', 'Tax', 'Net Sales', 'Gross Sales', 'Currency'], array_map(fn ($r) => [$r['product'], $r['outlet'], $r['tax'], $r['net_sales'], $r['gross_sales'], $r['currency']], $rows), [2, 3, 4], $meta),
            'tax_detail' => (function () use ($key, $company, $from, $to, $currency, $productId, $outletId, $allowedOutletIds, $meta) {
                $q = FinancialEntry::where('company_tenant_id', $company->getKey())
                    ->whereBetween('occurred_on', [$from, $to])
                    ->where('entry_type', 'tax')
                    ->when($productId, fn ($qq) => $qq->where('product_id', $productId))
                    ->when($outletId, fn ($qq) => $qq->where('outlet_id', $outletId));
                if ($allowedOutletIds !== null) {
                    $allowed = array_values(array_map('strval', $allowedOutletIds));
                    if ($allowed === []) {
                        $q->whereRaw('1 = 0');
                    } else {
                        $q->whereIn('outlet_id', $allowed);
                    }
                }
                $entries = $q->orderBy('occurred_on')->orderBy('id')->get();
                $products = Product::whereIn('id', $entries->pluck('product_id')->filter()->unique())->pluck('name', 'id');
                $fx = app(\App\Services\CurrencyService::class);
                $detailRows = [];
                $excluded = [];
                foreach ($entries as $e) {
                    $srcCur = strtoupper((string) $e->currency ?: 'IDR');
                    $amount = (float) $e->amount;
                    if ($srcCur !== $currency) {
                        $rate = $fx->rate($srcCur, $e->occurred_on?->toDateString());
                        if ($rate === null) {
                            $excluded[$srcCur] = true;
                            continue;
                        }
                        $amount = round($amount * $rate, 2);
                    }
                    $detailRows[] = [
                        $e->occurred_on?->toDateString(), $products[$e->product_id] ?? '-',
                        $e->outlet_id ?? 'all', (string) $e->source_event_type,
                        (string) $e->source_event_id, $amount, $currency,
                    ];
                }
                $res = $this->make($key, self::COMPANY_REPORTS[$key],
                    ['Tanggal', 'Produk', 'Outlet', 'Event', 'Sumber Event', 'Pajak', 'Currency'],
                    $detailRows, [5], array_merge($meta, ['excluded_currencies' => array_keys($excluded)]));
                $res['totals'] = ['tax' => round((float) collect($detailRows)->sum(5), 2)];

                return $res;
            })(),
            'payment_report' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Outlet', 'Cash Collected', 'Receivables', 'Refunds', 'Currency'], array_map(fn ($r) => [$r['product'], $r['outlet'], $r['cash_collected'], $r['receivables'], $r['refunds'], $r['currency']], $rows), [2, 3, 4], $meta),
            'reconciliation' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Outlet', 'Entries', 'Complete', 'Missing', 'Currency'], array_map(fn ($r) => [$r['product'], $r['outlet'], $r['entries'], $r['complete'] ? 'ya' : 'tidak', implode(',', $r['missing']) ?: '-', $r['currency']], $rows), [2], $meta),
            'data_completeness' => $this->make($key, self::COMPANY_REPORTS[$key], ['Produk', 'Outlet', 'Entries', 'Complete', 'Missing', 'Currency'], array_map(fn ($r) => [$r['product'], $r['outlet'], $r['entries'], $r['complete'] ? 'ya' : 'tidak', implode(',', $r['missing']) ?: '-', $r['currency']], $rows), [2], $meta),
            'stock_balance' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->stockBalance($allowedOutletIds, $productId, $outletId, $request->integer('warehouse_id') ?: null)),
            'stock_card' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->stockCard($allowedOutletIds, $productId ?: null)),
            'stock_movement' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->stockMovement($allowedOutletIds, $productId ?: null, $outletId, $request->integer('warehouse_id') ?: null)),
            'stock_transfer' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->stockTransfer($allowedOutletIds)),
            'stock_adjustment' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->stockAdjustment($allowedOutletIds, $productId ?: null, $outletId, $request->integer('warehouse_id') ?: null)),
            'stock_opname' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->stockOpnameReport($allowedOutletIds)),
            'low_stock' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->lowStock($allowedOutletIds, (float) ($request->query('threshold', 5)))),
            'stock_valuation' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->valuation($allowedOutletIds, $productId ?: null, $outletId, $request->integer('warehouse_id') ?: null)),
            'expired_stock' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->expiredStock($allowedOutletIds)),
            'batch_report' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->batchReport($allowedOutletIds, $productId ?: null, $outletId, $request->integer('warehouse_id') ?: null)),
            'warehouse_report' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->warehouseReport($allowedOutletIds)),
            'branch_stock_comparison' => $this->inventoryReport($key, $meta, fn ($inv) => $inv->branchStockComparison($allowedOutletIds, $productId ?: null)),
            default => abort(404, 'Report tidak ditemukan.'),
        };
        $res['totals'] = $data['totals'];
        $res['totals_complete'] = $data['totals_complete'];

        return $res;
    }

    private function inventoryReport(string $key, array $meta, callable $resolver): array
    {
        $data = $resolver(app(\App\Services\Saas\InventoryReportService::class));

        return $this->make(
            $key,
            self::COMPANY_REPORTS[$key],
            $data['columns'],
            $data['rows'],
            $data['numeric'] ?? [],
            array_merge($meta, ['source' => 'inventory_ledger', 'reconciliation' => 'stock_balances_vs_stock_movements'])
        );
    }

    private function aggregate(array $rows, string $groupKey, array $metrics, string $currencyKey = 'currency', bool $performance = false): array
    {
        $grouped = collect($rows)->groupBy($groupKey);
        $out = [];
        foreach ($grouped as $label => $items) {
            $vals = [];
            foreach ($metrics as $m) {
                $col = collect($items)->pluck($m);
                $all = $col->every(fn ($v) => $v !== null);
                $vals[$m] = $all ? round((float) $col->sum(), 2) : null;
            }
            if ($performance) {
                $complete = collect($items)->every(fn ($r) => $r['complete']);
                $out[] = [
                    $label, $vals['gross_sales'], $vals['discounts'] ?? null, $vals['net_sales'], $vals['cogs'],
                    $vals['gross_profit'], $vals['operating_expenses'], $vals['net_profit'], $complete ? 'ya' : 'tidak',
                ];
                continue;
            }
            $row = [$label];
            foreach ($metrics as $m) {
                $row[] = $vals[$m];
            }
            $row[] = collect($items)->pluck($currencyKey)->unique()->implode(',');
            $out[] = $row;
        }

        return $out;
    }

    public function csvResponse(array $report)
    {
        $filename = 'report-'.$report['key'].'-'.now()->format('Ymd-His').'.csv';
        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $sanitize = function ($v) {
                if (is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true)) {
                    return "'".$v;
                }
                return $v;
            };
            fputcsv($out, array_map($sanitize, $report['columns']));
            foreach ($report['rows'] as $row) {
                fputcsv($out, array_map($sanitize, $row));
            }
            if (! empty($report['totals'])) {
                fputcsv($out, []);
                fputcsv($out, ['TOTAL']);
                foreach ($report['totals'] as $metric => $value) {
                    fputcsv($out, [$metric, $value === null ? '' : $value, (($report['totals_complete'][$metric] ?? false) ? 'complete' : 'incomplete')]);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function xlsxResponse(array $report)
    {
        $filename = 'report-'.$report['key'].'-'.now()->format('Ymd-His').'.xlsx';
        $letters = [];
        foreach ($report['numeric_columns'] as $idx) {
            $n = (int) $idx;
            $letter = '';
            while ($n >= 0) {
                $letter = chr(65 + ($n % 26)).$letter;
                $n = intdiv($n, 26) - 1;
            }
            $letters[] = $letter;
        }
        $summary = [];
        foreach ($report['meta'] as $k => $v) {
            if (is_array($v)) {
                $v = implode(', ', $v);
            }
            $summary[] = [$k, is_bool($v) ? ($v ? 'ya' : 'tidak') : $v];
        }
        $summary[] = ['generated_at', now()->toDateTimeString()];
        if (! empty($report['totals'])) {
            foreach ($report['totals'] as $metric => $value) {
                $summary[] = ['total_'.$metric, $value === null ? 'INCOMPLETE' : $value];
            }
        }

        return \App\Services\SimpleXlsxService::downloadMulti($filename, [
            ['name' => 'Summary', 'headers' => ['Field', 'Value'], 'rows' => $summary],
            ['name' => 'Detail', 'headers' => $report['columns'], 'rows' => $report['rows'], 'numericColumns' => $letters],
        ]);
    }

    public function pdfResponse(array $report, ?array $brand = null)
    {
        $filename = 'report-'.$report['key'].'-'.now()->format('Ymd-His').'.pdf';
        $brand = $brand ?: \App\Services\Saas\WhiteLabelService::DEFAULT_BRAND;

        return \Barryvdh\DomPDF\Facade\Pdf::setOption('isPhpEnabled', true)
            ->loadView('reports.pdf', ['report' => $report, 'brand' => $brand])
            ->setPaper('a4', $report['orientation'] ?? 'portrait')
            ->download($filename);
    }
}
