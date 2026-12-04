<?php

use App\Http\Middleware\Saas\EnsureSaasAdmin;
use Illuminate\Support\Facades\Route;

// Publik SaaS (central domain). Rute web agar session/error-bag tersedia.
Route::middleware('web')->group(function () {
    Route::get('/daftar', [\App\Http\Controllers\Saas\PublicController::class, 'registerForm'])->name('saas.register');
    Route::post('/daftar', [\App\Http\Controllers\Saas\PublicController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/verifikasi/{id}/{hash}', [\App\Http\Controllers\Saas\PublicController::class, 'verify'])
        ->name('saas.verify')->middleware('signed');

    Route::get('/saas/masuk', [\App\Http\Controllers\Saas\AuthController::class, 'loginForm'])->name('saas.login');
    Route::post('/saas/masuk', [\App\Http\Controllers\Saas\AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/saas/keluar', [\App\Http\Controllers\Saas\AuthController::class, 'logout'])->name('saas.logout');
});

// Webhook pembayaran SaaS (HMAC, tanpa auth sesi).
Route::post('/api/v1/webhooks/saas/{provider}', [\App\Http\Controllers\Saas\BillingController::class, 'webhook'])
    ->middleware('throttle:30,1');

// Panel SaaS (guard saas; superadmin untuk operasional).
Route::prefix('saas')->name('saas.')->middleware(['web', 'auth:saas'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Saas\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/tenants', [\App\Http\Controllers\Saas\TenantController::class, 'index'])->name('tenants');
    Route::get('/tenants/{tenant}', [\App\Http\Controllers\Saas\TenantController::class, 'show'])->name('tenants.show');
    Route::post('/tenants/{tenant}/retry', [\App\Http\Controllers\Saas\TenantController::class, 'retry'])->name('tenants.retry');
    Route::post('/tenants/{tenant}/suspend', [\App\Http\Controllers\Saas\TenantController::class, 'suspend'])->name('tenants.suspend');
    Route::post('/tenants/{tenant}/reactivate', [\App\Http\Controllers\Saas\TenantController::class, 'reactivate'])->name('tenants.reactivate');
    Route::post('/tenants/{tenant}/subscription', [\App\Http\Controllers\Saas\TenantController::class, 'changeSubscription'])->name('tenants.subscription');

    Route::middleware(EnsureSaasAdmin::class)->group(function () {
        Route::get('/servers', [\App\Http\Controllers\Saas\ServerController::class, 'index'])->name('servers');
        Route::post('/servers', [\App\Http\Controllers\Saas\ServerController::class, 'store'])->name('servers.store');
        Route::patch('/servers/{server}', [\App\Http\Controllers\Saas\ServerController::class, 'update'])->name('servers.update');
        Route::get('/plans', [\App\Http\Controllers\Saas\PlanController::class, 'index'])->name('plans');
        Route::post('/plans', [\App\Http\Controllers\Saas\PlanController::class, 'store'])->name('plans.store');
        Route::patch('/plans/{plan}', [\App\Http\Controllers\Saas\PlanController::class, 'update'])->name('plans.update');
        Route::get('/billing', [\App\Http\Controllers\Saas\BillingController::class, 'index'])->name('billing');
        Route::post('/billing/invoices', [\App\Http\Controllers\Saas\BillingController::class, 'storeInvoice'])->name('billing.invoice');
        Route::post('/billing/payments/{payment}/verify', [\App\Http\Controllers\Saas\BillingController::class, 'verifyPayment'])->name('billing.verify');
        Route::get('/audit', [\App\Http\Controllers\Saas\AuditController::class, 'index'])->name('audit');
    });
});
