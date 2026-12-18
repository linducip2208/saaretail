<?php

use App\Http\Controllers\Api\Core\CoreApiController;
use App\Http\Middleware\Saas\EnsureCoreTenant;
use App\Http\Middleware\Saas\EnsureProductEntitlement;
use Illuminate\Support\Facades\Route;

// Branding publik reseller/white-label (tanpa auth; untuk halaman publik & aplikasi).
Route::prefix('api/core/v1')->middleware(['api', 'throttle:120,1'])->group(function () {
    Route::get('/branding/{code}', [CoreApiController::class, 'branding']);
    Route::get('/cms/pages/{slug}', [CoreApiController::class, 'cmsPage']);
    Route::get('/cms/banners', [CoreApiController::class, 'cmsBanners']);
    Route::post('/leads', [CoreApiController::class, 'leadStore'])->middleware('throttle:10,1');
});

// API Core v1: kontrak integrasi produk di bawah satu domain tetap.
Route::prefix('api/core/v1')->middleware(['api', 'auth:api', EnsureCoreTenant::class, 'throttle:120,1'])->group(function () {
    Route::get('/contract', [CoreApiController::class, 'contract']);
    Route::get('/context', [CoreApiController::class, 'context']);
    Route::get('/products', [CoreApiController::class, 'products']);
    Route::get('/plans', [CoreApiController::class, 'plans']);
    Route::get('/product-tenants', [CoreApiController::class, 'productTenants']);
    Route::post('/product-tenants/{product}/provision', [CoreApiController::class, 'provisionProductTenant']);
    Route::post('/events', [CoreApiController::class, 'ingestEvent'])
        ->middleware(\App\Http\Middleware\Saas\EnsureProductEntitlement::class);
    Route::post('/products/{product}/activate', [CoreApiController::class, 'activateProduct']);
    Route::delete('/products/{product}', [CoreApiController::class, 'deactivateProduct']);
    Route::get('/health', [CoreApiController::class, 'health']);

    Route::post('/licenses/validate', [CoreApiController::class, 'validateLicense'])
        ->middleware(EnsureProductEntitlement::class);
});
