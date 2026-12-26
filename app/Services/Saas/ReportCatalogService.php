<?php

namespace App\Services\Saas;

use App\Models\Saas\ReportDefinition;

/**
 * Katalog laporan SAAS CORE + produk POS (available/planned). Definisi disimpan
 * di report_definitions agar permission/filter/format dapat diaudit & dikelola.
 */
class ReportCatalogService
{
    public function defaults(): array
    {
        $defs = [];
        $sort = 0;

        $platformCategories = [
            'executive' => 'operational', 'companies' => 'operational', 'products' => 'operational',
            'product_tenants' => 'operational', 'subscriptions' => 'operational', 'renewals' => 'operational',
            'provisioning' => 'operational', 'tenant_health' => 'operational', 'integration_health' => 'operational',
            'invoices' => 'financial', 'payments' => 'financial', 'reconciliation' => 'financial',
            'refunds' => 'financial', 'revenue_by_product' => 'financial', 'revenue_by_company' => 'financial',
            'licenses' => 'operational', 'devices' => 'operational', 'audit_activity' => 'audit_security',
            'plan_adoption' => 'operational', 'plan_quota_pressure' => 'operational', 'mrr_by_plan' => 'financial',
        ];
        foreach (ReportCenterService::PLATFORM_REPORTS as $key => $name) {
            $defs[] = [
                'report_key' => $key, 'name' => $name, 'description' => 'Laporan platform SAAS CORE: '.$name,
                'scope' => 'platform', 'product_slug' => null,
                'category' => $platformCategories[$key] ?? 'operational',
                'data_source' => 'central', 'permission' => 'reports.view',
                'filters' => ['from', 'to'], 'calculation_rules' => 'Query tabel platform central; tidak mencampur omzet POS.',
                'formats' => ['html', 'pdf', 'xlsx', 'csv', 'print'], 'branch_scope' => false,
                'tenant_scope' => false, 'reconciliation_method' => 'platform_consistency',
                'status' => 'available', 'sort_order' => ++$sort,
            ];
        }

        foreach (ReportCenterService::COMPANY_REPORTS as $key => $name) {
            $category = str_starts_with($key, 'stock_') || in_array($key, ['low_stock', 'expired_stock', 'batch_report', 'warehouse_report', 'branch_stock_comparison'], true)
                ? 'inventory'
                : (str_contains($key, 'profit') || str_contains($key, 'cash_flow') || in_array($key, ['consolidated_sales', 'consolidated_expense', 'consolidated_profit_loss', 'tax_summary', 'tax_detail', 'payment_report', 'reconciliation', 'purchase_summary'], true)
                    ? 'financial' : (str_contains($key, 'outlet') || str_contains($key, 'branch') ? 'branch' : 'sales_expense'));
            $isInventory = $category === 'inventory';
            $defs[] = [
                'report_key' => $key, 'name' => $name, 'description' => 'Laporan company: '.$name,
                'scope' => 'company', 'product_slug' => null, 'category' => $category,
                'data_source' => $isInventory ? 'tenant_inventory_ledger' : 'central_financial_entries',
                'permission' => 'reports.view',
                'filters' => $isInventory
                    ? ['product_id', 'outlet_id', 'branch_id', 'warehouse_id']
                    : ['from', 'to', 'currency', 'product_id', 'outlet_id', 'branch_id'],
                'calculation_rules' => $isInventory
                    ? 'Saldo per outlet/gudang/produk/batch dari stock_balances + stock_movements; nilai = qty * cost_price.'
                    : 'Multi-currency dipisah; sumber tidak lengkap = INCOMPLETE (bukan nol); total hanya jika semua baris lengkap.',
                'formats' => ['html', 'pdf', 'xlsx', 'csv', 'print'], 'branch_scope' => true,
                'tenant_scope' => true,
                'reconciliation_method' => $isInventory ? 'stock_balances_vs_stock_movements' : 'financial_entries_event_reconciliation',
                'status' => 'available', 'sort_order' => 100 + count($defs),
            ];
        }

        $planned = [
            'pos-retail' => [
                'retail_sales_summary' => ['Sales Summary', 'sales'], 'retail_purchase_summary' => ['Purchase Summary', 'purchasing'],
                'retail_stock_movement' => ['Stock Movement', 'inventory'], 'retail_stock_card' => ['Stock Card', 'inventory'],
                'retail_profit_loss' => ['Profit & Loss', 'financial'], 'retail_outlet_performance' => ['Outlet Performance', 'branch'],
            ],
            'pos-resto' => [
                'resto_sales_by_menu' => ['Sales by Menu', 'sales'], 'resto_kitchen_performance' => ['Kitchen Performance', 'operational'],
                'resto_food_cost' => ['Food Cost Report', 'financial'], 'resto_recipe_usage' => ['Recipe & Ingredient Usage', 'inventory'],
                'resto_table_turnover' => ['Table Turnover', 'operational'], 'resto_profit_loss' => ['Restaurant P&L', 'financial'],
            ],
            'pos-bengkel' => [
                'bengkel_service_revenue' => ['Service Revenue', 'sales'], 'bengkel_work_order_status' => ['Work Order Status', 'operational'],
                'bengkel_mechanic_performance' => ['Mechanic Performance', 'operational'], 'bengkel_sparepart_stock' => ['Spare Part Stock', 'inventory'],
                'bengkel_profit_loss' => ['Workshop P&L', 'financial'], 'bengkel_vehicle_history' => ['Vehicle History', 'operational'],
            ],
            'pos-laundry' => [
                'laundry_order_status' => ['Laundry Order Status', 'operational'], 'laundry_processing_stage' => ['Processing Stage', 'operational'],
                'laundry_revenue' => ['Laundry Revenue', 'sales'], 'laundry_material_usage' => ['Material Usage', 'inventory'],
                'laundry_pickup_delivery' => ['Pickup & Delivery', 'operational'], 'laundry_profit_loss' => ['Laundry P&L', 'financial'],
            ],
            'pos-apotek' => [
                'apotek_sales_by_medicine' => ['Sales by Medicine', 'sales'], 'apotek_batch_expiry' => ['Batch & Expiry', 'inventory'],
                'apotek_fefo_consumption' => ['FEFO Consumption', 'inventory'], 'apotek_prescription_report' => ['Prescription Report', 'operational'],
                'apotek_stock_valuation' => ['Pharmacy Stock Valuation', 'inventory'], 'apotek_profit_loss' => ['Pharmacy P&L', 'financial'],
            ],
        ];
        foreach ($planned as $product => $reports) {
            foreach ($reports as $key => [$name, $category]) {
                $defs[] = [
                    'report_key' => $key, 'name' => $name, 'description' => 'Laporan produk '.$product.' (adapter produk; menunggu repo di-mount).',
                    'scope' => 'product', 'product_slug' => $product, 'category' => $category,
                    'data_source' => 'product_adapter:'.$product, 'permission' => 'reports.view',
                    'filters' => ['from', 'to', 'outlet_id', 'branch_id', 'product_id'],
                    'calculation_rules' => 'Sumber transaksi domain produk masing-masing; tidak digabung ke query generik.',
                    'formats' => ['html', 'pdf', 'xlsx', 'csv', 'print'], 'branch_scope' => true,
                    'tenant_scope' => true, 'reconciliation_method' => 'product_ledger_reconciliation',
                    'status' => 'planned', 'sort_order' => 1000 + count($defs),
                ];
            }
        }

        return $defs;
    }

    public function ensureCatalog(): void
    {
        foreach ($this->defaults() as $def) {
            ReportDefinition::updateOrCreate(
                ['report_key' => $def['report_key'], 'scope' => $def['scope']],
                $def
            );
        }
    }

    public function catalog(): \Illuminate\Support\Collection
    {
        if (! ReportDefinition::query()->exists()) {
            $this->ensureCatalog();
        }

        return ReportDefinition::orderBy('sort_order')->orderBy('report_key')->get();
    }

    public function definition(string $key, ?string $scope = null): ?ReportDefinition
    {
        $query = fn () => ReportDefinition::where('report_key', $key)
            ->when($scope !== null, fn ($q) => $q->where('scope', $scope));
        if (! $query()->exists()) {
            $this->ensureCatalog();
        }

        return $query()->first();
    }

    public function groupedByScope(string $scope): array
    {
        return $this->catalog()->where('scope', $scope)->groupBy('category')->toArray();
    }
}
