<?php

namespace App\Services\Saas;

use App\Models\Saas\EventInbox;
use App\Models\Saas\FinancialEntry;
use App\Models\Saas\FinancialSourceStatus;
use App\Models\Saas\Product;
use App\Models\Saas\ProductTenant;
use App\Models\Saas\Tenant;
use Illuminate\Support\Carbon;

/**
 * Financial consolidation dari event POS (immutable entries).
 * Tidak menjumlah mata uang berbeda; tidak menghitung profit bila mapping sumber tidak lengkap.
 */
class FinancialReportService
{
    private const EVENT_MAP = [
        'sale.completed' => [
            'gross_sales' => ['gross_sales', 'gross_amount', 'total_sales', 'total_amount'],
            'discounts' => ['discounts', 'discount_amount', 'discount'],
            'tax' => ['tax', 'tax_amount'],
            'net_sales' => ['net_sales'],
            'cogs' => ['cogs', 'cost_of_goods_sold'],
            'cash_collected' => ['cash_collected', 'paid_amount'],
            'receivable' => ['receivable', 'outstanding_receivable'],
            'inventory_value' => ['inventory_value'],
        ],
        'sale.refunded' => ['refunds' => ['refunds', 'refund_amount', 'amount']],
        'payment.received' => ['payment_received' => ['payment_received', 'amount', 'cash_collected']],
        'payment.refunded' => ['cash_refunded' => ['cash_refunded', 'refund_amount', 'amount']],
        'expense.recorded' => ['operating_expense' => ['operating_expense', 'amount', 'expense_amount']],
        'purchase.received' => ['purchase_cost' => ['purchase_cost', 'amount', 'total']],
        'inventory.summary' => ['inventory_value' => ['inventory_value', 'amount'], 'cogs' => ['cogs']],
        // Domain-specific products map into the same consolidated ledger.
        'resto.order.completed' => [
            'gross_sales' => ['gross_sales', 'gross_amount', 'total_sales', 'total_amount'],
            'discounts' => ['discounts', 'discount_amount', 'discount'],
            'tax' => ['tax', 'tax_amount', 'service_charge', 'service_charge_amount'],
            'net_sales' => ['net_sales'],
            'cogs' => ['cogs', 'food_cost', 'cost_of_goods_sold'],
            'cash_collected' => ['cash_collected', 'paid_amount'],
            'receivable' => ['receivable', 'outstanding_receivable'],
        ],
        'resto.order.refunded' => ['refunds' => ['refunds', 'refund_amount', 'amount']],
        'resto.purchase.received' => ['purchase_cost' => ['purchase_cost', 'amount', 'total']],
        'workshop.service.invoiced' => [
            'gross_sales' => ['gross_sales', 'gross_amount', 'total_sales', 'total_amount', 'service_amount', 'total'],
            'discounts' => ['discounts', 'discount_amount', 'discount'],
            'tax' => ['tax', 'tax_amount'],
            'net_sales' => ['net_sales'],
            'cogs' => ['cogs', 'parts_cost', 'cost_of_goods_sold'],
            'cash_collected' => ['cash_collected', 'paid_amount'],
            'receivable' => ['receivable', 'outstanding_receivable'],
        ],
        'workshop.service.refunded' => ['refunds' => ['refunds', 'refund_amount', 'amount']],
        'workshop.purchase.received' => ['purchase_cost' => ['purchase_cost', 'amount', 'total']],
        'laundry.order.completed' => [
            'gross_sales' => ['gross_sales', 'gross_amount', 'total_sales', 'total_amount', 'total'],
            'discounts' => ['discounts', 'discount_amount', 'discount'],
            'tax' => ['tax', 'tax_amount'],
            'net_sales' => ['net_sales'],
            'cogs' => ['cogs', 'supplies_cost', 'cost_of_goods_sold'],
            'cash_collected' => ['cash_collected', 'paid_amount'],
            'receivable' => ['receivable', 'outstanding_receivable'],
        ],
        'laundry.order.refunded' => ['refunds' => ['refunds', 'refund_amount', 'amount']],
        'laundry.purchase.received' => ['purchase_cost' => ['purchase_cost', 'amount', 'total']],
        'pharmacy.sale.dispensed' => [
            'gross_sales' => ['gross_sales', 'gross_amount', 'total_sales', 'total_amount', 'total'],
            'discounts' => ['discounts', 'discount_amount', 'discount'],
            'tax' => ['tax', 'tax_amount'],
            'net_sales' => ['net_sales'],
            'cogs' => ['cogs', 'medicine_cost', 'cost_of_goods_sold'],
            'cash_collected' => ['cash_collected', 'paid_amount'],
            'receivable' => ['receivable', 'outstanding_receivable'],
        ],
        'pharmacy.sale.refunded' => ['refunds' => ['refunds', 'refund_amount', 'amount']],
        'pharmacy.purchase.received' => ['purchase_cost' => ['purchase_cost', 'amount', 'total']],
        'pharmacy.expiry.writeoff' => ['operating_expense' => ['operating_expense', 'writeoff_amount', 'amount']],
    ];

