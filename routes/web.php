<?php

use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProgrammaticSeoController;
use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\SitemapController;
use App\Models\SystemSetting;
use App\Models\TaxInvoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', [App\Http\Controllers\Public\SaasLandingController::class, 'home'])->name('home');
Route::get('/produk', [App\Http\Controllers\Public\SaasLandingController::class, 'products'])->name('saas.products');
Route::get('/produk/{slug}', [App\Http\Controllers\Public\SaasLandingController::class, 'product'])->name('saas.product');
Route::get('/harga/{product?}', [App\Http\Controllers\Public\SaasLandingController::class, 'pricing'])->name('saas.pricing');
Route::get('/bandingkan-paket', [App\Http\Controllers\Public\SaasLandingController::class, 'pricing'])->name('saas.compare');
Route::get('/{slug}', [App\Http\Controllers\Public\SaasLandingController::class, 'page'])
    ->whereIn('slug', ['fitur', 'solusi', 'tentang', 'kontak'])->name('saas.page');
Route::post('/kontak', [App\Http\Controllers\Public\SaasLandingController::class, 'contactSubmit'])
    ->middleware('throttle:10,1')->name('saas.contact.submit');
Route::post('/newsletter', [App\Http\Controllers\Public\SaasLandingController::class, 'newsletterSubscribe'])
    ->middleware('throttle:5,1')->name('saas.newsletter.subscribe');
Route::get('/wawasan', [App\Http\Controllers\Public\SaasLandingController::class, 'insightIndex'])->name('saas.insights');
Route::get('/wawasan/{slug}', [App\Http\Controllers\Public\SaasLandingController::class, 'insightShow'])->name('saas.insight');
Route::get('/manifest.webmanifest', [App\Http\Controllers\Public\PwaController::class, 'manifest'])->name('pwa.manifest');

Route::get('/docs', [DocsController::class, 'index'])->name('docs');
Route::get('/docs/api', [ApiDocsController::class, 'index'])->name('docs.api');
Route::get('/docs/{section}', [DocsController::class, 'section'])->name('docs.section');
Route::get('/docs/{section}/{slug}', [DocsController::class, 'show'])->name('docs.show');

Route::get('/pos', [PosController::class, 'index'])->name('pos')->middleware('auth');
Route::get('/pos/csrf', [PosController::class, 'csrf'])->name('pos.csrf')->middleware('auth');

Route::get('/barcode/{code}', [BarcodeController::class, 'show'])->name('barcode.image');

Route::get('/pos/display', function () {
    $appName = SystemSetting::getAppName();

    return view('pos.customer-display', compact('appName'));
})->name('pos.display')->middleware('auth');

// Endpoint AJAX POS — hanya untuk kasir yang sudah login (dipakai halaman /pos
// dan customer display yang dibuka dari sesi kasir). Throttle membatasi scraping.
Route::get('/api/pos/products', [PosController::class, 'products'])->middleware(['auth', 'throttle:120,1']);
Route::get('/api/pos/barcode/{barcode}', [PosController::class, 'barcode'])->middleware(['auth', 'throttle:120,1']);
Route::get('/api/pos/display', [PosController::class, 'display'])->middleware(['auth', 'throttle:120,1']);
Route::post('/api/pos/validate-voucher', [PosController::class, 'validateVoucher'])->name('pos.validate-voucher')->middleware('auth');
Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout')->middleware('auth');
Route::get('/app/orders/{id}/receipt', [PosController::class, 'receipt'])->name('orders.receipt')->middleware('auth');
// Kompatibilitas: URL struk lama di bawah /admin dialihkan ke kanonis /app.
Route::get('/admin/orders/{id}/receipt', function (\Illuminate\Http\Request $request, $id) {
    $qs = $request->getQueryString();

    return redirect()->to('/app/orders/' . $id . '/receipt' . ($qs ? '?' . $qs : ''), 302);
})->middleware('auth');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-static.xml', [SitemapController::class, 'staticSitemap'])->name('sitemap.static');
Route::get('/sitemap-blog.xml', [SitemapController::class, 'blogSitemap'])->name('sitemap.blog');
Route::get('/sitemap-cms.xml', [SitemapController::class, 'cmsSitemap'])->name('sitemap.cms');
Route::get('/sitemap-pseo-{chunk}.xml', [SitemapController::class, 'pseoSitemap'])->name('sitemap.pseo')->where('chunk', '[0-9]+');
Route::get('/sitemap', [SitemapController::class, 'html'])->name('sitemap.html');
Route::get('/llms.txt', [SitemapController::class, 'llms'])->name('llms');
Route::get('/llms-full.txt', [SitemapController::class, 'llmsFull'])->name('llms.full');

Route::get('/export/laporan/penjualan', [ReportExportController::class, 'sales'])->name('export.sales')->middleware('auth');
Route::get('/export/laporan/penjualan-item', [ReportExportController::class, 'salesItems'])->name('export.sales.items')->middleware('auth');
Route::get('/export/laporan/penjualan-item/pdf', [ReportExportController::class, 'salesItemsPdf'])->name('export.sales.items.pdf')->middleware('auth');
Route::get('/export/laporan/penjualan/xlsx', [ReportExportController::class, 'salesXlsx'])->name('export.sales.xlsx')->middleware('auth');
Route::get('/export/laporan/penjualan-item/xlsx', [ReportExportController::class, 'salesItemsXlsx'])->name('export.sales.items.xlsx')->middleware('auth');
Route::get('/export/laporan/keuangan', [ReportExportController::class, 'financial'])->name('export.financial')->middleware('auth');
Route::get('/export/laporan/stok', [ReportExportController::class, 'stock'])->name('export.stock')->middleware('auth');
Route::get('/export/laporan/penjualan/pdf', [ReportExportController::class, 'salesPdf'])->name('export.sales.pdf')->middleware('auth');
Route::get('/export/laporan/keuangan/pdf', [ReportExportController::class, 'financialPdf'])->name('export.financial.pdf')->middleware('auth');
Route::get('/export/laporan/stok/pdf', [ReportExportController::class, 'stockPdf'])->name('export.stock.pdf')->middleware('auth');
Route::get('/export/laporan/laba-rugi', [ReportExportController::class, 'labaRugi'])->name('export.laba-rugi')->middleware('auth');
Route::get('/export/laporan/neraca', [ReportExportController::class, 'neraca'])->name('export.neraca')->middleware('auth');
Route::get('/export/laporan/pembatalan', [ReportExportController::class, 'cancelled'])->name('export.cancelled')->middleware('auth');
Route::get('/export/laporan/piutang', [ReportExportController::class, 'receivables'])->name('export.receivables')->middleware('auth');
Route::get('/export/laporan/profit', [ReportExportController::class, 'profit'])->name('export.profit')->middleware('auth');
Route::get('/export/laporan/profit/xlsx', [ReportExportController::class, 'profit'])->name('export.profit.xlsx')->middleware('auth');
Route::get('/export/laporan/stok-lambat', [ReportExportController::class, 'stockSlow'])->name('export.stock-slow')->middleware('auth');
Route::get('/export/laporan/arus-kas', [ReportExportController::class, 'cashflow'])->name('export.cashflow')->middleware('auth');
Route::get('/export/laporan/hutang-supplier', [ReportExportController::class, 'payables'])->name('export.payables')->middleware('auth');
Route::get('/export/laporan/pajak', [ReportExportController::class, 'tax'])->name('export.tax')->middleware('auth');
Route::get('/export/laporan/pelanggan', [ReportExportController::class, 'customers'])->name('export.customers')->middleware('auth');
Route::get('/export/laporan/promo', [ReportExportController::class, 'promo'])->name('export.promo')->middleware('auth');
Route::get('/export/laporan/komprehensif/xlsx', [ReportExportController::class, 'comprehensiveXlsx'])->name('export.comprehensive.xlsx')->middleware('auth');

// Progress generate foto produk ComfyUI (proteksi auth, auto-refresh 5 detik)
Route::get('/app/image-progress', function () {
    $dir = storage_path('app/public/products');
    $files = glob($dir . '/*.jpg') ?: [];
    usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
    $total = (int) \App\Models\Product::count() ?: 1000;
    $done = count($files);
    $prog = @json_decode(@file_get_contents($dir . '/_progress.json'), true) ?: [];
    $fail = (int) ($prog['fail'] ?? 0);
    $pct = $total > 0 ? round($done / $total * 100, 1) : 0;
    $latest = array_slice($files, 0, 20);
    $latest = array_map(fn ($f) => [
        'name' => pathinfo($f, PATHINFO_FILENAME),
        'url' => asset('storage/products/' . basename($f)),
    ], $latest);
    $lastFile = $files ? basename($files[0]) : '-';
    $lastTime = $files ? date('H:i:s', filemtime($files[0])) : '-';
    // ETA kasar: 7 detik/gambar
    $remaining = max(0, $total - $done);
    $etaMin = round($remaining * 7 / 60);
    $eta = $etaMin >= 60 ? floor($etaMin / 60) . ' jam ' . ($etaMin % 60) . ' mnt' : $etaMin . ' mnt';

    return view('image-progress', compact('done', 'total', 'fail', 'pct', 'latest', 'lastFile', 'lastTime', 'remaining', 'eta'));
})->middleware('auth')->name('image.progress');

// Kompatibilitas: URL progres lama di bawah /admin.
Route::redirect('/admin/image-progress', '/app/image-progress', 302);

