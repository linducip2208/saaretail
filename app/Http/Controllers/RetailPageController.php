<?php

namespace App\Http\Controllers;

use App\Services\OverviewData;
use App\Services\SalesOverviewData;
use App\Services\Retail\CatalogData;
use App\Services\Retail\MarketingData;
use App\Services\Retail\PeopleData;
use App\Services\Retail\SalesData;
use App\Services\Tillora\UtilityData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Menyajikan SEMUA halaman template POS Retail di bawah /app/* — 100% data asli.
 * Pemetaan slug -> [Service, method]. sales-create diarahkan ke kasir /pos.
 */
class RetailPageController extends Controller
{
    public function show(Request $request, string $page)
    {
        if ($page === 'sales-create') {
            return redirect('/pos');
        }

        // Konsolidasi: kelola user/role terpusat di /app/team/* (CRUD penuh).
        if ($page === 'users-roles') {
            return redirect('/app/team/users');
        }

        $map = self::map();
        if (! isset($map[$page])) {
            abort(404);
        }

        // Otorisasi halaman per role (single UI, menu dibedakan per role).
        $required = self::pagePermissions()[$page] ?? null;
        if ($required !== null) {
            $allowed = is_array($required)
                ? auth()->user()?->hasAnyPermission($required)
                : auth()->user()?->hasPermission($required);
            abort_unless($allowed, 403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $view = 'app.pages.'.$page;
        if (! view()->exists($view)) {
            abort(404);
        }

        [$service, $method] = $map[$page];

        try {
            $data = $service::$method($request);
        } catch (NotFoundHttpException|ModelNotFoundException $e) {
            $fallback = self::detailFallbacks()[$page] ?? null;
            if ($fallback) {
                return redirect('/app/'.$fallback)->with('error', 'Data tidak ditemukan atau belum dipilih. Silakan pilih dari daftar.');
            }
            throw $e;
        }

        return view($view, $data);
    }

    /** @return array<string,string> halaman detail -> halaman daftar */
    public static function detailFallbacks(): array
    {
        return [
            'sale-details' => 'sales-list',
            'product-details' => 'products-list',
            'product-edit' => 'products-list',
            'customer-details' => 'customers-list',
            'customer-edit' => 'customers-list',
            'supplier-form' => 'suppliers-list',
            'employee-details' => 'employees-list',
            'purchase-order-details' => 'purchase-orders',
            'supplier-details' => 'suppliers-list',
        ];
    }

    /**
     * Permission minimum per halaman (string = wajib, array = salah satu).
     * null = cukup login (landing & halaman pribadi).
     *
     * @return array<string,string|string[]|null>
     */
    public static function pagePermissions(): array
    {
        $t = 'view-transaksi';
        $pos = 'pos-access';
        $lap = 'view-laporan';
        $inv = 'view-inventori';
        $md = 'view-master-data';
        $loy = 'view-loyalitas';
        $ops = 'view-operasional';
        $fin = 'view-finance';
        $beli = 'view-pembelian';
        $sys = 'view-sistem';
        $mkt = 'view-marketing';
        $int = 'view-integrasi';

        return [
            // Sales
            'sales-list' => $t, 'sale-details' => $t,
            'sales-returns' => $t, 'sales-invoices' => $t, 'sales-payments' => $t,
            'supplier-returns' => $beli, 'cash-management' => $t, 'registers-list' => $t, 'shift-management' => $t,
            // POS
            'sales-create' => $pos, 'pos' => $pos, 'pos-product-search' => $pos,
            'pos-cart' => $pos, 'pos-payment' => $pos, 'pos-receipt' => $pos,
            'pos-refunds' => $pos, 'pos-hold-orders' => $pos,
            // Reports
            'sales-overview' => $lap, 'store-performance' => $lap, 'business-overview' => $lap,
            'reports-overview' => $lap, 'sales-reports' => $lap, 'profit-margins' => $lap,
            // Catalog + Inventory
            'products-list' => $inv, 'product-details' => $inv, 'product-create' => $inv, 'product-edit' => 'edit-inventori',
            'product-categories' => $inv, 'product-variants' => $inv, 'product-pricing' => $inv,
            'product-performance' => $inv, 'inventory-overview' => $inv, 'stock-levels' => $inv,
            'stock-adjustments' => $inv, 'stock-transfers' => $inv, 'low-stock-alerts' => $inv,
            'inventory-history' => $inv, 'inventory-reports' => $inv,
            'raw-materials' => $inv, 'assembly-orders' => $inv, 'bin-locations' => $inv,
            'serial-numbers' => $inv, 'unit-conversions' => $inv,
            'cetak-label' => $inv, 'stock-take-mobile' => $inv,
            // People + Stores
            'customers-list' => $md, 'customer-details' => $md, 'customer-create' => 'create-master-data',
            'customer-edit' => 'edit-master-data', 'supplier-form' => 'edit-master-data',
            'customer-groups' => $md, 'stores-list' => $md,
            'loyalty-program' => $loy,
            'employees-list' => $ops, 'employee-details' => $ops,
            'customer-deposits' => $fin, 'installments' => $fin,
            'marketplace-orders' => $ops,
            // Purchasing
            'purchase-orders' => $beli, 'purchase-order-details' => $beli, 'purchase-create' => $beli,
            'purchase-requisitions' => $beli, 'consignments' => $beli, 'supplier-contracts' => $beli,
            'suppliers-list' => [$md, $beli], 'supplier-details' => [$md, $beli],
            'supplier-ratings' => [$md, $beli],
            // Marketing
            'discounts' => $loy, 'coupons' => $loy, 'promotions' => $loy,
            'broadcast-wa' => $mkt, 'blog-posts' => $mkt,
            // Finance & integrasi
            'accounts' => $fin, 'journal-entries' => $fin, 'expenses' => $fin,
            'budgets' => $fin, 'company-assets' => $fin, 'bank-statements' => $fin,
            'exchange-rates' => $fin, 'providers' => $int,
            // Sistem & utilitas
            'attendances' => $sys, 'audit-logs' => $sys,
            'settings-general' => $sys, 'settings-appearance' => $sys,
            // Pribadi & notifikasi: cukup login
            'profile' => null, 'notifications' => null,
        ];
    }

    /** @return array<string, array{0: class-string, 1: string}> */
    public static function map(): array
    {
        return [
            'sales-overview' => [SalesOverviewData::class, 'getWithRequest'],
            'store-performance' => [OverviewData::class, 'storePerformanceWithRequest'],
            'business-overview' => [OverviewData::class, 'businessWithRequest'],
            // Sales + POS
            'sales-list' => [SalesData::class, 'salesList'],
            'sale-details' => [SalesData::class, 'saleDetails'],
            'sales-returns' => [SalesData::class, 'salesReturns'],
            'supplier-returns' => [UtilityData::class, 'supplierReturns'],
            'sales-invoices' => [SalesData::class, 'salesInvoices'],
            'sales-payments' => [SalesData::class, 'salesPayments'],
            'cash-management' => [SalesData::class, 'cashManagement'],
            'registers-list' => [SalesData::class, 'registersList'],
            'shift-management' => [SalesData::class, 'shiftManagement'],
            'pos' => [SalesData::class, 'posTerminal'],
            'pos-product-search' => [SalesData::class, 'posProductSearch'],
            'pos-cart' => [SalesData::class, 'posCart'],
            'pos-payment' => [SalesData::class, 'posPayment'],
            'pos-receipt' => [SalesData::class, 'posReceipt'],
            'pos-refunds' => [SalesData::class, 'posRefunds'],
            'pos-hold-orders' => [SalesData::class, 'posHoldOrders'],
            // Catalog + Inventory
            'products-list' => [CatalogData::class, 'productsList'],
            'product-details' => [CatalogData::class, 'productDetails'],
            'product-categories' => [CatalogData::class, 'productCategories'],
            'product-variants' => [CatalogData::class, 'productVariants'],
            'product-pricing' => [CatalogData::class, 'productPricing'],
            'inventory-overview' => [CatalogData::class, 'inventoryOverview'],
            'stock-levels' => [CatalogData::class, 'stockLevels'],
            'stock-adjustments' => [CatalogData::class, 'stockAdjustments'],
            'stock-transfers' => [CatalogData::class, 'stockTransfers'],
            'low-stock-alerts' => [CatalogData::class, 'lowStockAlerts'],
            'inventory-history' => [CatalogData::class, 'inventoryHistory'],
            'product-performance' => [CatalogData::class, 'productPerformance'],
            'inventory-reports' => [CatalogData::class, 'inventoryReports'],
            'product-create' => [CatalogData::class, 'productCreateForm'],
            'product-edit' => [CatalogData::class, 'productEditForm'],
            // People + Purchasing + Stores
            'customers-list' => [PeopleData::class, 'customersList'],
            'customer-details' => [PeopleData::class, 'customerDetails'],
            'customer-create' => [PeopleData::class, 'customerCreateForm'],
            'customer-edit' => [PeopleData::class, 'customerEditForm'],
            'supplier-form' => [PeopleData::class, 'supplierForm'],
            'customer-groups' => [PeopleData::class, 'customerGroups'],
            'loyalty-program' => [PeopleData::class, 'loyaltyProgram'],
            'employees-list' => [PeopleData::class, 'employeesList'],
            'employee-details' => [PeopleData::class, 'employeeDetails'],
            'stores-list' => [PeopleData::class, 'storesList'],
            'purchase-orders' => [PeopleData::class, 'purchaseOrders'],
            'purchase-order-details' => [PeopleData::class, 'purchaseOrderDetails'],
            'purchase-create' => [PeopleData::class, 'purchaseCreateForm'],
            'suppliers-list' => [PeopleData::class, 'suppliersList'],
            'supplier-details' => [PeopleData::class, 'supplierDetails'],
            // Marketing + Reports + Settings
            'coupons' => [MarketingData::class, 'coupons'],
            'discounts' => [MarketingData::class, 'discounts'],
            'promotions' => [MarketingData::class, 'promotions'],
            'reports-overview' => [MarketingData::class, 'reportsOverview'],
            'sales-reports' => [MarketingData::class, 'salesReports'],
            'profit-margins' => [MarketingData::class, 'profitMargins'],
            'profile' => [MarketingData::class, 'profile'],
            'settings-general' => [MarketingData::class, 'settingsGeneral'],
            'settings-appearance' => [MarketingData::class, 'settingsAppearance'],
            // --- Tools / Utilitas (100% Tillora) ---
            'marketplace-orders' => [UtilityData::class, 'marketplaceOrders'],
            'installments' => [UtilityData::class, 'installments'],
            'customer-deposits' => [UtilityData::class, 'customerDeposits'],
            'attendances' => [UtilityData::class, 'attendances'],
            'accounts' => [UtilityData::class, 'accounts'],
            'journal-entries' => [UtilityData::class, 'journalEntries'],
            'expenses' => [UtilityData::class, 'expenses'],
            'budgets' => [UtilityData::class, 'budgets'],
            'company-assets' => [UtilityData::class, 'companyAssets'],
            'bank-statements' => [UtilityData::class, 'bankStatements'],
            'exchange-rates' => [UtilityData::class, 'exchangeRates'],
            'consignments' => [UtilityData::class, 'consignments'],
            'purchase-requisitions' => [UtilityData::class, 'purchaseRequisitions'],
            'supplier-contracts' => [UtilityData::class, 'supplierContracts'],
            'supplier-ratings' => [UtilityData::class, 'supplierRatings'],
            'raw-materials' => [UtilityData::class, 'rawMaterials'],
            'assembly-orders' => [UtilityData::class, 'assemblyOrders'],
            'bin-locations' => [UtilityData::class, 'binLocations'],
            'serial-numbers' => [UtilityData::class, 'serialNumbers'],
            'unit-conversions' => [UtilityData::class, 'unitConversions'],
            'providers' => [UtilityData::class, 'providers'],
            'notifications' => [UtilityData::class, 'notifications'],
            'audit-logs' => [UtilityData::class, 'auditLogs'],
            'blog-posts' => [UtilityData::class, 'blogPosts'],
            'broadcast-wa' => [UtilityData::class, 'broadcastWa'],
            'cetak-label' => [UtilityData::class, 'cetakLabel'],
            'stock-take-mobile' => [UtilityData::class, 'stockTakeMobile'],
        ];
    }

    /** @return string[] */
    public static function whitelist(): array
    {
        return array_keys(self::map());
    }
}
