<?php

use App\Http\Controllers\Saas\AuditController;
use App\Http\Controllers\Saas\BackupController;
use App\Http\Controllers\Saas\BillingController;
use App\Http\Controllers\Saas\CmsController;
use App\Http\Controllers\Saas\LicenseController;
use App\Http\Controllers\Saas\MfaController;
use App\Http\Controllers\Saas\NotificationController;
use App\Http\Controllers\Saas\ProductBlueprintController;
use App\Http\Controllers\Saas\ProductController;
use App\Http\Controllers\Saas\ResellerController;
use App\Http\Controllers\Saas\ReportController;
use App\Http\Controllers\Saas\StaffController;
use App\Http\Controllers\Saas\SupportController;
use App\Http\Controllers\Saas\TenantController;
use App\Http\Middleware\Saas\EnsureSaasAdmin;
use Illuminate\Support\Facades\Route;

// Publik SaaS (central domain). Rute web agar session/error-bag tersedia.
Route::middleware('web')->group(function () {
    Route::get('/daftar', [\App\Http\Controllers\Saas\PublicController::class, 'registerForm'])->name('saas.register');
    Route::post('/daftar', [\App\Http\Controllers\Saas\PublicController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/verifikasi/{id}/{hash}', [\App\Http\Controllers\Saas\PublicController::class, 'verify'])
        ->name('saas.verify')->middleware('signed');
    Route::get('/.well-known/saas-domain-verification/{token}', [\App\Http\Controllers\Api\Core\CoreApiController::class, 'domainVerificationFile']);

    Route::get('/saas/masuk', [\App\Http\Controllers\Saas\AuthController::class, 'loginForm'])->name('saas.login');
    Route::post('/saas/masuk', [\App\Http\Controllers\Saas\AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/saas/keluar', [\App\Http\Controllers\Saas\AuthController::class, 'logout'])->name('saas.logout');

    // MFA Admin Platform (challenge sebelum login penuh).
    Route::get('/saas/mfa', [MfaController::class, 'challenge'])->name('saas.mfa.challenge');
    Route::post('/saas/mfa', [MfaController::class, 'verify'])->middleware('throttle:10,1')->name('saas.mfa.verify');
});

// Webhook pembayaran SaaS (HMAC, tanpa auth sesi).
Route::post('/api/v1/webhooks/saas/{provider}', [BillingController::class, 'webhook'])
    ->middleware('throttle:30,1');

// Panel SaaS (guard saas).
Route::prefix('saas')->name('saas.')->middleware(['web', 'auth:saas'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Saas\DashboardController::class, 'index'])->name('dashboard');

    // Keamanan akun admin (MFA + riwayat login).
    Route::get('/keamanan', [MfaController::class, 'manage'])->name('security');
    Route::post('/keamanan/mfa/aktifkan', [MfaController::class, 'enable'])->name('security.mfa.enable');
    Route::post('/keamanan/mfa/nonaktifkan', [MfaController::class, 'disable'])->name('security.mfa.disable');

    // Tenant (scoped owner/customer di controller; aksi superadmin divalidasi controller).
    Route::get('/tenants', [TenantController::class, 'index'])->name('tenants');
    Route::get('/tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
    Route::post('/tenants/{tenant}/retry', [TenantController::class, 'retry'])->name('tenants.retry');
    Route::post('/tenants/{tenant}/suspend', [TenantController::class, 'suspend'])->name('tenants.suspend');
    Route::post('/tenants/{tenant}/reactivate', [TenantController::class, 'reactivate'])->name('tenants.reactivate');
    Route::post('/tenants/{tenant}/subscription', [TenantController::class, 'changeSubscription'])->name('tenants.subscription');
    Route::post('/tenants/{tenant}/profile', [TenantController::class, 'updateProfile'])->name('tenants.profile');

    // Product Tenant (Company + Product + database terisolasi).
    Route::middleware('saas.can:tenants.manage')->group(function () {
        Route::get('/product-tenants', [\App\Http\Controllers\Saas\ProductTenantController::class, 'index'])->name('product-tenants');
        Route::post('/product-tenants', [\App\Http\Controllers\Saas\ProductTenantController::class, 'store'])->name('product-tenants.store');
        Route::get('/product-tenants/{productTenant}', [\App\Http\Controllers\Saas\ProductTenantController::class, 'show'])->name('product-tenants.show');
        Route::post('/product-tenants/{productTenant}/retry', [\App\Http\Controllers\Saas\ProductTenantController::class, 'retry'])->name('product-tenants.retry');
        Route::post('/product-tenants/{productTenant}/suspend', [\App\Http\Controllers\Saas\ProductTenantController::class, 'suspend'])->name('product-tenants.suspend');
        Route::post('/product-tenants/{productTenant}/reactivate', [\App\Http\Controllers\Saas\ProductTenantController::class, 'reactivate'])->name('product-tenants.reactivate');
        Route::post('/product-tenants/{productTenant}/health', [\App\Http\Controllers\Saas\ProductTenantController::class, 'health'])->name('product-tenants.health');
    });

    // Manajemen tenant lanjutan (permission tenants.manage).
    Route::middleware('saas.can:tenants.manage')->group(function () {
        Route::post('/tenants/{tenant}/archive', [TenantController::class, 'archive'])->name('tenants.archive');
        Route::post('/tenants/{tenant}/request-deletion', [TenantController::class, 'requestDeletion'])->name('tenants.deletion');
        Route::post('/tenants/{tenant}/products', [TenantController::class, 'activateProduct'])->name('tenants.products.activate');
        Route::delete('/tenants/{tenant}/products/{product}', [TenantController::class, 'deactivateProduct'])->name('tenants.products.deactivate');
        Route::post('/tenants/{tenant}/addons', [TenantController::class, 'activateAddon'])->name('tenants.addons.activate');
        Route::delete('/tenants/{tenant}/addons/{addon}', [TenantController::class, 'deactivateAddon'])->name('tenants.addons.deactivate');
        Route::post('/tenants/{tenant}/schedule-plan', [TenantController::class, 'schedulePlan'])->name('tenants.schedule');
    });

    // Product Management & Application Audit Dashboard.
    Route::middleware('saas.can:products.view')->group(function () {
        Route::get('/products', [ProductController::class, 'dashboard'])->name('products');
        Route::get('/products/list', [ProductController::class, 'index'])->name('products.list');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::get('/audits', [\App\Http\Controllers\Saas\ProductAuditController::class, 'index'])->name('audits');
    });
    Route::middleware('saas.can:products.manage')->group(function () {
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/status', [ProductController::class, 'transition'])->name('products.status');
        Route::post('/products/{product}/sync-repository', [ProductController::class, 'syncRepository'])->name('products.sync');
        Route::post('/products/{product}/versions', [ProductController::class, 'storeVersion'])->name('products.versions.store');
        Route::post('/products/{product}/integration', [ProductController::class, 'updateIntegration'])->name('products.integration');
    });
    Route::middleware('saas.can:products.audit')->group(function () {
        Route::get('/audits/create', [\App\Http\Controllers\Saas\ProductAuditController::class, 'create'])->name('audits.create');
        Route::post('/audits', [\App\Http\Controllers\Saas\ProductAuditController::class, 'store'])->name('audits.store');
        Route::post('/products/{product}/run-audit', [\App\Http\Controllers\Saas\ProductAuditController::class, 'runRepositoryAudit'])->name('products.audit.run');
    });
    // Product Domain Blueprint & readiness 5 produk POS.
    Route::middleware('saas.can:products.view')->group(function () {
        Route::get('/product-blueprints', [ProductBlueprintController::class, 'index'])->name('product-blueprints');
        Route::get('/product-blueprints/{product}', [ProductBlueprintController::class, 'show'])->name('product-blueprints.show');
    });
    Route::middleware('saas.can:products.manage')->group(function () {
        Route::post('/product-blueprints/seed', [ProductBlueprintController::class, 'seed'])->name('product-blueprints.seed');
        Route::post('/product-blueprints/{product}/features/{feature}', [ProductBlueprintController::class, 'updateFeature'])->name('product-blueprints.feature.update');
        Route::post('/product-blueprints/{product}/snapshot', [ProductBlueprintController::class, 'snapshot'])->name('product-blueprints.snapshot');
    });

    Route::middleware('saas.can:products.view')->group(function () {
        Route::get('/audits/{audit}', [\App\Http\Controllers\Saas\ProductAuditController::class, 'show'])->name('audits.show');
    });

    // License & device.
    Route::middleware('saas.can:products.manage')->group(function () {
        Route::get('/licenses', [LicenseController::class, 'index'])->name('licenses');
        Route::post('/tenants/{tenant}/licenses', [LicenseController::class, 'store'])->name('licenses.store');
        Route::post('/licenses/{license}/renew', [LicenseController::class, 'renew'])->name('licenses.renew');
        Route::post('/licenses/{license}/suspend', [LicenseController::class, 'suspend'])->name('licenses.suspend');
        Route::post('/licenses/{license}/revoke', [LicenseController::class, 'revoke'])->name('licenses.revoke');
        Route::post('/licenses/{license}/devices/{device}/revoke', [LicenseController::class, 'revokeDevice'])->name('licenses.devices.revoke');
    });

    // Server DB & infrastruktur.
    Route::middleware('saas.can:servers.manage')->group(function () {
        Route::get('/servers', [\App\Http\Controllers\Saas\ServerController::class, 'index'])->name('servers');
        Route::get('/antrian', [\App\Http\Controllers\Saas\QueueController::class, 'index'])->name('queue');
        Route::post('/antrian/{id}/retry', [\App\Http\Controllers\Saas\QueueController::class, 'retry'])->name('queue.retry');
        Route::delete('/antrian/{id}', [\App\Http\Controllers\Saas\QueueController::class, 'forget'])->name('queue.forget');
        Route::post('/servers', [\App\Http\Controllers\Saas\ServerController::class, 'store'])->name('servers.store');
        Route::patch('/servers/{server}', [\App\Http\Controllers\Saas\ServerController::class, 'update'])->name('servers.update');
    });

    // Plan: lihat (plans.view) & ubah (plans.manage).
    Route::middleware('saas.can:plans.view')->group(function () {
        Route::get('/plans', [\App\Http\Controllers\Saas\PlanController::class, 'index'])->name('plans');
        Route::get('/product-plans', [\App\Http\Controllers\Saas\ProductPlanController::class, 'index'])->name('product-plans');
    });
    Route::middleware('saas.can:plans.manage')->group(function () {
        Route::post('/product-plans', [\App\Http\Controllers\Saas\ProductPlanController::class, 'store'])->name('product-plans.store');
        Route::patch('/product-plans/{productPlan}', [\App\Http\Controllers\Saas\ProductPlanController::class, 'update'])->name('product-plans.update');
        Route::post('/plans', [\App\Http\Controllers\Saas\PlanController::class, 'store'])->name('plans.store');
        Route::patch('/plans/{plan}', [\App\Http\Controllers\Saas\PlanController::class, 'update'])->name('plans.update');
        Route::post('/plans/addons', [\App\Http\Controllers\Saas\PlanController::class, 'addonStore'])->name('plans.addons.store');
        Route::patch('/plans/addons/{addon}', [\App\Http\Controllers\Saas\PlanController::class, 'addonUpdate'])->name('plans.addons.update');
        Route::delete('/plans/addons/{addon}', [\App\Http\Controllers\Saas\PlanController::class, 'addonDestroy'])->name('plans.addons.destroy');
    });

    // Billing & finance.
    Route::middleware('saas.can:billing.view')->group(function () {
        Route::get('/billing', [BillingController::class, 'index'])->name('billing');
        Route::get('/billing/invoices/{invoice}/pdf', [BillingController::class, 'invoicePdf'])->name('billing.invoice.pdf');
        Route::get('/billing/export', [BillingController::class, 'exportInvoices'])->name('billing.export');
    });
    Route::middleware('saas.can:billing.manage')->group(function () {
        Route::post('/billing/invoices/{invoice}/pay', [BillingController::class, 'payInvoice'])->name('billing.pay');
        Route::post('/billing/invoices', [BillingController::class, 'storeInvoice'])->name('billing.invoice');
        Route::get('/payment-gateways', [\App\Http\Controllers\Saas\PaymentGatewayController::class, 'index'])->name('gateways');
        Route::post('/payment-gateways', [\App\Http\Controllers\Saas\PaymentGatewayController::class, 'store'])->name('gateways.store');
        Route::patch('/payment-gateways/{gateway}', [\App\Http\Controllers\Saas\PaymentGatewayController::class, 'update'])->name('gateways.update');
        Route::delete('/payment-gateways/{gateway}', [\App\Http\Controllers\Saas\PaymentGatewayController::class, 'destroy'])->name('gateways.destroy');
        Route::post('/billing/payments/{payment}/verify', [BillingController::class, 'verifyPayment'])->name('billing.verify');
        Route::post('/billing/payments/{payment}/refund', [BillingController::class, 'refundPayment'])->name('billing.refund');
        Route::post('/billing/coupons', [BillingController::class, 'storeCoupon'])->name('billing.coupons.store');
        Route::post('/billing/coupons/{coupon}/toggle', [BillingController::class, 'toggleCoupon'])->name('billing.coupons.toggle');
        Route::post('/wallets/topup', [BillingController::class, 'topupWallet'])->name('wallets.topup');
        Route::post('/billing/requests/{subscriptionRequest}/approve', [BillingController::class, 'approveRequest'])->name('billing.requests.approve');
        Route::post('/billing/requests/{subscriptionRequest}/reject', [BillingController::class, 'rejectRequest'])->name('billing.requests.reject');
    });

    // Report Center (platform).
    Route::middleware('saas.can:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/exports/{export}/download', [ReportController::class, 'downloadExport'])->name('reports.export.download');
        Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
        Route::post('/reports/{report}/export', [ReportController::class, 'exportAsync'])->name('reports.export');
        Route::post('/reports/{report}/schedule', [ReportController::class, 'schedule'])->name('reports.schedule');
    });

    // RBAC platform & template role industri.
    Route::middleware('saas.can:staff.manage')->group(function () {
        Route::get('/rbac', [\App\Http\Controllers\Saas\RbacController::class, 'index'])->name('rbac');
    });

    // Audit & monitoring.
    Route::middleware('saas.can:audit.view')->group(function () {
        Route::get('/audit', [\App\Http\Controllers\Saas\AuditController::class, 'index'])->name('audit');
    });
    Route::middleware('saas.can:monitoring.view')->group(function () {
        Route::get('/readiness', [\App\Http\Controllers\Saas\ReadinessController::class, 'index'])->name('readiness');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
        Route::post('/notifications/retry', [NotificationController::class, 'retryFailed'])->name('notifications.retry');
        Route::post('/notifications/templates', [NotificationController::class, 'storeTemplate'])->name('notifications.templates.store');
        Route::patch('/notifications/templates/{template}', [NotificationController::class, 'updateTemplate'])->name('notifications.templates.update');
        Route::delete('/notifications/templates/{template}', [NotificationController::class, 'destroyTemplate'])->name('notifications.templates.destroy');
    });

    // Backup & restore per tenant.
    Route::middleware('saas.can:servers.manage')->group(function () {
        Route::get('/backups', [BackupController::class, 'index'])->name('backups');
        Route::post('/backups/{tenant}/run', [BackupController::class, 'run'])->name('backups.run');
        Route::post('/backups/{tenant}/restore', [BackupController::class, 'restore'])->name('backups.restore');
    });

    // CMS & leads marketing.
    Route::middleware('saas.can:cms.manage')->group(function () {
        Route::get('/cms', [CmsController::class, 'index'])->name('cms');
Route::get('/cms/seo-audit', [CmsController::class, 'seoAudit'])->name('cms.seo-audit');
        Route::get('/cms/landing', [CmsController::class, 'landingEditor'])->name('cms.landing');
        Route::get('/cms/landing/analytics', [CmsController::class, 'landingAnalytics'])->name('cms.landing.analytics');
        Route::post('/cms/landing', [CmsController::class, 'landingUpdate'])->name('cms.landing.update');
        Route::post('/cms/landing/sections', [CmsController::class, 'landingSectionsUpdate'])->name('cms.landing.sections.update');
        Route::post('/cms/landing/assets', [CmsController::class, 'landingAssetsUpdate'])
            ->middleware('saas.can:cms.assets')->name('cms.landing.assets.update');
        Route::post('/cms/landing/contact-form', [CmsController::class, 'landingContactFormUpdate'])->name('cms.landing.contact-form.update');
        Route::post('/cms/landing/section-layout', [CmsController::class, 'landingSectionLayoutUpdate'])->name('cms.landing.section-layout.update');
        Route::post('/cms/landing/reset', [CmsController::class, 'landingReset'])->name('cms.landing.reset');
        Route::get('/cms/leads/export', [CmsController::class, 'leadExport'])->name('cms.leads.export');
        Route::post('/cms/pages', [CmsController::class, 'pageStore'])->name('cms.pages.store');
        Route::patch('/cms/pages/{page}', [CmsController::class, 'pageUpdate'])->name('cms.pages.update');
        Route::delete('/cms/pages/{page}', [CmsController::class, 'pageDestroy'])->name('cms.pages.destroy');
        Route::get('/cms/pages/{page}/preview', [CmsController::class, 'pagePreview'])->name('cms.pages.preview');
        Route::post('/cms/pages/{page}/revisions/{revision}/restore', [CmsController::class, 'pageRevisionRestore'])->name('cms.pages.revisions.restore');
        Route::post('/cms/categories', [CmsController::class, 'categoryStore'])->name('cms.categories.store');
        Route::patch('/cms/categories/{category}', [CmsController::class, 'categoryUpdate'])->name('cms.categories.update');
        Route::delete('/cms/categories/{category}', [CmsController::class, 'categoryDestroy'])->name('cms.categories.destroy');
        Route::post('/cms/posts', [CmsController::class, 'postStore'])->name('cms.posts.store');
        Route::patch('/cms/posts/{post}', [CmsController::class, 'postUpdate'])->name('cms.posts.update');
        Route::delete('/cms/posts/{post}', [CmsController::class, 'postDestroy'])->name('cms.posts.destroy');
        Route::post('/cms/posts/{post}/revisions/{revision}/restore', [CmsController::class, 'postRevisionRestore'])->name('cms.posts.revisions.restore');
        Route::post('/cms/faqs', [CmsController::class, 'faqStore'])->name('cms.faqs.store');
        Route::patch('/cms/faqs/{faq}', [CmsController::class, 'faqUpdate'])->name('cms.faqs.update');
        Route::delete('/cms/faqs/{faq}', [CmsController::class, 'faqDestroy'])->name('cms.faqs.destroy');
        Route::post('/cms/testimonials', [CmsController::class, 'testimonialStore'])->name('cms.testimonials.store');
        Route::patch('/cms/testimonials/{testimonial}', [CmsController::class, 'testimonialUpdate'])->name('cms.testimonials.update');
        Route::delete('/cms/testimonials/{testimonial}', [CmsController::class, 'testimonialDestroy'])->name('cms.testimonials.destroy');
        Route::post('/cms/menus', [CmsController::class, 'menuStore'])->name('cms.menus.store');
        Route::patch('/cms/menus/{menu}', [CmsController::class, 'menuUpdate'])->name('cms.menus.update');
        Route::delete('/cms/menus/{menu}', [CmsController::class, 'menuDestroy'])->name('cms.menus.destroy');
        Route::post('/cms/menu-items', [CmsController::class, 'menuItemStore'])->name('cms.menu-items.store');
        Route::delete('/cms/menu-items/{item}', [CmsController::class, 'menuItemDestroy'])->name('cms.menu-items.destroy');
        Route::post('/cms/media', [CmsController::class, 'mediaStore'])->name('cms.media.store');
        Route::delete('/cms/media/{medium}', [CmsController::class, 'mediaDestroy'])->name('cms.media.destroy');
        Route::post('/cms/settings', [CmsController::class, 'settingsUpdate'])->name('cms.settings.update');
        Route::post('/cms/banners', [CmsController::class, 'bannerStore'])->name('cms.banners.store');
        Route::patch('/cms/banners/{banner}', [CmsController::class, 'bannerUpdate'])->name('cms.banners.update');
        Route::delete('/cms/banners/{banner}', [CmsController::class, 'bannerDestroy'])->name('cms.banners.destroy');
        Route::post('/cms/redirects', [CmsController::class, 'redirectStore'])->name('cms.redirects.store');
        Route::patch('/cms/redirects/{redirect}', [CmsController::class, 'redirectUpdate'])->name('cms.redirects.update');
        Route::delete('/cms/redirects/{redirect}', [CmsController::class, 'redirectDestroy'])->name('cms.redirects.destroy');
        Route::patch('/cms/leads/{lead}', [CmsController::class, 'leadUpdate'])->name('cms.leads.update');
    });

    // Support Center.
    Route::middleware('saas.can:support.manage')->group(function () {
        Route::get('/support', [SupportController::class, 'index'])->name('support');
        Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->name('support.reply');
        Route::post('/support/{ticket}/update', [SupportController::class, 'update'])->name('support.update');
        Route::get('/support/{ticket}/messages/{message}/attachment', [SupportController::class, 'downloadAttachment'])->name('support.attachment');
        Route::post('/support/kb', [SupportController::class, 'kbStore'])->name('support.kb.store');
        Route::patch('/support/kb/{article}', [SupportController::class, 'kbUpdate'])->name('support.kb.update');
        Route::delete('/support/kb/{article}', [SupportController::class, 'kbDestroy'])->name('support.kb.destroy');
    });

    // Reseller, referral & white-label.
    Route::middleware('saas.can:resellers.manage')->group(function () {
        Route::get('/resellers', [ResellerController::class, 'index'])->name('resellers');
        Route::post('/resellers', [ResellerController::class, 'store'])->name('resellers.store');
        Route::patch('/resellers/{reseller}', [ResellerController::class, 'update'])->name('resellers.update');
        Route::post('/resellers/commissions/{commission}/approve', [ResellerController::class, 'approveCommission'])->name('resellers.commissions.approve');
        Route::post('/resellers/commissions/{commission}/pay', [ResellerController::class, 'payCommission'])->name('resellers.commissions.pay');
        Route::post('/resellers/payouts', [ResellerController::class, 'storePayout'])->name('resellers.payouts.store');
        Route::post('/resellers/auto-payout', [ResellerController::class, 'autoPayout'])->name('resellers.auto-payout');
        Route::post('/resellers/{reseller}/verify-domain', [ResellerController::class, 'verifyDomain'])->name('resellers.verify-domain');
    });

    // Staf admin & role/permission.
    Route::middleware('saas.can:staff.manage')->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::patch('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/roles/{role}/permissions', [StaffController::class, 'updateRolePermissions'])->name('staff.roles.permissions');
    });
});

// Dashboard reseller (guard saas + role reseller/superadmin).
Route::prefix('reseller')->name('reseller.')->middleware(['web', 'auth:saas', 'saas.reseller'])->group(function () {
    Route::get('/', [\App\Http\Controllers\ResellerDashboardController::class, 'index'])->name('dashboard');
});
