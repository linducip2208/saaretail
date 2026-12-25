<?php

use App\Http\Controllers\Api\Core\CoreApiController;
use App\Http\Middleware\Saas\EnsureCoreTenant;
use App\Http\Middleware\Saas\EnsureProductEntitlement;
use Illuminate\Support\Facades\Route;

// Branding publik reseller/white-label (tanpa auth; untuk halaman publik & aplikasi).
Route::prefix('api/core/v1')->middleware(['api', 'throttle:120,1'])->group(function () {
    Route::get('/branding/resolve', [CoreApiController::class, 'brandingResolve']);
    Route::get('/branding/domain/{domain}', [CoreApiController::class, 'brandingByDomain']);
    Route::get('/branding/{code}', [CoreApiController::class, 'branding']);
    Route::get('/cms/pages/{slug}', [CoreApiController::class, 'cmsPage']);
    Route::get('/cms/banners', [CoreApiController::class, 'cmsBanners']);
    Route::get('/cms/posts', [CoreApiController::class, 'cmsPosts']);
    Route::get('/cms/posts/{slug}', [CoreApiController::class, 'cmsPost']);
    Route::get('/cms/categories', [CoreApiController::class, 'cmsCategories']);
    Route::get('/cms/faqs', [CoreApiController::class, 'cmsFaqs']);
    Route::get('/cms/testimonials', [CoreApiController::class, 'cmsTestimonials']);
    Route::get('/cms/menus/{key}', [CoreApiController::class, 'cmsMenu']);
    Route::get('/cms/settings', [CoreApiController::class, 'cmsSettings']);
    Route::get('/cms/sitemap', [CoreApiController::class, 'cmsSitemap']);
    Route::post('/leads', [CoreApiController::class, 'leadStore'])->middleware('throttle:10,1');
});

// Autentikasi API key company (server-to-server) untuk integrasi produk.
Route::prefix('api/core/v1/integration')->middleware(['api', \App\Http\Middleware\Saas\AuthenticateCompanyApiKey::class, 'throttle.core_api'])->group(function () {
    Route::get('/context', [CoreApiController::class, 'integrationContext']);
});

// API Core v1: kontrak integrasi produk di bawah satu domain tetap.
Route::prefix('api/core/v1')->middleware(['api', 'auth:api', EnsureCoreTenant::class, 'throttle.core_api'])->group(function () {
    Route::get('/contract', [CoreApiController::class, 'contract']);
    Route::get('/context', [CoreApiController::class, 'context']);
    Route::get('/subscription', [CoreApiController::class, 'subscription']);
    Route::get('/branches', [CoreApiController::class, 'branches']);
    Route::get('/warehouses', [CoreApiController::class, 'warehouses']);
    Route::get('/users', [CoreApiController::class, 'users']);
    Route::get('/rbac/roles', [CoreApiController::class, 'rbacRoles']);
    Route::get('/inventory/balances', [CoreApiController::class, 'inventoryBalances']);
    Route::get('/inventory/transfers', [CoreApiController::class, 'inventoryTransfers']);
    Route::get('/financial/summary', [CoreApiController::class, 'financialSummary']);
    Route::get('/reports/catalog', [CoreApiController::class, 'reportCatalog']);
    Route::get('/reports/metadata', [CoreApiController::class, 'reportMetadata']);
    Route::get('/products', [CoreApiController::class, 'products']);
    Route::get('/plans', [CoreApiController::class, 'plans']);
    Route::get('/product-plans', [CoreApiController::class, 'productPlans']);
    Route::get('/subscription/products', [CoreApiController::class, 'productSubscriptions']);
    Route::post('/subscription/products/quote', [CoreApiController::class, 'productPlanQuote']);
    Route::post('/subscription/products/subscribe', [CoreApiController::class, 'productPlanSubscribe']);
    Route::post('/subscription/products/{product}/change', [CoreApiController::class, 'productPlanChange']);
    Route::post('/subscription/products/{product}/branches', [CoreApiController::class, 'productBranchAdd']);
    Route::delete('/subscription/products/{product}/branches/{outlet}', [CoreApiController::class, 'productBranchRemove']);
    Route::post('/subscription/products/{product}/cancel', [CoreApiController::class, 'productSubscriptionCancel']);
    Route::get('/subscription/products/{product}/usage', [CoreApiController::class, 'productSubscriptionUsage']);
    Route::post('/subscription/products/{product}/schedule', [CoreApiController::class, 'productSubscriptionSchedule']);
    Route::delete('/subscription/products/{product}/schedule', [CoreApiController::class, 'productSubscriptionCancelSchedule']);
    Route::get('/product-tenants', [CoreApiController::class, 'productTenants']);
    Route::post('/product-tenants/{product}/provision', [CoreApiController::class, 'provisionProductTenant']);
    Route::get('/product-blueprints', [CoreApiController::class, 'productBlueprints']);
    Route::get('/product-blueprints/{product}', [CoreApiController::class, 'productBlueprint']);
    Route::post('/events', [CoreApiController::class, 'ingestEvent'])
        ->middleware(\App\Http\Middleware\Saas\EnsureProductEntitlement::class);
    Route::post('/products/{product}/activate', [CoreApiController::class, 'activateProduct']);
    Route::delete('/products/{product}', [CoreApiController::class, 'deactivateProduct']);
    Route::get('/health', [CoreApiController::class, 'health']);

    Route::post('/licenses/validate', [CoreApiController::class, 'validateLicense'])
        ->middleware(EnsureProductEntitlement::class);
});