// Tautan publik pelanggan vertikal (signed URL, tanpa login).
Route::middleware(['signed', 'throttle:60,1'])->group(function () {
    Route::get('/pesan/{productTenant}/{table}', [App\Http\Controllers\VerticalPublicController::class, 'restoMenu'])
        ->whereNumber('table')->name('vertical.public.resto');
    Route::post('/pesan/{productTenant}/{table}', [App\Http\Controllers\VerticalPublicController::class, 'restoOrder'])
        ->whereNumber('table')->name('vertical.public.resto.order');
    Route::get('/reservasi/{productTenant}', [App\Http\Controllers\VerticalPublicController::class, 'restoReservationForm'])
        ->name('vertical.public.resto.reservation');
    Route::post('/reservasi/{productTenant}', [App\Http\Controllers\VerticalPublicController::class, 'restoReservationStore'])
        ->name('vertical.public.resto.reservation.store');
    Route::get('/booking/{productTenant}', [App\Http\Controllers\VerticalPublicController::class, 'bengkelBookingForm'])
        ->name('vertical.public.bengkel.booking');
    Route::post('/booking/{productTenant}', [App\Http\Controllers\VerticalPublicController::class, 'bengkelBookingStore'])
        ->name('vertical.public.bengkel.booking.store');
    Route::get('/approval/{productTenant}/{workOrder}', [App\Http\Controllers\VerticalPublicController::class, 'bengkelApproval'])
        ->whereNumber('workOrder')->name('vertical.public.bengkel');
    Route::post('/approval/{productTenant}/{workOrder}', [App\Http\Controllers\VerticalPublicController::class, 'bengkelApprovalRespond'])
        ->whereNumber('workOrder')->name('vertical.public.bengkel.respond');
    Route::get('/tracking/{productTenant}/{order}', [App\Http\Controllers\VerticalPublicController::class, 'laundryTrack'])
        ->whereNumber('order')->name('vertical.public.laundry');
    Route::post('/push-token/{productTenant}', [App\Http\Controllers\VerticalPublicController::class, 'pushTokenRegister'])
        ->name('vertical.public.push-token');
});

