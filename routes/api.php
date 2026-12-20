<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\MarketplaceWebhookController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentGatewayController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\VerticalController;
use App\Http\Middleware\Saas\EnsureCoreTenant;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // Public branding for Flutter (license-gated, no auth token needed)
    Route::get('/brand', [\App\Http\Controllers\Api\V1\BrandController::class, 'show'])->middleware('throttle:120,1');

    Route::middleware(['auth:api', 'throttle:120,1', \App\Http\Middleware\Saas\EnsureRetailProductAccess::class])->group(function () {
        Route::get('/user', [AuthController::class, 'user']);
        Route::get('/outlets', [AuthController::class, 'outlets']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/tokens', [AuthController::class, 'tokens']);
        Route::delete('/tokens', [AuthController::class, 'revokeTokens']);

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::get('/categories/{category}', [CategoryController::class, 'show']);
        Route::match(['put', 'patch'], '/categories/{category}', [CategoryController::class, 'update']);
        Route::post('/categories/{category}', [CategoryController::class, 'update']);

        Route::get('/payment-methods', [PaymentMethodController::class, 'index']);

        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::get('/products/{product}', [ProductController::class, 'show']);
        Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update']);
        Route::post('/products/barcode', [ProductController::class, 'byBarcode']);
        // Update via POST (multipart PUT mentah tidak terbaca PHP;
        // klien bisa pakai POST ini atau POST + _method=PUT ke rute di atas).
        // Didaftarkan setelah /barcode agar tidak membayangi rute tersebut.
        Route::post('/products/{product}', [ProductController::class, 'update']);

        Route::get('/customers', [CustomerController::class, 'index']);
        Route::get('/customers/{customer}', [CustomerController::class, 'show']);
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::match(['put', 'patch'], '/customers/{customer}', [CustomerController::class, 'update']);
        Route::post('/customers/{customer}', [CustomerController::class, 'update']);

        Route::get('/orders/today', [OrderController::class, 'today']);
        Route::get('/orders/history', [OrderController::class, 'history']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::post('/orders/sync-batch', [OrderController::class, 'syncBatch']);
        Route::post('/orders/{order}/split', [OrderController::class, 'split']);

        // POS P2: refund, shift, deposit
        Route::post('/orders/{order}/refund', [\App\Http\Controllers\Api\V1\PosExtraController::class, 'refund']);
        Route::post('/orders/{order}/email-receipt', [\App\Http\Controllers\Api\V1\PosExtraController::class, 'emailReceipt']);
        Route::post('/shifts/open', [\App\Http\Controllers\Api\V1\PosExtraController::class, 'openShift']);
        Route::post('/shifts/{shift}/close', [\App\Http\Controllers\Api\V1\PosExtraController::class, 'closeShift']);
        Route::post('/customers/{customer}/deposits', [\App\Http\Controllers\Api\V1\PosExtraController::class, 'deposit']);

        Route::get('/inventory/forecast', [\App\Http\Controllers\Api\V1\InventoryController::class, 'forecast']);

        // Mobile parity: purchasing & suppliers
        Route::get('/purchase-orders', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'index']);
        Route::post('/purchase-orders', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'store']);
        Route::get('/purchase-orders/{purchaseOrder}', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'show']);
        Route::post('/purchase-orders/{purchaseOrder}/receive', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'receive']);
        Route::post('/purchase-orders/{purchaseOrder}/order', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'order']);
        Route::post('/purchase-orders/{purchaseOrder}/cancel', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'cancel']);
        Route::get('/suppliers', [\App\Http\Controllers\Api\V1\SupplierController::class, 'index']);
        Route::post('/suppliers', [\App\Http\Controllers\Api\V1\SupplierController::class, 'store']);
        Route::get('/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'show']);
        Route::match(['put', 'patch'], '/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'update']);
        Route::post('/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'update']);
        Route::delete('/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'destroy']);

        // Mobile parity: inventory operations
        Route::get('/stock-opnames', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'index']);
        Route::post('/stock-opnames', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'store']);
        Route::get('/stock-opnames/{stockOpname}', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'show']);
        Route::post('/stock-opnames/{stockOpname}/approve', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'approve']);
        Route::get('/stock-transfers', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'index']);
        Route::post('/stock-transfers', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'store']);
        Route::get('/stock-transfers/{stockTransfer}', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'show']);
        Route::post('/stock-transfers/{stockTransfer}/send', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'send']);
        Route::post('/stock-transfers/{stockTransfer}/receive', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'receive']);
        Route::get('/stock-movements', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'movements']);
        Route::get('/raw-materials', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'rawMaterials']);
        Route::get('/raw-materials/{rawMaterial}', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'showRawMaterial']);
        Route::post('/raw-materials', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'storeRawMaterial']);
        Route::match(['put', 'patch'], '/raw-materials/{rawMaterial}', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'updateRawMaterial']);
        Route::post('/raw-materials/{rawMaterial}', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'updateRawMaterial']);

        // Mobile parity: sales extras
        Route::get('/returns', [\App\Http\Controllers\Api\V1\ReturController::class, 'index']);
        Route::post('/returns', [\App\Http\Controllers\Api\V1\ReturController::class, 'store']);
        Route::get('/returns/{retur}', [\App\Http\Controllers\Api\V1\ReturController::class, 'show']);
        Route::post('/returns/{retur}/approve', [\App\Http\Controllers\Api\V1\ReturController::class, 'approve']);
        Route::post('/returns/{retur}/reject', [\App\Http\Controllers\Api\V1\ReturController::class, 'reject']);
        Route::get('/held-carts', [\App\Http\Controllers\Api\V1\HeldCartController::class, 'index']);
        Route::post('/held-carts', [\App\Http\Controllers\Api\V1\HeldCartController::class, 'store']);
        Route::post('/held-carts/{heldCart}/resume', [\App\Http\Controllers\Api\V1\HeldCartController::class, 'resume']);
        Route::delete('/held-carts/{heldCart}', [\App\Http\Controllers\Api\V1\HeldCartController::class, 'destroy']);

        // Mobile parity: finance extras & loyalty
        Route::get('/discounts', [\App\Http\Controllers\Api\V1\FinanceExtraController::class, 'discounts']);
        Route::get('/installments', [\App\Http\Controllers\Api\V1\FinanceExtraController::class, 'installments']);
        Route::post('/installments/{installment}/pay', [\App\Http\Controllers\Api\V1\FinanceExtraController::class, 'payInstallment']);
        Route::get('/loyalty/summary', [\App\Http\Controllers\Api\V1\LoyaltyController::class, 'summary']);
        Route::get('/loyalty/rewards', [\App\Http\Controllers\Api\V1\LoyaltyController::class, 'rewards']);
        Route::post('/loyalty/redeem', [\App\Http\Controllers\Api\V1\LoyaltyController::class, 'redeem']);

        // Mobile parity: team & attendance
        Route::get('/users/me', [\App\Http\Controllers\Api\V1\AuthController::class, 'user']);
        Route::get('/users', [\App\Http\Controllers\Api\V1\TeamController::class, 'users']);
        Route::get('/roles', [\App\Http\Controllers\Api\V1\TeamController::class, 'roles']);
        Route::post('/attendances/clock-in', [\App\Http\Controllers\Api\V1\AttendanceController::class, 'clockIn']);
        Route::post('/attendances/clock-out', [\App\Http\Controllers\Api\V1\AttendanceController::class, 'clockOut']);
        Route::get('/attendances/today', [\App\Http\Controllers\Api\V1\AttendanceController::class, 'today']);

        // Mobile parity: reports (maks 93 hari)
        Route::get('/reports/sales', [\App\Http\Controllers\Api\V1\ReportController::class, 'sales']);
        Route::get('/reports/stock', [\App\Http\Controllers\Api\V1\ReportController::class, 'stock']);
        Route::get('/reports/finance', [\App\Http\Controllers\Api\V1\ReportController::class, 'finance']);

        // Mobile parity: katalog & operasional pelengkap
        Route::get('/brands', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'brands']);
        Route::post('/brands', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'storeBrand']);
        Route::get('/brands/{brand}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'showBrand']);
        Route::match(['put', 'patch'], '/brands/{brand}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateBrand']);
        Route::post('/brands/{brand}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateBrand']);
        Route::get('/units', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'units']);
        Route::post('/units', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'storeUnit']);
        Route::get('/units/{unit}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'showUnit']);
        Route::match(['put', 'patch'], '/units/{unit}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateUnit']);
        Route::post('/units/{unit}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateUnit']);
        Route::get('/serials', [\App\Http\Controllers\Api\V1\CatalogLookupController::class, 'serials']);
        Route::get('/gift-cards', [\App\Http\Controllers\Api\V1\CatalogLookupController::class, 'giftCards']);
        Route::get('/customer-groups', [\App\Http\Controllers\Api\V1\CatalogLookupController::class, 'customerGroups']);
        Route::get('/sales-targets', [\App\Http\Controllers\Api\V1\CatalogLookupController::class, 'salesTargets']);
        Route::get('/deliveries', [\App\Http\Controllers\Api\V1\FulfillmentController::class, 'deliveries']);
        Route::post('/deliveries/{delivery}/advance', [\App\Http\Controllers\Api\V1\FulfillmentController::class, 'advanceDelivery']);
        Route::get('/marketplace-orders', [\App\Http\Controllers\Api\V1\FulfillmentController::class, 'marketplaceOrders']);
        Route::get('/supplier-payables', [\App\Http\Controllers\Api\V1\PayableController::class, 'index']);
        Route::get('/supplier-payables/aging', [\App\Http\Controllers\Api\V1\PayableController::class, 'aging']);
        Route::post('/supplier-payables/{supplierPayable}/pay', [\App\Http\Controllers\Api\V1\PayableController::class, 'pay']);
        Route::get('/expenses', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'expenses']);
        Route::post('/expenses', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'storeExpense']);
        Route::get('/shifts', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'shifts']);

        // Payment Gateway
        Route::post('/payment/create', [PaymentGatewayController::class, 'createTransaction']);
        Route::post('/payment/status', [PaymentGatewayController::class, 'checkStatus']);
        Route::get('/payment/presets', [PaymentGatewayController::class, 'presets']);

        // API operasional 4 produk vertikal (database Product Tenant terisolasi).
        Route::middleware(EnsureCoreTenant::class)->group(function () {
            Route::get('/vertical/pos-resto/summary', [VerticalController::class, 'summary'])->defaults('product', 'pos-resto');
            Route::get('/vertical/pos-resto/menu', [VerticalController::class, 'restoMenu']);
            Route::post('/vertical/pos-resto/menu-items', [VerticalController::class, 'restoMenuStore']);
            Route::get('/vertical/pos-resto/tables', [VerticalController::class, 'restoTables']);
            Route::post('/vertical/pos-resto/tables', [VerticalController::class, 'restoTableStore']);
            Route::get('/vertical/pos-resto/orders', [VerticalController::class, 'restoOrders']);
            Route::post('/vertical/pos-resto/orders', [VerticalController::class, 'restoOrderStore']);
            Route::post('/vertical/pos-resto/orders/{order}/transition', [VerticalController::class, 'restoOrderTransition'])->whereNumber('order');
            Route::post('/vertical/pos-resto/orders/{order}/pay', [VerticalController::class, 'restoOrderPay'])->whereNumber('order');
            Route::post('/vertical/pos-resto/kitchen/{ticket}/transition', [VerticalController::class, 'restoKitchenTransition'])->whereNumber('ticket');

            Route::get('/vertical/pos-bengkel/summary', [VerticalController::class, 'summary'])->defaults('product', 'pos-bengkel');
            Route::get('/vertical/pos-bengkel/work-orders', [VerticalController::class, 'bengkelWorkOrders']);
            Route::post('/vertical/pos-bengkel/work-orders', [VerticalController::class, 'bengkelWorkOrderStore']);
            Route::post('/vertical/pos-bengkel/work-orders/{workOrder}/items', [VerticalController::class, 'bengkelWorkOrderAddItem'])->whereNumber('workOrder');
            Route::post('/vertical/pos-bengkel/work-orders/{workOrder}/transition', [VerticalController::class, 'bengkelWorkOrderTransition'])->whereNumber('workOrder');

            Route::get('/vertical/pos-laundry/summary', [VerticalController::class, 'summary'])->defaults('product', 'pos-laundry');
            Route::get('/vertical/pos-laundry/services', [VerticalController::class, 'laundryServices']);
            Route::post('/vertical/pos-laundry/services', [VerticalController::class, 'laundryServiceStore']);
            Route::get('/vertical/pos-laundry/orders', [VerticalController::class, 'laundryOrders']);
            Route::post('/vertical/pos-laundry/orders', [VerticalController::class, 'laundryOrderStore']);
            Route::post('/vertical/pos-laundry/orders/{order}/transition', [VerticalController::class, 'laundryOrderTransition'])->whereNumber('order');
            Route::post('/vertical/pos-laundry/orders/{order}/pickup', [VerticalController::class, 'laundryPickupStore'])->whereNumber('order');

            Route::get('/vertical/pos-apotek/summary', [VerticalController::class, 'summary'])->defaults('product', 'pos-apotek');
            Route::get('/vertical/pos-apotek/medicines', [VerticalController::class, 'apotekMedicines']);
            Route::post('/vertical/pos-apotek/medicines', [VerticalController::class, 'apotekMedicineStore']);
            Route::get('/vertical/pos-apotek/batches', [VerticalController::class, 'apotekBatches']);
            Route::post('/vertical/pos-apotek/batches', [VerticalController::class, 'apotekBatchStore']);
            Route::get('/vertical/pos-apotek/prescriptions', [VerticalController::class, 'apotekPrescriptions']);
            Route::post('/vertical/pos-apotek/prescriptions', [VerticalController::class, 'apotekPrescriptionStore']);
            Route::post('/vertical/pos-apotek/prescriptions/{prescription}/validate', [VerticalController::class, 'apotekPrescriptionValidate'])->whereNumber('prescription');
            Route::post('/vertical/pos-apotek/prescriptions/{prescription}/dispense', [VerticalController::class, 'apotekPrescriptionDispense'])->whereNumber('prescription');
            Route::get('/vertical/pos-apotek/expiring', [VerticalController::class, 'apotekExpiring']);
        });
    });
});

// Webhooks (no auth - called by payment gateways & marketplaces)
Route::prefix('v1/webhooks')->group(function () {
    Route::post('/{providerCode}', [PaymentGatewayController::class, 'webhook'])->middleware('throttle:30,1');
    Route::post('/marketplace/{platform}', [MarketplaceWebhookController::class, 'handle'])->middleware('throttle:30,1');
});