    public function applyEvent(EventInbox $inbox): void
    {
        $payload = (array) $inbox->payload;
        $type = $inbox->event_type;
        $map = self::EVENT_MAP[$type] ?? [];
        $amounts = is_array($payload['amounts'] ?? null) ? $payload['amounts'] : [];
        $currency = strtoupper((string) ($payload['currency'] ?? 'IDR'));
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new \RuntimeException('Currency event tidak valid: '.$currency);
        }
        $outletId = isset($payload['outlet_id']) ? (string) $payload['outlet_id'] : null;
        $occurred = ! empty($payload['occurred_at']) ? Carbon::parse($payload['occurred_at']) : ($inbox->created_at ?? now());
        $occurredOn = $occurred->toDateString();
        $period = $occurred->format('Y-m');
        $companyId = $inbox->company_tenant_id;
        $created = 0;
        foreach ($map as $entryType => $aliases) {
            $value = null;
            foreach ($aliases as $alias) {
                if (array_key_exists($alias, $amounts) && is_numeric($amounts[$alias])) {
                    $value = (float) $amounts[$alias];
                    break;
                }
                if (array_key_exists($alias, $payload) && is_numeric($payload[$alias])) {
                    $value = (float) $payload[$alias];
                    break;
                }
            }
            if ($value === null || ! $companyId) {
                continue;
            }
            $key = $inbox->event_id.':'.$entryType.':'.($outletId ?? 'all');
            FinancialEntry::firstOrCreate(
                ['entry_key' => $key],
                [
                    'company_tenant_id' => $companyId,
                    'product_tenant_id' => $inbox->product_tenant_id,
                    'product_id' => $inbox->product_id,
                    'outlet_id' => $outletId,
                    'entry_type' => $entryType,
                    'amount' => $value,
                    'currency' => $currency,
                    'occurred_on' => $occurredOn,
                    'period' => $period,
                    'source_event_id' => $inbox->event_id,
                    'source_event_type' => $type,
                    'metadata' => ['payload_type' => $type],
                ]
            );
            $created++;
        }
        if ($companyId) {
            $statusKey = $companyId.'|'.($inbox->product_id ?? '0').'|'.($outletId ?? 'all');
            $status = FinancialSourceStatus::firstOrNew(['status_key' => $statusKey]);
            $status->fill([
                'company_tenant_id' => $companyId,
                'product_tenant_id' => $inbox->product_tenant_id,
                'product_id' => $inbox->product_id,
                'outlet_id' => $outletId,
                'last_event_at' => now(),
                'last_event_type' => $type,
            ]);
            $status->events_count = (int) ($status->events_count ?? 0) + 1;
            $status->save();
        }
    }

    /**
     * Laporan konsolidasi lintas produk POS untuk satu company.
     * Nilai null berarti data sumber tidak lengkap (bukan nol).
     */
    public function consolidated(Tenant $company, string $from, string $to, string $currency = 'IDR', ?int $productId = null, ?string $outletId = null, ?array $allowedOutletIds = null): array
    {
        $currency = strtoupper($currency);
        $fromDate = Carbon::parse($from)->toDateString();
        $toDate = Carbon::parse($to)->toDateString();
        $query = FinancialEntry::where('company_tenant_id', $company->getKey())
            ->whereBetween('occurred_on', [$fromDate, $toDate])
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId));
        if ($allowedOutletIds !== null) {
            $allowed = array_values(array_map('strval', $allowedOutletIds));
            if ($allowed === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('outlet_id', $allowed);
            }
        }
        // Konversi entri mata uang lain ke mata uang laporan memakai kurs
        // historis (effective_date <= tanggal transaksi). Query diproses
        // chunk lazyById(1000) agar aman untuk jutaan baris (tidak load semua
        // entri ke memori). Tanpa kurs, entri dikecualikan & dicatat di
        // excluded_currencies (bukan nol).
        $currencyService = app(\App\Services\CurrencyService::class);
        $metricTypes = ['gross_sales', 'discounts', 'refunds', 'tax', 'net_sales', 'cogs', 'cash_collected', 'payment_received', 'cash_refunded', 'receivable', 'purchase_cost', 'operating_expense', 'inventory_value'];
        $metricLookup = array_flip($metricTypes);
        $groups = [];
        $entriesCount = 0;
        $convertedCurrencies = [];
        $excludedCurrencies = [];
        foreach ((clone $query)->orderBy('id')->lazyById(1000) as $entry) {
            $entryCurrency = strtoupper((string) $entry->currency) ?: 'IDR';
            if ($entryCurrency === $currency) {
                $amount = (float) $entry->amount;
            } else {
                $entryDate = $entry->occurred_on ? $entry->occurred_on->toDateString() : $toDate;
                $rate = $currencyService->rate($entryCurrency, $entryDate);
                if ($rate === null) {
                    $excludedCurrencies[$entryCurrency] = true;
                    continue;
                }
                $amount = round((float) $entry->amount * $rate, 2);
                $convertedCurrencies[$entryCurrency] = $rate;
            }
            $entriesCount++;
            $pid = $entry->product_id ?? '0';
            $oid = $entry->outlet_id ?? 'all';
            $gkey = $pid.'|'.$oid;
            if (! isset($groups[$gkey])) {
                $groups[$gkey] = ['pid' => $pid, 'oid' => (string) $oid, 'count' => 0, 'sums' => [], 'types' => []];
            }
            $groups[$gkey]['count']++;
            $type = (string) $entry->entry_type;
            if (isset($metricLookup[$type])) {
                $groups[$gkey]['sums'][$type] = ($groups[$gkey]['sums'][$type] ?? 0.0) + $amount;
                $groups[$gkey]['types'][$type] = true;
            }
        }
        $otherCurrencies = array_keys($excludedCurrencies);

        $productTenants = ProductTenant::with('product')->where('tenant_id', $company->getKey())
            ->when($productId, fn ($q) => $q->where('product_id', $productId))->get();
        $productIds = $productTenants->pluck('product_id')
            ->merge(collect($groups)->pluck('pid'))->filter()->unique()->values();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $rows = [];
        $includedOutlets = [];
        foreach ($groups as $group) {
            $pid = $group['pid'];
            $oid = (string) $group['oid'];
            $sums = [];
            foreach ($metricTypes as $t) {
                $sums[$t] = isset($group['types'][$t]) ? (float) $group['sums'][$t] : null;
            }
            $hasSales = ($sums['gross_sales'] !== null) || ($sums['net_sales'] !== null);
            $netSales = $sums['net_sales'];
            if ($netSales === null && $sums['gross_sales'] !== null) {
                $netSales = $sums['gross_sales'] - ($sums['discounts'] ?? 0) - ($sums['refunds'] ?? 0);
            }
            $cogs = $sums['cogs'];
            $opex = $sums['operating_expense'];
            $grossProfit = ($netSales !== null && $cogs !== null) ? $netSales - $cogs : null;
            $netProfit = ($grossProfit !== null && $opex !== null) ? $grossProfit - $opex : null;
            $cash = null;
            if ($sums['payment_received'] !== null) {
                $cash = $sums['payment_received'] - ($sums['cash_refunded'] ?? 0);
            } elseif ($sums['cash_collected'] !== null) {
                $cash = $sums['cash_collected'] - ($sums['cash_refunded'] ?? 0);
            } elseif ($sums['cash_refunded'] !== null) {
                $cash = -$sums['cash_refunded'];
            }
            $product = $products->get((int) $pid);
            $outletLabel = $oid === 'all' ? 'Semua Outlet' : 'Outlet '.$oid;
            $includedOutlets[] = $outletLabel;
            $missing = [];
            foreach (['cogs' => $cogs, 'operating_expense' => $opex, 'cash' => $cash] as $mk => $mv) {
                if ($mv === null) {
                    $missing[] = $mk;
                }
            }
            $rows[] = [
                'product_id' => (int) $pid ?: null,
                'product' => $product?->name ?? 'Tidak diketahui',
                'outlet_id' => $oid === 'all' ? null : $oid,
                'outlet' => $outletLabel,
                'gross_sales' => $sums['gross_sales'],
                'discounts' => $sums['discounts'],
                'refunds' => $sums['refunds'],
                'tax' => $sums['tax'],
                'net_sales' => $netSales,
                'cash_collected' => $cash,
                'receivables' => $sums['receivable'],
                'purchase_costs' => $sums['purchase_cost'],
                'cogs' => $cogs,
                'operating_expenses' => $opex,
                'gross_profit' => $grossProfit,
                'net_profit' => $netProfit,
                'inventory_value' => $sums['inventory_value'],
                'currency' => $currency,
                'entries' => (int) $group['count'],
                'complete' => $hasSales && $cogs !== null && $opex !== null && $cash !== null,
                'missing' => $missing,
            ];
        }

        // Sertakan product tenant yang belum memiliki event (missing, bukan nol).
        $seenProducts = collect($rows)->pluck('product_id')->filter()->unique()->all();
        foreach ($productTenants as $pt) {
            if (! in_array($pt->product_id, $seenProducts, true)) {
                $rows[] = [
                    'product_id' => $pt->product_id, 'product' => $pt->product?->name ?? 'Tidak diketahui',
                    'outlet_id' => null, 'outlet' => 'Semua Outlet',
                    'gross_sales' => null, 'discounts' => null, 'refunds' => null, 'tax' => null,
                    'net_sales' => null, 'cash_collected' => null, 'receivables' => null,
                    'purchase_costs' => null, 'cogs' => null, 'operating_expenses' => null,
                    'gross_profit' => null, 'net_profit' => null, 'inventory_value' => null,
                    'currency' => $currency, 'entries' => 0, 'complete' => false,
                    'missing' => ['no_events'],
                ];
            }
        }

        $metrics = ['gross_sales', 'discounts', 'refunds', 'tax', 'net_sales', 'cash_collected', 'receivables', 'purchase_costs', 'cogs', 'operating_expenses', 'gross_profit', 'net_profit', 'inventory_value'];
        $totals = [];
        $totalsComplete = [];
        foreach ($metrics as $m) {
            $vals = collect($rows)->pluck($m);
            $allNumeric = $rows !== [] && $vals->every(fn ($v) => $v !== null);
            $totals[$m] = $allNumeric ? round((float) $vals->sum(), 2) : null;
            $totalsComplete[$m] = $allNumeric;
        }
        $lastSync = FinancialSourceStatus::where('company_tenant_id', $company->getKey())->max('last_event_at');
        $anyEntries = $entriesCount > 0;
        $allComplete = $rows !== [] && collect($rows)->every(fn ($r) => $r['complete']);
        $status = ! $anyEntries ? 'no_data' : ($allComplete ? 'complete' : 'partial');

        return [
            'meta' => [
                'company' => $company->company_name,
                'company_slug' => $company->slug,
                'company_legal_name' => $company->legal_name,
                'company_address' => $company->address,
                'company_tax_id' => $company->tax_id,
                'company_timezone' => $company->timezone ?: 'Asia/Jakarta',
                'outlet_scope' => $allowedOutletIds === null ? 'all' : implode(',', array_map('strval', $allowedOutletIds)),
                'from' => $fromDate, 'to' => $toDate, 'currency' => $currency,
                'included_products' => collect($rows)->pluck('product')->unique()->values()->all(),
                'included_outlets' => array_values(array_unique($includedOutlets)),
                'excluded_currencies' => $otherCurrencies,
                'converted_currencies' => array_keys($convertedCurrencies),
                'fx_rates' => $convertedCurrencies,
                'data_completeness' => $status,
                'reconciliation_status' => $status === 'complete' ? 'reconciled_by_source_events' : 'unreconciled_incomplete_sources',
                'last_synchronization' => $lastSync ? Carbon::parse($lastSync)->toIso8601String() : null,
                'generated_at' => now()->toIso8601String(),
            ],
            'rows' => $rows,
            'totals' => $totals,
            'totals_complete' => $totalsComplete,
            'entries' => $entriesCount,
        ];
    }
}