Route::prefix('portal')->name('portal.')->group(function () {
    Route::middleware('guest:customer')->group(function () {
        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    });

    Route::middleware('auth:customer')->group(function () {
        Route::get('/', [PortalController::class, 'index'])->name('index');
        Route::post('/lookup', [PortalController::class, 'lookup'])->name('lookup');
        Route::get('/order/{id}', [PortalController::class, 'orderDetail'])->name('order');
        Route::get('/order/{id}/invoice', [PortalController::class, 'downloadInvoice'])->name('order.invoice');
        Route::post('/order/{id}/upload-proof', [PortalController::class, 'uploadProof'])->name('order.upload-proof');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});

// Public blog
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/feed.xml', [BlogController::class, 'feed'])->name('blog.feed');
Route::get('/blog/category/{slug}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// FAQ & Contact
Route::get('/faq', fn () => view('pages.faq'))->name('faq');
Route::get('/contact', fn () => view('pages.contact'))->name('contact');

// Legal (SEO + requirement AdSense/Play Store)
Route::get('/privacy', fn () => view('pages.privacy'))->name('privacy');
Route::get('/terms', fn () => view('pages.terms'))->name('terms');

// CMS white label public content (optional via cms_enabled setting)
Route::get('/halaman/{slug}', [\App\Http\Controllers\Public\CmsController::class, 'page'])->name('cms.page');
Route::get('/artikel/{slug}', [\App\Http\Controllers\Public\CmsController::class, 'article'])->name('cms.article');

// PSEO — Source code landing pages (high priority)
Route::get('/beli-aplikasi-pos', [ProgrammaticSeoController::class, 'staticPage'])->defaults('slug', 'beli-aplikasi-pos');
Route::get('/beli-source-code-pos', [ProgrammaticSeoController::class, 'staticPage'])->defaults('slug', 'beli-source-code-pos');
Route::get('/jual-source-code-pos', [ProgrammaticSeoController::class, 'staticPage'])->defaults('slug', 'jual-source-code-pos');
Route::get('/harga-source-code-pos', [ProgrammaticSeoController::class, 'staticPage'])->defaults('slug', 'harga-source-code-pos');
Route::get('/source-code-aplikasi-pos', [ProgrammaticSeoController::class, 'staticPage'])->defaults('slug', 'source-code-aplikasi-pos');

// PSEO — Comparison, alternatives & best-of (standar wajib)
Route::get('/bandingkan/{slug}', [ProgrammaticSeoController::class, 'compare'])
    ->where('slug', '[a-z0-9-]+-vs-[a-z0-9-]+')->name('pseo.compare');
Route::get('/compare/{slug}', [ProgrammaticSeoController::class, 'compare'])
    ->where('slug', '[a-z0-9-]+-vs-[a-z0-9-]+')->name('pseo.compare-en');
Route::get('/alternatif-{slug}', [ProgrammaticSeoController::class, 'alternatives'])->name('pseo.alternatives-to');
Route::get('/alternatives-to-{slug}', [ProgrammaticSeoController::class, 'alternatives'])->name('pseo.alternatives-to-en');
Route::get('/best-{slug}', [ProgrammaticSeoController::class, 'bestCategory'])->name('pseo.best-category');
Route::get('/aplikasi-pos-terbaik-untuk-{slug}', [ProgrammaticSeoController::class, 'bestCategory'])->name('pseo.best-category-id');

// PSEO — City-based patterns
Route::get('/aplikasi-pos-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-pos')->name('pseo.city');
Route::get('/software-kasir-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'software-kasir');
Route::get('/sistem-kasir-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'sistem-kasir');
Route::get('/program-kasir-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'program-kasir');
Route::get('/aplikasi-toko-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-toko');
Route::get('/aplikasi-kasir-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-kasir');
Route::get('/point-of-sale-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'point-of-sale');
Route::get('/pos-system-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'pos-system');

// PSEO — Source code buying intent
Route::get('/source-code-pos-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'source-code-pos');
Route::get('/beli-aplikasi-pos-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'beli-aplikasi-pos');
Route::get('/beli-source-code-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'beli-source-code');
Route::get('/harga-source-code-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'harga-source-code');
Route::get('/jual-aplikasi-kasir-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'jual-aplikasi-kasir');
Route::get('/aplikasi-pos-murah-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-pos-murah');
Route::get('/aplikasi-pos-terbaik-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-pos-terbaik');
Route::get('/aplikasi-pos-terjangkau-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-pos-terjangkau');
Route::get('/rekomendasi-aplikasi-pos-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'rekomendasi-aplikasi-pos');
Route::get('/review-aplikasi-pos-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'review-aplikasi-pos');
Route::get('/cara-memilih-pos-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'cara-memilih-pos');
Route::get('/tips-memilih-kasir-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'tips-memilih-kasir');
Route::get('/daftar-aplikasi-pos-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'daftar-aplikasi-pos');
Route::get('/pos-cloud-vs-lokal-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'pos-cloud-vs-lokal');
Route::get('/aplikasi-pos-vs-manual-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-pos-vs-manual');

// PSEO — Industry patterns
Route::get('/aplikasi-pos-untuk-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-pos-untuk');
Route::get('/software-kasir-untuk-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'software-kasir-untuk');
Route::get('/pos-untuk-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'pos-untuk');

// PSEO — Feature patterns
Route::get('/aplikasi-kasir-dengan-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-kasir-dengan');
Route::get('/pos-dengan-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'pos-dengan');
Route::get('/sistem-kasir-dengan-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'sistem-kasir-dengan');

// PSEO — City+Feature combo (2-part slug)
Route::get('/aplikasi-pos-fitur-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-pos-fitur')
    ->where('slug', '[a-z0-9-]+-[a-z0-9-]+');
Route::get('/software-kasir-fitur-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'software-kasir-fitur')
    ->where('slug', '[a-z0-9-]+-[a-z0-9-]+');
Route::get('/source-code-pos-fitur-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'source-code-pos-fitur')
    ->where('slug', '[a-z0-9-]+-[a-z0-9-]+');
Route::get('/beli-aplikasi-pos-fitur-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'beli-aplikasi-pos-fitur')
    ->where('slug', '[a-z0-9-]+-[a-z0-9-]+');

// PSEO — City+Industry combo (2-part slug)
Route::get('/aplikasi-pos-industri-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'aplikasi-pos-industri')
    ->where('slug', '[a-z0-9-]+-[a-z0-9-]+');
Route::get('/software-kasir-industri-{slug}', [ProgrammaticSeoController::class, 'page'])->defaults('pattern', 'software-kasir-industri')
    ->where('slug', '[a-z0-9-]+-[a-z0-9-]+');

Route::get('/robots.txt', function () {
    $content = "User-agent: *\n";
    $content .= "Allow: /\$\n";
    $content .= "Allow: /portal\n";
    $content .= "Allow: /docs\n";
    $content .= "Allow: /blog\n";
    $content .= "Allow: /faq\n";
    $content .= "Allow: /contact\n";
    $content .= "Allow: /privacy\n";
    $content .= "Allow: /terms\n";
    $content .= "Allow: /halaman/\n";
    $content .= "Allow: /artikel/\n";
    $content .= "Allow: /beli-\n";
    $content .= "Allow: /jual-\n";
    $content .= "Allow: /harga-\n";
    $content .= "Allow: /source-code-\n";
    $content .= "Allow: /best-\n";
    $content .= "Allow: /bandingkan/\n";
    $content .= "Allow: /compare/\n";
    $content .= "Allow: /alternatif-\n";
    $content .= "Allow: /alternatives-to-\n";
    $content .= "Allow: /aplikasi-pos-\n";
    $content .= "Allow: /aplikasi-kasir-\n";
    $content .= "Allow: /aplikasi-toko-\n";
    $content .= "Allow: /software-kasir-\n";
    $content .= "Allow: /sistem-kasir-\n";
    $content .= "Allow: /program-kasir-\n";
    $content .= "Allow: /point-of-sale-\n";
    $content .= "Allow: /pos-\n";
    $content .= "Allow: /daftar-\n";
    $content .= "Allow: /rekomendasi-\n";
    $content .= "Allow: /tips-\n";
    $content .= "Allow: /cara-\n";
    $content .= "Allow: /review-\n";
    $content .= "Allow: /marketing/\n";
    $content .= "Disallow: /admin\n";
    $content .= "Disallow: /api\n";
    $content .= "Disallow: /__pair\n";
    $content .= "Disallow: /webhooks\n";
    $content .= "Sitemap: ".url('/sitemap.xml')."\n";
    $content .= "\n";
    $content .= "# AI crawlers: ringkasan resmi tersedia di /llms.txt (ringkas) dan /llms-full.txt (lengkap)\n";
    $content .= "User-agent: GPTBot\n";
    $content .= "Allow: /\n";
    $content .= "User-agent: ChatGPT-User\n";
    $content .= "Allow: /\n";
    $content .= "User-agent: ClaudeBot\n";
    $content .= "Allow: /\n";
    $content .= "User-agent: Google-Extended\n";
    $content .= "Allow: /\n";
    $content .= "User-agent: CCBot\n";
    $content .= "Allow: /\n";

    return response($content, 200)
        ->header('Content-Type', 'text/plain; charset=utf-8');
})->name('robots');

Route::get('/tax-invoice/{taxInvoice}/pdf', function (TaxInvoice $taxInvoice) {
    $pdf = Pdf::loadView('pdf.tax-invoice', compact('taxInvoice'));

    return $pdf->download('faktur-pajak-'.$taxInvoice->invoice_number.'.pdf');
})->name('tax-invoice.pdf')->middleware('auth');

Route::get('/login', [App\Http\Controllers\CentralAuthController::class, 'showLogin'])->name('login');

Route::post('/login', [App\Http\Controllers\CentralAuthController::class, 'login'])->middleware('throttle:10,1');

// SSO OIDC (opsional; aktif hanya bila SAAS_OIDC_ENABLED=true).
Route::get('/auth/oidc', [App\Http\Controllers\OidcAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.oidc.redirect');
Route::get('/auth/oidc/callback', [App\Http\Controllers\OidcAuthController::class, 'callback'])->middleware('throttle:20,1')->name('auth.oidc.callback');

// Pemilihan toko pasca-login (multi-membership).
Route::get('/pilih-toko', [App\Http\Controllers\CentralAuthController::class, 'showPicker'])->middleware('throttle:30,1')->name('tenant.pick');
Route::post('/pilih-toko', [App\Http\Controllers\CentralAuthController::class, 'pick'])->middleware('throttle:10,1')->name('tenant.pick.store');

// Lanjutan terpadu pasca-login/MFA/verifikasi.
Route::get('/lanjut', [App\Http\Controllers\CentralAuthController::class, 'lanjut'])->name('tenant.continue');

// Verifikasi email identitas pusat.
Route::get('/verifikasi-email', [App\Http\Controllers\CentralVerifyController::class, 'notice'])->name('central.verification.notice');
Route::post('/verifikasi-email/kirim', [App\Http\Controllers\CentralVerifyController::class, 'resend'])->middleware('throttle:6,1')->name('central.verification.send');
Route::get('/verifikasi-email/{id}/{hash}', [App\Http\Controllers\CentralVerifyController::class, 'verify'])->middleware('signed')->name('central.verification.verify');

// MFA/TOTP identitas pusat.
Route::get('/mfa', [App\Http\Controllers\CentralMfaController::class, 'challenge'])->name('central.mfa.challenge');
Route::post('/mfa', [App\Http\Controllers\CentralMfaController::class, 'verify'])->middleware('throttle:10,1')->name('central.mfa.verify');
Route::get('/mfa/kelola', [App\Http\Controllers\CentralMfaController::class, 'manage'])->middleware('auth:central')->name('central.mfa.manage');
Route::post('/mfa/aktifkan', [App\Http\Controllers\CentralMfaController::class, 'enable'])->middleware('auth:central')->name('central.mfa.enable');
Route::post('/mfa/nonaktifkan', [App\Http\Controllers\CentralMfaController::class, 'disable'])->middleware('auth:central')->name('central.mfa.disable');
Route::post('/mfa/keluar-semua-perangkat', [App\Http\Controllers\CentralMfaController::class, 'logoutOthers'])->middleware('auth:central')->name('central.mfa.logout_others');

// Reset password identitas pusat.
Route::get('/lupa-password', [App\Http\Controllers\CentralPasswordController::class, 'requestForm'])->middleware('guest:central')->name('central.password.request');
Route::post('/lupa-password', [App\Http\Controllers\CentralPasswordController::class, 'sendLink'])->middleware('throttle:6,1')->name('central.password.email');
Route::get('/atur-ulang-password/{token}', [App\Http\Controllers\CentralPasswordController::class, 'resetForm'])->middleware('guest:central')->name('central.password.reset');
Route::post('/atur-ulang-password', [App\Http\Controllers\CentralPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('central.password.update');

// URL kanonis platform (panel superadmin SaaS) — implementasi tetap /saas.
Route::redirect('/platform', '/saas', 301);
Route::redirect('/platform/tenants', '/saas/tenants', 301);
Route::redirect('/platform/billing', '/saas/billing', 301);
Route::redirect('/platform/servers', '/saas/servers', 301);
Route::redirect('/platform/plans', '/saas/plans', 301);
Route::redirect('/platform/audit', '/saas/audit', 301);

// Undangan anggota toko (butuh login web; otorisasi create-sistem di controller).
Route::middleware('auth')->group(function () {
    Route::get('/app/team/undangan', [\App\Http\Controllers\TeamInvitationController::class, 'index'])->name('team.invitations');
    Route::post('/app/team/undangan', [\App\Http\Controllers\TeamInvitationController::class, 'store'])->name('team.invitations.store');
    Route::post('/app/team/undangan/{invitation}/batal', [\App\Http\Controllers\TeamInvitationController::class, 'revoke'])->name('team.invitations.revoke');
});
Route::get('/undangan/{token}', [\App\Http\Controllers\TeamInvitationController::class, 'acceptForm'])->name('invitations.accept');
Route::post('/undangan/{token}', [\App\Http\Controllers\TeamInvitationController::class, 'accept'])->middleware('throttle:10,1')->name('invitations.accept.store');
Route::post('/logout', function (\Illuminate\Http\Request $request) {
    app(\App\Services\Saas\LoginHistoryService::class)->record(
        'central', Auth::guard('central')->id(), Auth::guard('central')->user()?->email,
        'logout', true, $request->session()->get('tenant_id'), $request
    );
    Auth::logout();
    Auth::guard('central')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/login')->withoutCookie('tenant_slug');
})->name('logout')->middleware('auth');

Route::get('/app', [App\Http\Controllers\RetailDashboardController::class, 'index'])->name('tillora.dashboard')->middleware('auth');

// Tenant Dashboard SaaS: profil perusahaan, cabang, produk, langganan, usage.
Route::prefix('/app/workspace')->middleware('auth')->name('workspace.')->group(function () {
    Route::get('/', [App\Http\Controllers\TenantWorkspaceController::class, 'index'])->name('index');
    Route::post('/products/{product}/activate', [App\Http\Controllers\TenantWorkspaceController::class, 'activateProduct'])->name('products.activate');
    Route::get('/plans', [App\Http\Controllers\TenantPlanController::class, 'index'])->name('plans');
    Route::post('/plans/subscribe', [App\Http\Controllers\TenantPlanController::class, 'subscribe'])->name('plans.subscribe');
    Route::post('/plans/{product}/change', [App\Http\Controllers\TenantPlanController::class, 'changePlan'])->name('plans.change');
    Route::post('/plans/{product}/branches', [App\Http\Controllers\TenantPlanController::class, 'addBranch'])->name('plans.branches.add');
    Route::delete('/plans/{product}/branches/{outlet}', [App\Http\Controllers\TenantPlanController::class, 'removeBranch'])->name('plans.branches.remove');
    Route::post('/plans/{product}/cancel', [App\Http\Controllers\TenantPlanController::class, 'cancel'])->name('plans.cancel');
    Route::post('/plans/{product}/sync', [App\Http\Controllers\TenantPlanController::class, 'sync'])->name('plans.sync');
    Route::post('/plans/{product}/schedule', [App\Http\Controllers\TenantPlanController::class, 'scheduleChange'])->name('plans.schedule');
    Route::delete('/plans/{product}/schedule', [App\Http\Controllers\TenantPlanController::class, 'cancelSchedule'])->name('plans.schedule.cancel');
    Route::post('/products/{product}/deactivate', [App\Http\Controllers\TenantWorkspaceController::class, 'deactivateProduct'])->name('products.deactivate');
    Route::post('/branches', [App\Http\Controllers\TenantWorkspaceController::class, 'storeBranch'])->name('branches.store');
    Route::post('/branches/{outlet}/products', [App\Http\Controllers\TenantWorkspaceController::class, 'updateBranchProducts'])->name('branches.products');
    Route::post('/subscription-request', [App\Http\Controllers\TenantWorkspaceController::class, 'requestPlan'])->name('subscription.request');
    Route::post('/addons/purchase', [App\Http\Controllers\TenantWorkspaceController::class, 'purchaseAddon'])->name('addons.purchase');
    Route::post('/checkout', [App\Http\Controllers\TenantWorkspaceController::class, 'checkout'])->name('checkout');
    Route::post('/product-tenants/{product}/provision', [App\Http\Controllers\TenantWorkspaceController::class, 'provisionProductTenant'])->name('product-tenants.provision');
    Route::post('/webhooks', [App\Http\Controllers\TenantWorkspaceController::class, 'storeWebhook'])->name('webhooks.store');
    Route::post('/webhooks/{webhook}/toggle', [App\Http\Controllers\TenantWorkspaceController::class, 'toggleWebhook'])->name('webhooks.toggle');
    Route::post('/webhooks/{webhook}/rotate', [App\Http\Controllers\TenantWorkspaceController::class, 'rotateWebhook'])->name('webhooks.rotate');
    Route::delete('/webhooks/{webhook}', [App\Http\Controllers\TenantWorkspaceController::class, 'destroyWebhook'])->name('webhooks.destroy');
    Route::post('/api-keys', [App\Http\Controllers\TenantWorkspaceController::class, 'storeApiKey'])->name('api-keys.store');
    Route::post('/api-keys/{apiKey}/revoke', [App\Http\Controllers\TenantWorkspaceController::class, 'revokeApiKey'])->name('api-keys.revoke');
    Route::post('/warehouses', [App\Http\Controllers\TenantWorkspaceController::class, 'storeWarehouse'])->name('warehouses.store');
    Route::post('/company-profile', [App\Http\Controllers\TenantWorkspaceController::class, 'updateCompanyProfile'])->name('company-profile.update');
    Route::post('/branding', [App\Http\Controllers\TenantWorkspaceController::class, 'updateBranding'])->name('branding.update');
    Route::post('/branding/verify-domain', [App\Http\Controllers\TenantWorkspaceController::class, 'verifyBrandingDomain'])->name('branding.verify-domain');
    Route::post('/notifications/preferences', [App\Http\Controllers\TenantWorkspaceController::class, 'updateNotificationPreferences'])->name('notifications.preferences');
    Route::get('/support', [App\Http\Controllers\TenantSupportController::class, 'index'])->name('support');
    Route::get('/reports', [App\Http\Controllers\TenantReportController::class, 'index'])->name('reports');
    Route::get('/reports/exports/{export}/download', [App\Http\Controllers\TenantReportController::class, 'downloadExport'])->name('reports.export.download');
    Route::get('/reports/{report}', [App\Http\Controllers\TenantReportController::class, 'show'])->name('reports.show');
    Route::post('/reports/{report}/export', [App\Http\Controllers\TenantReportController::class, 'exportAsync'])->name('reports.export');
    Route::post('/reports/{report}/schedule', [App\Http\Controllers\TenantReportController::class, 'schedule'])->name('reports.schedule');
    Route::post('/support', [App\Http\Controllers\TenantSupportController::class, 'store'])->name('support.store');
    Route::get('/support/{ticket}', [App\Http\Controllers\TenantSupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [App\Http\Controllers\TenantSupportController::class, 'reply'])->name('support.reply');
    Route::post('/support/{ticket}/close', [App\Http\Controllers\TenantSupportController::class, 'close'])->name('support.close');
    Route::get('/support/{ticket}/messages/{message}/attachment', [App\Http\Controllers\TenantSupportController::class, 'downloadAttachment'])->name('support.attachment');
    Route::get('/kb/{article}', [App\Http\Controllers\TenantSupportController::class, 'article'])->name('kb.show');
});

// UI operasional 4 produk vertikal (database Product Tenant terisolasi).
Route::prefix('/app/workspace/vertical')->middleware('auth')->name('workspace.vertical.')->group(function () {
    Route::get('/{product}', [App\Http\Controllers\TenantVerticalController::class, 'show'])->where('product', 'pos-resto|pos-bengkel|pos-laundry|pos-apotek')->name('show');

    Route::prefix('pos-resto')->name('resto.')->group(function () {
        Route::post('/tables', [App\Http\Controllers\TenantVerticalController::class, 'restoTableStore'])->name('table.store');
        Route::post('/menu-items', [App\Http\Controllers\TenantVerticalController::class, 'restoMenuStore'])->name('menu.store');
        Route::post('/orders', [App\Http\Controllers\TenantVerticalController::class, 'restoOrderStore'])->name('order.store');
        Route::post('/orders/{order}/transition', [App\Http\Controllers\TenantVerticalController::class, 'restoOrderTransition'])->whereNumber('order')->name('order.transition');
        Route::post('/orders/{order}/pay', [App\Http\Controllers\TenantVerticalController::class, 'restoOrderPay'])->whereNumber('order')->name('order.pay');
        Route::post('/kitchen/{ticket}/transition', [App\Http\Controllers\TenantVerticalController::class, 'restoKitchenTransition'])->whereNumber('ticket')->name('kitchen.transition');
        Route::post('/reservations/{reservation}/status', [App\Http\Controllers\TenantVerticalController::class, 'restoReservationStatus'])->whereNumber('reservation')->name('reservation.status');
        Route::get('/tables/{table}/qr', [App\Http\Controllers\TenantVerticalController::class, 'restoTableQr'])->whereNumber('table')->name('table.qr');
    });
    Route::prefix('pos-bengkel')->name('bengkel.')->group(function () {
        Route::post('/work-orders', [App\Http\Controllers\TenantVerticalController::class, 'bengkelWorkOrderStore'])->name('work-order.store');
        Route::post('/work-orders/{workOrder}/items', [App\Http\Controllers\TenantVerticalController::class, 'bengkelAddItem'])->whereNumber('workOrder')->name('work-order.item');
        Route::post('/work-orders/{workOrder}/transition', [App\Http\Controllers\TenantVerticalController::class, 'bengkelTransition'])->whereNumber('workOrder')->name('work-order.transition');
        Route::post('/bookings/{booking}/confirm', [App\Http\Controllers\TenantVerticalController::class, 'bengkelBookingConfirm'])->whereNumber('booking')->name('booking.confirm');
        Route::post('/bookings/{booking}/convert', [App\Http\Controllers\TenantVerticalController::class, 'bengkelBookingConvert'])->whereNumber('booking')->name('booking.convert');
        Route::post('/bookings/{booking}/cancel', [App\Http\Controllers\TenantVerticalController::class, 'bengkelBookingCancel'])->whereNumber('booking')->name('booking.cancel');
        Route::get('/booking-qr', [App\Http\Controllers\TenantVerticalController::class, 'bengkelBookingQr'])->name('booking.qr');
        Route::get('/work-orders/{workOrder}/qr', [App\Http\Controllers\TenantVerticalController::class, 'bengkelWorkOrderQr'])->whereNumber('workOrder')->name('work-order.qr');
    });
    Route::prefix('pos-laundry')->name('laundry.')->group(function () {
        Route::post('/services', [App\Http\Controllers\TenantVerticalController::class, 'laundryServiceStore'])->name('service.store');
        Route::post('/orders', [App\Http\Controllers\TenantVerticalController::class, 'laundryOrderStore'])->name('order.store');
        Route::post('/orders/{order}/transition', [App\Http\Controllers\TenantVerticalController::class, 'laundryTransition'])->whereNumber('order')->name('order.transition');
        Route::post('/orders/{order}/pickup', [App\Http\Controllers\TenantVerticalController::class, 'laundryPickupStore'])->whereNumber('order')->name('order.pickup');
        Route::get('/orders/{order}/qr', [App\Http\Controllers\TenantVerticalController::class, 'laundryOrderQr'])->whereNumber('order')->name('order.qr');
    });
    Route::prefix('pos-apotek')->name('apotek.')->group(function () {
        Route::post('/medicines', [App\Http\Controllers\TenantVerticalController::class, 'apotekMedicineStore'])->name('medicine.store');
        Route::post('/batches', [App\Http\Controllers\TenantVerticalController::class, 'apotekBatchStore'])->name('batch.store');
        Route::post('/prescriptions', [App\Http\Controllers\TenantVerticalController::class, 'apotekPrescriptionStore'])->name('prescription.store');
        Route::post('/prescriptions/{prescription}/validate', [App\Http\Controllers\TenantVerticalController::class, 'apotekValidate'])->whereNumber('prescription')->name('prescription.validate');
        Route::post('/prescriptions/{prescription}/dispense', [App\Http\Controllers\TenantVerticalController::class, 'apotekDispense'])->whereNumber('prescription')->name('prescription.dispense');
        Route::post('/interactions', [App\Http\Controllers\TenantVerticalController::class, 'apotekInteractionStore'])->name('interaction.store');
        Route::delete('/interactions/{interaction}', [App\Http\Controllers\TenantVerticalController::class, 'apotekInteractionDestroy'])->whereNumber('interaction')->name('interaction.destroy');
        Route::post('/batches/{batch}/recall', [App\Http\Controllers\TenantVerticalController::class, 'apotekBatchRecall'])->whereNumber('batch')->name('batch.recall');
        Route::post('/batches/{batch}/unrecall', [App\Http\Controllers\TenantVerticalController::class, 'apotekBatchUnrecall'])->whereNumber('batch')->name('batch.unrecall');
    });
});
Route::get('/tillora/{any}', fn ($any) => redirect('/app/'.$any))->where('any', '.*');

// CRUD Finance di UI Tillora (akun, jurnal, biaya, anggaran, aset, ...).
Route::prefix('/app/finance')->middleware('auth')->name('finance.')->group(function () {
    Route::get('/accounts/baru', [App\Http\Controllers\FinanceController::class, 'accountCreate'])->name('accounts.create');
    Route::post('/accounts', [App\Http\Controllers\FinanceController::class, 'accountStore'])->name('accounts.store');
    Route::get('/accounts/{account}/ubah', [App\Http\Controllers\FinanceController::class, 'accountEdit'])->name('accounts.edit');
    Route::put('/accounts/{account}', [App\Http\Controllers\FinanceController::class, 'accountUpdate'])->name('accounts.update');
    Route::delete('/accounts/{account}', [App\Http\Controllers\FinanceController::class, 'accountDestroy'])->name('accounts.destroy');

    Route::get('/journals/baru', [App\Http\Controllers\FinanceController::class, 'journalCreate'])->name('journals.create');
    Route::post('/journals', [App\Http\Controllers\FinanceController::class, 'journalStore'])->name('journals.store');
    Route::get('/journals/{journal}/ubah', [App\Http\Controllers\FinanceController::class, 'journalEdit'])->name('journals.edit');
    Route::put('/journals/{journal}', [App\Http\Controllers\FinanceController::class, 'journalUpdate'])->name('journals.update');
    Route::delete('/journals/{journal}', [App\Http\Controllers\FinanceController::class, 'journalDestroy'])->name('journals.destroy');
    Route::post('/journals/{journal}/posting', [App\Http\Controllers\FinanceController::class, 'journalPost'])->name('journals.post');
    Route::post('/journals/{journal}/void', [App\Http\Controllers\FinanceController::class, 'journalVoid'])->name('journals.void');

    Route::get('/expenses/baru', [App\Http\Controllers\FinanceController::class, 'expenseCreate'])->name('expenses.create');
    Route::post('/expenses', [App\Http\Controllers\FinanceController::class, 'expenseStore'])->name('expenses.store');
    Route::get('/expenses/{expense}/ubah', [App\Http\Controllers\FinanceController::class, 'expenseEdit'])->name('expenses.edit');
    Route::put('/expenses/{expense}', [App\Http\Controllers\FinanceController::class, 'expenseUpdate'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [App\Http\Controllers\FinanceController::class, 'expenseDestroy'])->name('expenses.destroy');

    Route::get('/budgets/baru', [App\Http\Controllers\FinanceController::class, 'budgetCreate'])->name('budgets.create');
    Route::post('/budgets', [App\Http\Controllers\FinanceController::class, 'budgetStore'])->name('budgets.store');
    Route::get('/budgets/{budget}/ubah', [App\Http\Controllers\FinanceController::class, 'budgetEdit'])->name('budgets.edit');
    Route::put('/budgets/{budget}', [App\Http\Controllers\FinanceController::class, 'budgetUpdate'])->name('budgets.update');
    Route::delete('/budgets/{budget}', [App\Http\Controllers\FinanceController::class, 'budgetDestroy'])->name('budgets.destroy');

    Route::get('/rates/baru', [App\Http\Controllers\FinanceController::class, 'rateCreate'])->name('rates.create');
    Route::post('/rates', [App\Http\Controllers\FinanceController::class, 'rateStore'])->name('rates.store');
    Route::post('/rates/sync', [App\Http\Controllers\FinanceController::class, 'rateSync'])->name('rates.sync');
    Route::get('/rates/{rate}/ubah', [App\Http\Controllers\FinanceController::class, 'rateEdit'])->name('rates.edit');
    Route::put('/rates/{rate}', [App\Http\Controllers\FinanceController::class, 'rateUpdate'])->name('rates.update');
    Route::delete('/rates/{rate}', [App\Http\Controllers\FinanceController::class, 'rateDestroy'])->name('rates.destroy');

    Route::get('/assets/baru', [App\Http\Controllers\FinanceController::class, 'assetCreate'])->name('assets.create');
    Route::post('/assets', [App\Http\Controllers\FinanceController::class, 'assetStore'])->name('assets.store');
    Route::get('/assets/{asset}/ubah', [App\Http\Controllers\FinanceController::class, 'assetEdit'])->name('assets.edit');
    Route::put('/assets/{asset}', [App\Http\Controllers\FinanceController::class, 'assetUpdate'])->name('assets.update');
    Route::delete('/assets/{asset}', [App\Http\Controllers\FinanceController::class, 'assetDestroy'])->name('assets.destroy');

    Route::get('/deposits/baru', [App\Http\Controllers\FinanceController::class, 'depositCreate'])->name('deposits.create');
    Route::post('/deposits', [App\Http\Controllers\FinanceController::class, 'depositStore'])->name('deposits.store');

    Route::get('/installments/baru', [App\Http\Controllers\FinanceController::class, 'installmentCreate'])->name('installments.create');
    Route::post('/installments', [App\Http\Controllers\FinanceController::class, 'installmentStore'])->name('installments.store');

    Route::get('/bank-import/baru', [App\Http\Controllers\FinanceController::class, 'bankImportCreate'])->name('bank-import.create');
    Route::post('/bank-import', [App\Http\Controllers\FinanceController::class, 'bankImportStore'])->name('bank-import.store');
    Route::post('/bank-statements/{bankStatement}/rekonsiliasi', [App\Http\Controllers\FinanceController::class, 'bankStatementReconcile'])->name('bank-statements.reconcile');
});

// CRUD Promo/Loyalitas di UI Tillora (diskon, grosir, kupon, bundling).
Route::prefix('/app/promo')->middleware('auth')->name('promo.')->group(function () {
    Route::get('/discounts/baru', [App\Http\Controllers\PromoController::class, 'discountCreate'])->name('discounts.create');
    Route::post('/discounts', [App\Http\Controllers\PromoController::class, 'discountStore'])->name('discounts.store');
    Route::get('/discounts/{discount}/ubah', [App\Http\Controllers\PromoController::class, 'discountEdit'])->name('discounts.edit');
    Route::put('/discounts/{discount}', [App\Http\Controllers\PromoController::class, 'discountUpdate'])->name('discounts.update');
    Route::delete('/discounts/{discount}', [App\Http\Controllers\PromoController::class, 'discountDestroy'])->name('discounts.destroy');

    Route::get('/volumes/baru', [App\Http\Controllers\PromoController::class, 'volumeCreate'])->name('volumes.create');
    Route::post('/volumes', [App\Http\Controllers\PromoController::class, 'volumeStore'])->name('volumes.store');
    Route::get('/volumes/{volume}/ubah', [App\Http\Controllers\PromoController::class, 'volumeEdit'])->name('volumes.edit');
    Route::put('/volumes/{volume}', [App\Http\Controllers\PromoController::class, 'volumeUpdate'])->name('volumes.update');
    Route::delete('/volumes/{volume}', [App\Http\Controllers\PromoController::class, 'volumeDestroy'])->name('volumes.destroy');

    Route::get('/coupons/baru', [App\Http\Controllers\PromoController::class, 'couponCreate'])->name('coupons.create');
    Route::post('/coupons', [App\Http\Controllers\PromoController::class, 'couponStore'])->name('coupons.store');
    Route::get('/coupons/{coupon}/ubah', [App\Http\Controllers\PromoController::class, 'couponEdit'])->name('coupons.edit');
    Route::put('/coupons/{coupon}', [App\Http\Controllers\PromoController::class, 'couponUpdate'])->name('coupons.update');
    Route::delete('/coupons/{coupon}', [App\Http\Controllers\PromoController::class, 'couponDestroy'])->name('coupons.destroy');

    Route::get('/bundles/baru', [App\Http\Controllers\PromoController::class, 'bundleCreate'])->name('bundles.create');
    Route::post('/bundles', [App\Http\Controllers\PromoController::class, 'bundleStore'])->name('bundles.store');
    Route::delete('/bundles/{bundle}', [App\Http\Controllers\PromoController::class, 'bundleDestroy'])->name('bundles.destroy');

    Route::get('/variants/baru', [App\Http\Controllers\PromoController::class, 'variantCreate'])->name('variants.create');
    Route::post('/variants', [App\Http\Controllers\PromoController::class, 'variantStore'])->name('variants.store');
    Route::get('/variants/{variant}/ubah', [App\Http\Controllers\PromoController::class, 'variantEdit'])->name('variants.edit');
    Route::put('/variants/{variant}', [App\Http\Controllers\PromoController::class, 'variantUpdate'])->name('variants.update');
    Route::delete('/variants/{variant}', [App\Http\Controllers\PromoController::class, 'variantDestroy'])->name('variants.destroy');

    Route::get('/tiers/baru', [App\Http\Controllers\PromoController::class, 'tierCreate'])->name('tiers.create');
    Route::post('/tiers', [App\Http\Controllers\PromoController::class, 'tierStore'])->name('tiers.store');
    Route::get('/tiers/{tier}/ubah', [App\Http\Controllers\PromoController::class, 'tierEdit'])->name('tiers.edit');
    Route::put('/tiers/{tier}', [App\Http\Controllers\PromoController::class, 'tierUpdate'])->name('tiers.update');
    Route::delete('/tiers/{tier}', [App\Http\Controllers\PromoController::class, 'tierDestroy'])->name('tiers.destroy');

    Route::get('/rewards/baru', [App\Http\Controllers\PromoController::class, 'rewardCreate'])->name('rewards.create');
    Route::post('/rewards', [App\Http\Controllers\PromoController::class, 'rewardStore'])->name('rewards.store');
    Route::get('/rewards/{reward}/ubah', [App\Http\Controllers\PromoController::class, 'rewardEdit'])->name('rewards.edit');
    Route::put('/rewards/{reward}', [App\Http\Controllers\PromoController::class, 'rewardUpdate'])->name('rewards.update');
    Route::delete('/rewards/{reward}', [App\Http\Controllers\PromoController::class, 'rewardDestroy'])->name('rewards.destroy');
});

// CRUD Operasional/Sistem di UI Tillora (absensi, provider, outlet, grup).
Route::prefix('/app/ops')->middleware('auth')->name('ops.')->group(function () {
    Route::get('/attendances/baru', [App\Http\Controllers\OpsController::class, 'attendanceCreate'])->name('attendances.create');
    Route::post('/attendances', [App\Http\Controllers\OpsController::class, 'attendanceStore'])->name('attendances.store');
    Route::delete('/attendances/{attendance}', [App\Http\Controllers\OpsController::class, 'attendanceDestroy'])->name('attendances.destroy');

    Route::get('/providers/baru', [App\Http\Controllers\OpsController::class, 'providerCreate'])->name('providers.create');
    Route::post('/providers', [App\Http\Controllers\OpsController::class, 'providerStore'])->name('providers.store');
    Route::get('/providers/{provider}/ubah', [App\Http\Controllers\OpsController::class, 'providerEdit'])->name('providers.edit');
    Route::put('/providers/{provider}', [App\Http\Controllers\OpsController::class, 'providerUpdate'])->name('providers.update');
    Route::delete('/providers/{provider}', [App\Http\Controllers\OpsController::class, 'providerDestroy'])->name('providers.destroy');

    Route::get('/outlets/baru', [App\Http\Controllers\OpsController::class, 'outletCreate'])->name('outlets.create');
    Route::post('/outlets', [App\Http\Controllers\OpsController::class, 'outletStore'])->name('outlets.store');
    Route::get('/outlets/{outlet}/ubah', [App\Http\Controllers\OpsController::class, 'outletEdit'])->name('outlets.edit');
    Route::put('/outlets/{outlet}', [App\Http\Controllers\OpsController::class, 'outletUpdate'])->name('outlets.update');
    Route::delete('/outlets/{outlet}', [App\Http\Controllers\OpsController::class, 'outletDestroy'])->name('outlets.destroy');

    Route::get('/groups/baru', [App\Http\Controllers\OpsController::class, 'groupCreate'])->name('groups.create');
    Route::post('/groups', [App\Http\Controllers\OpsController::class, 'groupStore'])->name('groups.store');
    Route::get('/groups/{group}/ubah', [App\Http\Controllers\OpsController::class, 'groupEdit'])->name('groups.edit');
    Route::put('/groups/{group}', [App\Http\Controllers\OpsController::class, 'groupUpdate'])->name('groups.update');
    Route::delete('/groups/{group}', [App\Http\Controllers\OpsController::class, 'groupDestroy'])->name('groups.destroy');

    Route::post('/notifications/{id}/baca', [App\Http\Controllers\OpsController::class, 'notificationRead'])->name('notifications.read');
    Route::post('/notifications/baca-semua', [App\Http\Controllers\OpsController::class, 'notificationReadAll'])->name('notifications.read-all');
});

// CRUD Retur di UI Tillora (penjualan + supplier).
Route::prefix('/app/sales')->middleware('auth')->name('sales.')->group(function () {
    Route::get('/returns/baru', [App\Http\Controllers\SalesController::class, 'returnCreate'])->name('returns.create');
    Route::post('/returns', [App\Http\Controllers\SalesController::class, 'returnStore'])->name('returns.store');
    Route::post('/returns/{retur}/selesai', [App\Http\Controllers\SalesController::class, 'returnComplete'])->name('returns.complete');
    Route::delete('/returns/{retur}', [App\Http\Controllers\SalesController::class, 'returnDestroy'])->name('returns.destroy');

    Route::get('/supplier-returns/baru', [App\Http\Controllers\SalesController::class, 'supplierReturnCreate'])->name('supplier-returns.create');
    Route::post('/supplier-returns', [App\Http\Controllers\SalesController::class, 'supplierReturnStore'])->name('supplier-returns.store');
    Route::post('/supplier-returns/{retur}/terima', [App\Http\Controllers\SalesController::class, 'supplierReturnReceive'])->name('supplier-returns.receive');
    Route::delete('/supplier-returns/{retur}', [App\Http\Controllers\SalesController::class, 'supplierReturnDestroy'])->name('supplier-returns.destroy');
});

// CRUD Supply/Pembelian di UI Tillora (PR, kontrak, rating, konsinyasi, bahan, assembly, PO, transfer, write-off).
Route::prefix('/app/supply')->middleware('auth')->name('supply.')->group(function () {
    Route::get('/pr/baru', [App\Http\Controllers\SupplyController::class, 'prCreate'])->name('pr.create');
    Route::post('/pr', [App\Http\Controllers\SupplyController::class, 'prStore'])->name('pr.store');
    Route::post('/pr/{requisition}/ajukan', [App\Http\Controllers\SupplyController::class, 'prSubmit'])->name('pr.submit');
    Route::delete('/pr/{requisition}', [App\Http\Controllers\SupplyController::class, 'prDestroy'])->name('pr.destroy');

    Route::get('/contracts/baru', [App\Http\Controllers\SupplyController::class, 'contractCreate'])->name('contracts.create');
    Route::post('/contracts', [App\Http\Controllers\SupplyController::class, 'contractStore'])->name('contracts.store');
    Route::get('/contracts/{contract}/ubah', [App\Http\Controllers\SupplyController::class, 'contractEdit'])->name('contracts.edit');
    Route::put('/contracts/{contract}', [App\Http\Controllers\SupplyController::class, 'contractUpdate'])->name('contracts.update');
    Route::delete('/contracts/{contract}', [App\Http\Controllers\SupplyController::class, 'contractDestroy'])->name('contracts.destroy');

    Route::get('/ratings/baru', [App\Http\Controllers\SupplyController::class, 'ratingCreate'])->name('ratings.create');
    Route::post('/ratings', [App\Http\Controllers\SupplyController::class, 'ratingStore'])->name('ratings.store');
    Route::delete('/ratings/{rating}', [App\Http\Controllers\SupplyController::class, 'ratingDestroy'])->name('ratings.destroy');

    Route::get('/consignments/baru', [App\Http\Controllers\SupplyController::class, 'consignmentCreate'])->name('consignments.create');
    Route::post('/consignments', [App\Http\Controllers\SupplyController::class, 'consignmentStore'])->name('consignments.store');
    Route::get('/consignments/{consignment}/ubah', [App\Http\Controllers\SupplyController::class, 'consignmentEdit'])->name('consignments.edit');
    Route::put('/consignments/{consignment}', [App\Http\Controllers\SupplyController::class, 'consignmentUpdate'])->name('consignments.update');
    Route::delete('/consignments/{consignment}', [App\Http\Controllers\SupplyController::class, 'consignmentDestroy'])->name('consignments.destroy');

    Route::get('/materials/baru', [App\Http\Controllers\SupplyController::class, 'materialCreate'])->name('materials.create');
    Route::post('/materials', [App\Http\Controllers\SupplyController::class, 'materialStore'])->name('materials.store');
    Route::get('/materials/{material}/ubah', [App\Http\Controllers\SupplyController::class, 'materialEdit'])->name('materials.edit');
    Route::put('/materials/{material}', [App\Http\Controllers\SupplyController::class, 'materialUpdate'])->name('materials.update');
    Route::delete('/materials/{material}', [App\Http\Controllers\SupplyController::class, 'materialDestroy'])->name('materials.destroy');

    Route::get('/assembly/baru', [App\Http\Controllers\SupplyController::class, 'assemblyCreate'])->name('assembly.create');
    Route::post('/assembly', [App\Http\Controllers\SupplyController::class, 'assemblyStore'])->name('assembly.store');
    Route::delete('/assembly/{assembly}', [App\Http\Controllers\SupplyController::class, 'assemblyDestroy'])->name('assembly.destroy');

    Route::get('/bins/baru', [App\Http\Controllers\SupplyController::class, 'binCreate'])->name('bins.create');
    Route::post('/bins', [App\Http\Controllers\SupplyController::class, 'binStore'])->name('bins.store');
    Route::get('/bins/{bin}/ubah', [App\Http\Controllers\SupplyController::class, 'binEdit'])->name('bins.edit');
    Route::put('/bins/{bin}', [App\Http\Controllers\SupplyController::class, 'binUpdate'])->name('bins.update');
    Route::delete('/bins/{bin}', [App\Http\Controllers\SupplyController::class, 'binDestroy'])->name('bins.destroy');

    Route::get('/serials/baru', [App\Http\Controllers\SupplyController::class, 'serialCreate'])->name('serials.create');
    Route::post('/serials', [App\Http\Controllers\SupplyController::class, 'serialStore'])->name('serials.store');
    Route::get('/serials/{serial}/ubah', [App\Http\Controllers\SupplyController::class, 'serialEdit'])->name('serials.edit');
    Route::put('/serials/{serial}', [App\Http\Controllers\SupplyController::class, 'serialUpdate'])->name('serials.update');
    Route::delete('/serials/{serial}', [App\Http\Controllers\SupplyController::class, 'serialDestroy'])->name('serials.destroy');

    Route::get('/conversions/baru', [App\Http\Controllers\SupplyController::class, 'conversionCreate'])->name('conversions.create');
    Route::post('/conversions', [App\Http\Controllers\SupplyController::class, 'conversionStore'])->name('conversions.store');
    Route::get('/conversions/{conversion}/ubah', [App\Http\Controllers\SupplyController::class, 'conversionEdit'])->name('conversions.edit');
    Route::put('/conversions/{conversion}', [App\Http\Controllers\SupplyController::class, 'conversionUpdate'])->name('conversions.update');
    Route::delete('/conversions/{conversion}', [App\Http\Controllers\SupplyController::class, 'conversionDestroy'])->name('conversions.destroy');

    Route::get('/po/{order}/ubah', [App\Http\Controllers\SupplyController::class, 'poEdit'])->name('po.edit');
    Route::put('/po/{order}', [App\Http\Controllers\SupplyController::class, 'poUpdate'])->name('po.update');
    Route::delete('/po/{order}', [App\Http\Controllers\SupplyController::class, 'poDestroy'])->name('po.destroy');
    Route::post('/po/{order}/order', [App\Http\Controllers\SupplyController::class, 'poOrder'])->name('po.order');
    Route::post('/po/{order}/receive', [App\Http\Controllers\SupplyController::class, 'poReceive'])->name('po.receive');
    Route::post('/po/{order}/cancel', [App\Http\Controllers\SupplyController::class, 'poCancel'])->name('po.cancel');

    Route::get('/transfers/baru', [App\Http\Controllers\SupplyController::class, 'transferCreate'])->name('transfers.create');
    Route::post('/transfers', [App\Http\Controllers\SupplyController::class, 'transferStore'])->name('transfers.store');
    Route::post('/transfers/{transfer}/send', [App\Http\Controllers\SupplyController::class, 'transferSend'])->name('transfers.send');
    Route::post('/transfers/{transfer}/receive', [App\Http\Controllers\SupplyController::class, 'transferReceive'])->name('transfers.receive');
    Route::post('/transfers/{transfer}/cancel', [App\Http\Controllers\SupplyController::class, 'transferCancel'])->name('transfers.cancel');
    Route::delete('/transfers/{transfer}', [App\Http\Controllers\SupplyController::class, 'transferDestroy'])->name('transfers.destroy');

    Route::get('/writeoffs/baru', [App\Http\Controllers\SupplyController::class, 'writeoffCreate'])->name('writeoffs.create');
    Route::post('/writeoffs', [App\Http\Controllers\SupplyController::class, 'writeoffStore'])->name('writeoffs.store');
});

// Master data di UI Tillora (kategori, brand, satuan, pembayaran).
Route::prefix('/app/master')->middleware('auth')->name('master.')->group(function () {
    Route::get('/categories', [App\Http\Controllers\MasterDataController::class, 'categories'])->name('categories');
    Route::post('/categories', [App\Http\Controllers\MasterDataController::class, 'categoryStore'])->name('categories.store');
    Route::put('/categories/{category}', [App\Http\Controllers\MasterDataController::class, 'categoryUpdate'])->name('categories.update');
    Route::delete('/categories/{category}', [App\Http\Controllers\MasterDataController::class, 'categoryDestroy'])->name('categories.destroy');

    Route::get('/brands', [App\Http\Controllers\MasterDataController::class, 'brands'])->name('brands');
    Route::post('/brands', [App\Http\Controllers\MasterDataController::class, 'brandStore'])->name('brands.store');
    Route::put('/brands/{brand}', [App\Http\Controllers\MasterDataController::class, 'brandUpdate'])->name('brands.update');
    Route::delete('/brands/{brand}', [App\Http\Controllers\MasterDataController::class, 'brandDestroy'])->name('brands.destroy');

    Route::get('/units', [App\Http\Controllers\MasterDataController::class, 'units'])->name('units');
    Route::post('/units', [App\Http\Controllers\MasterDataController::class, 'unitStore'])->name('units.store');
    Route::put('/units/{unit}', [App\Http\Controllers\MasterDataController::class, 'unitUpdate'])->name('units.update');
    Route::delete('/units/{unit}', [App\Http\Controllers\MasterDataController::class, 'unitDestroy'])->name('units.destroy');

    Route::get('/payment-methods', [App\Http\Controllers\MasterDataController::class, 'paymentMethods'])->name('payment-methods');
    Route::post('/payment-methods', [App\Http\Controllers\MasterDataController::class, 'paymentMethodStore'])->name('payment-methods.store');
    Route::put('/payment-methods/{method}', [App\Http\Controllers\MasterDataController::class, 'paymentMethodUpdate'])->name('payment-methods.update');
    Route::delete('/payment-methods/{method}', [App\Http\Controllers\MasterDataController::class, 'paymentMethodDestroy'])->name('payment-methods.destroy');
});

// Kelola pengguna & hak akses role dari UI Tillora (gantikan kebingungan
// bolak-balik /app vs /admin untuk urusan tim).
Route::prefix('/app/team')->middleware('auth')->name('team.')->group(function () {
    Route::get('/keamanan', [App\Http\Controllers\TeamController::class, 'security'])->name('security');
    Route::get('/users', [App\Http\Controllers\TeamController::class, 'users'])->name('users');
    Route::post('/users', [App\Http\Controllers\TeamController::class, 'userStore'])->name('users.store');
    Route::get('/users/{user}/ubah', [App\Http\Controllers\TeamController::class, 'userEdit'])->name('users.edit');
    Route::put('/users/{user}', [App\Http\Controllers\TeamController::class, 'userUpdate'])->name('users.update');
    Route::post('/users/{user}/toggle', [App\Http\Controllers\TeamController::class, 'userToggleActive'])->name('users.toggle');
    Route::delete('/users/{user}', [App\Http\Controllers\TeamController::class, 'userDestroy'])->name('users.destroy');
    Route::get('/roles', [App\Http\Controllers\TeamController::class, 'rolePermissions'])->name('roles');
    Route::put('/roles/{role}', [App\Http\Controllers\TeamController::class, 'rolePermissionsUpdate'])->name('roles.update');
});

// Website & Brand di UI Tillora (cerminan panel Filament, satu antarmuka)
Route::prefix('/app/website')->middleware('auth')->name('website.')->group(function () {
    Route::get('/', [App\Http\Controllers\WebsiteController::class, 'dashboard'])->name('dashboard');
    Route::get('/brand', [App\Http\Controllers\WebsiteController::class, 'brand'])->name('brand');
    Route::put('/brand', [App\Http\Controllers\WebsiteController::class, 'brandUpdate'])->name('brand.update');
    Route::get('/site', [App\Http\Controllers\WebsiteController::class, 'site'])->name('site');
    Route::put('/site', [App\Http\Controllers\WebsiteController::class, 'siteUpdate'])->name('site.update');

    Route::get('/pages', [App\Http\Controllers\WebsiteController::class, 'pages'])->name('pages');
    Route::get('/pages/baru', [App\Http\Controllers\WebsiteController::class, 'pageCreate'])->name('pages.create');
    Route::post('/pages', [App\Http\Controllers\WebsiteController::class, 'pageStore'])->name('pages.store');
    Route::get('/pages/{page}/ubah', [App\Http\Controllers\WebsiteController::class, 'pageEdit'])->name('pages.edit');
    Route::put('/pages/{page}', [App\Http\Controllers\WebsiteController::class, 'pageUpdate'])->name('pages.update');
    Route::delete('/pages/{page}', [App\Http\Controllers\WebsiteController::class, 'pageDestroy'])->name('pages.destroy');
    Route::get('/pages/{page}/pratinjau', [App\Http\Controllers\WebsiteController::class, 'pagePreview'])->name('pages.preview');

    Route::get('/articles', [App\Http\Controllers\WebsiteController::class, 'articles'])->name('articles');
    Route::post('/articles/kategori', [App\Http\Controllers\WebsiteController::class, 'categoryStore'])->name('categories.store');
    Route::delete('/articles/kategori/{category}', [App\Http\Controllers\WebsiteController::class, 'categoryDestroy'])->name('categories.destroy');
    Route::get('/articles/baru', [App\Http\Controllers\WebsiteController::class, 'articleCreate'])->name('articles.create');
    Route::post('/articles', [App\Http\Controllers\WebsiteController::class, 'articleStore'])->name('articles.store');
    Route::get('/articles/{article}/ubah', [App\Http\Controllers\WebsiteController::class, 'articleEdit'])->name('articles.edit');
    Route::put('/articles/{article}', [App\Http\Controllers\WebsiteController::class, 'articleUpdate'])->name('articles.update');
    Route::delete('/articles/{article}', [App\Http\Controllers\WebsiteController::class, 'articleDestroy'])->name('articles.destroy');
    Route::get('/articles/{article}/pratinjau', [App\Http\Controllers\WebsiteController::class, 'articlePreview'])->name('articles.preview');

    Route::get('/banners', [App\Http\Controllers\WebsiteController::class, 'banners'])->name('banners');
    Route::get('/banners/baru', [App\Http\Controllers\WebsiteController::class, 'bannerCreate'])->name('banners.create');
    Route::post('/banners', [App\Http\Controllers\WebsiteController::class, 'bannerStore'])->name('banners.store');
    Route::get('/banners/{banner}/ubah', [App\Http\Controllers\WebsiteController::class, 'bannerEdit'])->name('banners.edit');
    Route::put('/banners/{banner}', [App\Http\Controllers\WebsiteController::class, 'bannerUpdate'])->name('banners.update');
    Route::delete('/banners/{banner}', [App\Http\Controllers\WebsiteController::class, 'bannerDestroy'])->name('banners.destroy');

    Route::get('/menus', [App\Http\Controllers\WebsiteController::class, 'menus'])->name('menus');
    Route::post('/menus', [App\Http\Controllers\WebsiteController::class, 'menuStore'])->name('menus.store');
    Route::get('/menus/{menu}/ubah', [App\Http\Controllers\WebsiteController::class, 'menuEdit'])->name('menus.edit');
    Route::put('/menus/{menu}', [App\Http\Controllers\WebsiteController::class, 'menuUpdate'])->name('menus.update');
    Route::delete('/menus/{menu}', [App\Http\Controllers\WebsiteController::class, 'menuDestroy'])->name('menus.destroy');
    Route::post('/menus/{menu}/item', [App\Http\Controllers\WebsiteController::class, 'menuItemStore'])->name('menu-items.store');
    Route::delete('/menus/{menu}/item/{item}', [App\Http\Controllers\WebsiteController::class, 'menuItemDestroy'])->name('menu-items.destroy');

    Route::get('/media', [App\Http\Controllers\WebsiteController::class, 'media'])->name('media');
    Route::post('/media', [App\Http\Controllers\WebsiteController::class, 'mediaUpload'])->name('media.upload');
    Route::put('/media/{media}', [App\Http\Controllers\WebsiteController::class, 'mediaAltUpdate'])->name('media.update');
    Route::delete('/media/{media}', [App\Http\Controllers\WebsiteController::class, 'mediaDestroy'])->name('media.destroy');

    Route::get('/blog/baru', [App\Http\Controllers\WebsiteController::class, 'blogCreate'])->name('blog.create');
    Route::post('/blog', [App\Http\Controllers\WebsiteController::class, 'blogStore'])->name('blog.store');
    Route::get('/blog/{post}/ubah', [App\Http\Controllers\WebsiteController::class, 'blogEdit'])->name('blog.edit');
    Route::put('/blog/{post}', [App\Http\Controllers\WebsiteController::class, 'blogUpdate'])->name('blog.update');
    Route::delete('/blog/{post}', [App\Http\Controllers\WebsiteController::class, 'blogDestroy'])->name('blog.destroy');
    Route::post('/blog-kategori', [App\Http\Controllers\WebsiteController::class, 'blogCategoryStore'])->name('blog-categories.store');
    Route::delete('/blog-kategori/{category}', [App\Http\Controllers\WebsiteController::class, 'blogCategoryDestroy'])->name('blog-categories.destroy');

    Route::get('/license', [App\Http\Controllers\WebsiteController::class, 'license'])->name('license');
    Route::post('/license/nonaktif', [App\Http\Controllers\WebsiteController::class, 'licenseDeactivate'])->name('license.deactivate');
});

// Data Import Wizard (produk & pelanggan CSV).
Route::middleware('auth')->group(function () {
    Route::get('/app/import', [App\Http\Controllers\ImportController::class, 'index'])->name('import.index');
    Route::get('/app/import/template/{type}', [App\Http\Controllers\ImportController::class, 'template'])->name('import.template');
    Route::post('/app/import/products', [App\Http\Controllers\ImportController::class, 'importProducts'])->name('import.products');
    Route::post('/app/product-outlet-prices', [App\Http\Controllers\RetailStoreController::class, 'storeOutletPrice'])->name('tillora.outlet-price.store');
    Route::delete('/app/product-outlet-prices/{outletPrice}', [App\Http\Controllers\RetailStoreController::class, 'destroyOutletPrice'])->name('tillora.outlet-price.destroy');
    Route::post('/app/import/customers', [App\Http\Controllers\ImportController::class, 'importCustomers'])->name('import.customers');
    Route::get('/app/payment-proofs', [App\Http\Controllers\PaymentProofController::class, 'index'])->name('payment-proofs.index');
    Route::post('/app/payment-proofs/{proof}/verify', [App\Http\Controllers\PaymentProofController::class, 'verify'])->whereNumber('proof')->name('payment-proofs.verify');
    Route::post('/app/payment-proofs/{proof}/reject', [App\Http\Controllers\PaymentProofController::class, 'reject'])->whereNumber('proof')->name('payment-proofs.reject');
});

// Catch-all halaman Tillora: HARUS di bawah semua grup /app/* agar tidak
// menelan rute satu-segmen seperti /app/website.
Route::get('/app/{page}', [App\Http\Controllers\RetailPageController::class, 'show'])->name('tillora.page')->middleware('auth');

Route::post('/app/store/product', [App\Http\Controllers\RetailStoreController::class, 'storeProduct'])->name('tillora.store.product')->middleware('auth');
Route::put('/app/store/product/{product}', [App\Http\Controllers\RetailStoreController::class, 'updateProduct'])->name('tillora.store.product.update')->middleware('auth');
Route::post('/app/store/customer', [App\Http\Controllers\RetailStoreController::class, 'storeCustomer'])->name('tillora.store.customer')->middleware('auth');
Route::put('/app/store/customer/{customer}', [App\Http\Controllers\RetailStoreController::class, 'customerUpdate'])->name('tillora.store.customer.update')->middleware('auth');
Route::delete('/app/store/customer/{customer}', [App\Http\Controllers\RetailStoreController::class, 'customerDestroy'])->name('tillora.store.customer.destroy')->middleware('auth');
Route::post('/app/store/supplier', [App\Http\Controllers\RetailStoreController::class, 'supplierStore'])->name('tillora.store.supplier')->middleware('auth');
Route::put('/app/store/supplier/{supplier}', [App\Http\Controllers\RetailStoreController::class, 'supplierUpdate'])->name('tillora.store.supplier.update')->middleware('auth');
Route::delete('/app/store/supplier/{supplier}', [App\Http\Controllers\RetailStoreController::class, 'supplierDestroy'])->name('tillora.store.supplier.destroy')->middleware('auth');
Route::post('/app/store/purchase-order', [App\Http\Controllers\RetailStoreController::class, 'storePurchaseOrder'])->name('tillora.store.po')->middleware('auth');
Route::post('/app/broadcast-wa', [App\Http\Controllers\RetailStoreController::class, 'storeBroadcast'])->name('tillora.broadcast.send')->middleware('auth');
Route::post('/app/stock-take', [App\Http\Controllers\RetailStoreController::class, 'storeStockTake'])->name('tillora.stocktake.store')->middleware('auth');
Route::post('/app/hold-orders', [App\Http\Controllers\RetailStoreController::class, 'storeHeldCart'])->name('tillora.hold.store')->middleware('auth');
Route::put('/app/profile', [App\Http\Controllers\RetailStoreController::class, 'profileUpdate'])->name('tillora.profile.update')->middleware('auth');
Route::put('/app/settings', [App\Http\Controllers\RetailStoreController::class, 'settingsUpdate'])->name('tillora.settings.update')->middleware('auth');

Route::redirect('/register', '/daftar')->name('register');

Route::get('/forgot-password', function () {
    return auth()->check() ? redirect('/app') : view('auth.forgot-password');
})->middleware('guest')->name('password.request');

Route::post('/forgot-password', function (\Illuminate\Http\Request $request) {
    $request->validate(['email' => ['required', 'email']]);

    $status = \Illuminate\Support\Facades\Password::sendResetLink(
        $request->only('email')
    );

    // Selalu respons generik agar tidak membocorkan email staff terdaftar
    // (anti user-enumeration). Token hanya dikirim bila email terdaftar.
    return back()->with('status', 'Tautan reset dikirim bila email terdaftar di sistem kami.');
})->middleware(['guest', 'throttle:20,1'])->name('password.email');

Route::get('/reset-password/{token}', function (string $token) {
    return auth()->check() ? redirect('/app') : view('auth.reset-password', ['token' => $token]);
})->middleware('guest')->name('password.reset');

Route::post('/reset-password', function (\Illuminate\Http\Request $request) {
    $request->validate([
        'token' => 'required|string',
        'email' => ['required', 'email'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $status = \Illuminate\Support\Facades\Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, $password) {
            $user->forceFill(['password' => \Illuminate\Support\Facades\Hash::make($password)])->save();
        }
    );

    return $status === \Illuminate\Support\Facades\Password::PASSWORD_RESET
        ? redirect('/login')->with('status', 'Password berhasil diubah. Silakan masuk.')
        : back()->withErrors(['email' => 'Tautan tidak valid atau kedaluwarsa. Minta tautan baru.']);
})->middleware(['guest', 'throttle:20,1'])->name('password.update');

// Single UI Tillora: /admin/login tidak lagi membuka panel Filament.
Route::redirect('/admin/login', '/login', 302);

require base_path('routes/pair-routes.php');
