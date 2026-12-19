# SAAS CORE WEBSITE TEST PLAN & EVIDENCE

## Cakupan otomatis baru
| File test | Test | Assertions | Fokus |
|---|---:|---:|---|
| `tests/Feature/Saas/SaasLandingPricingTest.php` | 8 | 114 | Landing CMS + struktur mockup, harga DB, produk/blueprint, menu/static page, scoped add-on, kontak/honeypot, newsletter, wawasan, preselect register + cycle, admin add-on |
| `tests/Feature/Saas/CmsPageRevisionTest.php` | 3 | 34 | Snapshot revisi, sanitasi, pratinjau admin/noindex/auth, restore + audit, lintas halaman 404, hapus cascade, kontrol UI CMS |
| `tests/Feature/Saas/CmsPlatformTest.php` (regresi) | 3 | (existing) | CRUD CMS, API publik, leads, RBAC |
| `tests/Feature/LandingCmsTest.php` + `CmsFinalizeTest.php` + `WebRoutesTest.php` + `PwaFontTest.php` + `SecurityHardeningTest.php` (regresi) | tergabung 41 test/369 assertion | 369 total | Fallback landing lama, auth redirect, PWA font, hardening |

## Skenario yang diuji
- CMS: create/update/publish/draft halaman, revisi, restore, pratinjau, sanitasi, menu, FAQ, testimonial, banner, setting, lead.
- Produk: `/produk`, `/produk/{slug}` valid, slug invalid 404, fitur blueprint per produk (`pos-resto`).
- Pricing: harga dari DB berubah mengikuti update `ProductPlan`; produk invalid 404; add-on global/produk; admin scope validasi.
- Subscription entry: query CTA memilih produk/plan/cycle; submit `/daftar` menyimpan billing cycle & entitlement produk.
- Website: halaman CMS tentang, artikel published, draft/future tersembunyi, views naik, form kontak valid/honeypot/invalid email.
- Keamanan dasar: honeypot, throttle, CSRF, RBAC, IDOR revisi, sanitasi script, header noindex pratinjau.

## Perintah & hasil
- `php artisan view:cache` → Blade cached successfully.
- Feature tests terkait (`SaasLandingPricingTest`, `CmsPageRevisionTest`, `CmsPlatformTest`, `LandingCmsTest`, `WebRoutesTest`, `CmsFinalizeTest`) → **41 passed / 0 failed / 369 assertions**.
- Browser QA lokal Playwright (Chromium headless, server `php artisan serve` + MySQL lokal):
  - Desktop 1536×1024: HTTP 200, title `SAAS CORE — Satu Platform. Enam Solusi. Bisnis Tanpa Batas.`, scrollWidth 1536 == clientWidth 1536, 0 console error/page error.
  - Mobile 390×844: HTTP 200, scrollWidth 390 == clientWidth 390, 0 console error/page error.
  - Screenshot: `%TEMP%/opencode/landing-desktop.png`, `landing-desktop-full.png`, `landing-mobile.png`.
- Sebelum redesign mockup, full suite terakhir: **641 passed / 0 failed / 4145 assertions** (553 s). Setelah perubahan view/CSS/route newsletter, targeted suite di atas lulus; full suite dijadwalkan ulang di CI/next run.
- Unit monorepo existing: **56 passed / 280 assertions** (tidak diubah sesi ini).

## Tambahan v2.39.0 — Landing CMS penuh, 3 template & Tripay
- `LandingCmsTemplateTest` (2 test / 72 assertions): editor `/saas/cms/landing`, simpan seluruh teks + template minimal/bold/mockup, URL berbahaya ditolak, reset default, audit log, RBAC `cms.manage`.
- `TripayBillingTest` (2 test): buat transaksi Tripay invoice SaaS via `Http::fake` (signature, Authorization, callback/return URL), reuse link idempoten, webhook `X-Callback-Signature` valid/invalid, PAID melunasi invoice + aktifkan subscription, duplikat idempoten, FAILED tidak melunasi, nominal mismatch 422, konfigurasi kosong aman.
- `TripayPosTest` (2 test): create transaksi POS `api_format=tripay` (payload + signature + callback URL), webhook QRIS valid/invalid, anti-replay tidak men-downgrade status success, replay FAILED diabaikan, kredensial kurang gagal aman tanpa HTTP.
- Targeted suite v2.39.0: `LandingCmsTemplateTest`, `SaasLandingPricingTest`, `CmsPageRevisionTest`, `CmsPlatformTest`, `TripayBillingTest`, `TripayPosTest`, `SubscriptionBillingTest`, `PaymentSecurityTest` → **30 passed / 0 failed / 418 assertions**.
- Regresi tambahan v2.39.0 (`+ LandingCmsTest`, `WebRoutesTest`, `OpsCrudTest`) → **43 passed / 0 failed / 475 assertions**.
- Browser QA template: `mockup` (1536×1024 & 390×844), `minimal` (desktop/mobile), `bold` (desktop/mobile) → HTTP 200, `scrollWidth == clientWidth` (1536/390), 0 console error/page error; screenshot `%TEMP%/opencode/landing-*-desktop.png` & `-mobile.png`.
- **Belum diuji live:** Tripay sandbox/production dengan kredensial asli + callback HTTPS publik; full suite regresi belum dijalankan ulang setelah v2.39.0.

## Tambahan v2.42.0 - Provisioning produk vertikal + ProductSubscription dari /daftar
- `VerticalProductProvisioningTest` (2 test): registrasi `/daftar` untuk `pos-resto`, `pos-bengkel`,
  `pos-laundry`, `pos-apotek` membuat `ProductSubscription` trial sesuai siklus billing, entitlement aktif,
  `ProductTenant` active/health ok dengan database unik terpisah dari DB company; seluruh tabel domain
  ada; owner + outlet/cabang `PUSAT` ter-seed; data domain (order RestO, batch Apotek) tidak bocor ke DB
  retail; health check ulang true; adapter null tidak membatalkan registrasi + audit gagal tercatat.
- Targeted suite v2.42.0: `VerticalProductProvisioningTest`, `ProductTenantTest`, `SaasLandingPricingTest`,
  `TenantPlanBillingTest`, `SubscriptionBillingTest` -> **29 passed / 493 assertions**.
- Full suite v2.42.0: **659 passed / 0 failed / 4620 assertions** (371.885 ms).
- Belum: endpoint HTTP/API + UI operasional vertikal; uji isolasi MySQL nyata + async queue worker.

## Tambahan v2.41.0 - White-label landing runtime, analitik UTM & lead attribution
- `LandingAnalyticsWhiteLabelTest` (3 test): page_view + UTM query, atribusi lead kontak/newsletter,
  honeypot tidak tersimpan, event `lead_submit`, admin `/saas/cms/landing/analytics`, RBAC `cms.manage`,
  export CSV memuat UTM, custom domain reseller/tenant menimpa brand semua template + manifest PWA,
  domain belum terverifikasi/domain pusat tetap brand SAAS CORE.
- Gate `RequirePair`: route publik landing/manifest/newsletter dikecualikan agar domain kustom white-label
  dapat diakses tanpa terikat host lisensi panel.
- Browser QA Playwright (Chromium headless, MySQL lokal): UTM masuk localStorage + hidden input form,
  submit newsletter & kontak sukses, lead DB menyimpan `playwright/qa/batch241` + visitor UUID,
  mobile 390 `scrollWidth == clientWidth`, 0 console error.
- Targeted suite v2.41.0: `LandingAnalyticsWhiteLabelTest`, `SaasLandingPricingTest`, `LandingCmsTemplateTest`,
  `PwaAndSitemapTest`, `WhiteLabelPlatformTest`, `TripayBillingTest`, `OpsCrudTest`, `CrawlCheckTest`,
  `WebRoutesTest`, `LaunchCheckTest`, `FinalizationReadinessTest` -> **66 passed / 0 failed / 652 assertions**.

## Tambahan v2.40.0 - Pricing UI penuh, PWA dinamis, sitemap & responsive
- `PricingAdminUiTest` (3 test): edit penuh `product_plans` (semua harga/kuota/fitur/urutan/deskripsi/aktif) dan
  add-on (harga/plan/produk/limit/aktif), landing publik langsung berubah, RBAC `plans.manage`.
- `PwaAndSitemapTest` (2 test): manifest `/manifest.webmanifest` mengikuti branding CMS + ikon/shortcuts, landing
  semua template memuat manifest/apple icon/theme-color/registrasi SW, `sw.js` v8 + precache manifest; sitemap
  static memuat route SaaS baru dan sitemap CMS hanya artikel `/wawasan/{slug}` published.
- Browser QA responsive: Playwright tablet 768×1024, landscape 1024×768, mobile landscape 844×390 pada template
  `mockup`, `minimal`, `bold` → HTTP 200, scrollWidth == clientWidth (768/1024/844), 0 console error; manifest
  terpasang dan script service worker terdeteksi di semua halaman.
- Full suite v2.40.0: **654 passed / 0 failed / 4406 assertions** (575.038 ms), termasuk seluruh test legacy + SaaS + Tripay + test baru v2.40.0.
- Full suite v2.41.0: **657 passed / 0 failed / 4496 assertions** (561.346 ms).
- Full suite v2.42.0: **659 passed / 0 failed / 4620 assertions** (371.885 ms).
- TODO tersisa: visual section builder bebas, custom CSS/scripts governance, Lighthouse/aksesibilitas otomatis,
  analytics/UTM (selesai v2.41.0), white-label landing (selesai v2.41.0), uji live Tripay/SMTP, provisioning
  produk non-retail.

## Tambahan v2.43.0 - Custom section blocks builder landing
- `LandingCustomSectionsTest` (2 test): editor `/saas/cms/landing` tambah/duplikat/urut/hapus section kustom,
  sanitasi HTML (`script`, `onclick`, `javascript:`), render hanya blok aktif sesuai urutan sebelum CTA di
  template `mockup`/`bold`/`minimal`, setting kosong dihapus, reset menghapus section, validasi style/limit
  30, RBAC `cms.manage`.
- Targeted suite v2.43.0: `LandingCustomSectionsTest`, `LandingCmsTemplateTest`, `SaasLandingPricingTest`,
  `PwaAndSitemapTest`, `LandingAnalyticsWhiteLabelTest`, `CmsPageRevisionTest`, `CmsPlatformTest`
  -> **23 passed / 0 failed / 524 assertions**.
- TODO aktif: backend HTTP/API + UI 4 produk vertikal, isolasi MySQL nyata + async queue worker, custom
  CSS/scripts governance, drag-drop section bawaan, Lighthouse/aksesibilitas, live Tripay/SMTP, pentest/load.
- Full suite v2.43.0: **661 passed / 0 failed / 4689 assertions** (689.973 ms).

- **v2.46.0:** UI operasional 4 produk vertikal di `/app/workspace/vertical/{product}`, form builder kontak landing, dan QA aksesibilitas/CWV proxy (63 halaman × template) sudah terverifikasi; drag-drop section bawaan, Lighthouse/axe penuh, isolasi MySQL fisik/async worker, live Tripay/SMTP/restore, pentest/load/CSP nonce tetap TODO/BLOCKED.

## Tambahan v2.47.0 - Drag-drop urutan & visibilitas section bawaan landing
- `LandingSectionLayoutService` + setting `landing_section_layout`; route `POST /saas/cms/landing/section-layout`;
  UI drag-and-drop/naik-turun + checkbox tampil di `/saas/cms/landing`; audit + reset.
- Atribut `data-landing-section` + skrip layout di `saas-landing.blade.php` (mockup) dan `saas-landing-alt.blade.php`
  (minimal/bold) untuk 13 section bawaan.
- `LandingSectionLayoutTest` (2 test / 39 assertions): simpan urutan/visibilitas, normalisasi key tak dikenal,
  render JSON layout & atribut, reset, RBAC viewer 403.
- Targeted suite v2.47.0: `LandingSectionLayoutTest`, `LandingCmsTemplateTest`, `LandingCustomSectionsTest`,
  `PwaAndSitemapTest`, `LandingFormBuilderTest` -> **10 passed / 269 assertions**.
- Full suite v2.47.0: **682 passed / 0 failed / 5346 assertions** (478.629 ms).
- Verifikasi browser Playwright lokal: layout `pricing:1, hero:1, products:0, architecture:0, cta:1, addons:1`
  menghasilkan urutan DOM terlihat `pricing → hero → cta → addons`, `products` & `architecture` hidden,
  overflow 0; lalu pengaturan direset.

## Tambahan v2.46.0 - UI vertikal, form builder & QA aksesibilitas
- `VerticalWorkspaceUiTest` (4 test / 178 assertions): UI web tenant untuk RestO/Bengkel/Laundry/Apotek di atas DB
  Product Tenant terisolasi (order/kitchen/pay, work order/item/transisi, layanan/order/pickup/tahap, obat/batch/
  resep/validasi farmasis/FEFO/expiring), link Buka Operasional di Workspace, error validasi flash.
- `LandingFormBuilderTest` (2 test): admin tambah field kustom (select/text/email + reserved key dinormalisasi +
  nonaktif), render `/kontak` di template mockup/bold, validasi required/opsi, jawaban tersimpan ke lead
  `Data form`, reset menghapus field, RBAC viewer 403.
- Browser QA `npm run qa:landing` (`tests/Browser/landing-qa.mjs`): 7 path × 3 viewport (desktop/tablet/mobile) ×
  3 template (`mockup`/`minimal`/`bold`) = **63 halaman lulus** — HTTP 200, tanpa overflow, 0 console error,
  kontrol berlabel, alt gambar, nama button/link, hierarki heading, manifest/theme-color, LCP/CLS proxy
  (LCP ~200-580ms, CLS <=0.0014 di lokal). Perbaikan dari audit: `eco-head` jadi h2, heading footer h3,
  manifest/theme-color/favicon di `/wawasan` & detail artikel.
- Targeted suite v2.46.0: `LandingFormBuilderTest`, `VerticalWorkspaceUiTest`, `LandingCmsTemplateTest`,
  `SaasLandingPricingTest` -> **16 passed / 416 assertions**.
- Full suite v2.46.0: **680 passed / 0 failed / 5307 assertions** (793.921 ms).
## Tambahan v2.45.0 - API Vertikal, Governansi Aset, Revisi Artikel, Redirect & Security Headers
- `VerticalApiTest` (3 test / 134 assertion): API operasional 4 vertikal dengan token tenant + `X-Tenant-Slug`:
  RestO order/kitchen/pay, Bengkel work order/item/transisi, Laundry service/order/pickup/transisi, Apotek
  medicine/batch/resep/validasi farmasis/dispensing FEFO/expiring; validasi 422, entitlement 403, tanpa token 401.
- `LandingAssetsGovernanceTest` (2 test): custom CSS/JS sanitasi + toggle render + reset, permission terpisah
  `cms.assets` (administrator `cms.manage` 403, role `webmaster` boleh), security headers global pada web/admin/API.
- `CmsPostRevisionTest` (2 test): snapshot create/update, restore sanitasi + riwayat utuh + status/views tetap,
  restore lintas artikel 404, hapus cascade, UI CMS revisi.
- `CmsRedirectManagerTest` (2 test): CRUD redirect 301/302, aktif/nonaktif, query string, hit counter, validasi
  path sistem/target berbahaya/duplikat/status, RBAC viewer 403.
- Targeted suite v2.45.0: 38 passed / 1037 assertions.
- Full suite v2.45.0: **674 passed / 0 failed / 5078 assertions** (726.740 ms).
- TODO tersisa: UI operasional 4 vertikal, form builder + drag-drop section bawaan, isolasi MySQL nyata + async
  queue worker, Lighthouse/aksesibilitas, live Tripay/SMTP, backup-restore drill, pentest/load/CSP nonce. Repository resmi: `origin` `https://github.com/linducip2208/saaretail.git` (`main`).

## Tambahan v2.44.0 - Layanan domain backend 4 produk vertikal
- `VerticalDomainRuntimeTest` (4 test / 88 assertions): `RestoService`, `BengkelService`, `LaundryService`,
  `ApotekService` dijalankan di atas Product Tenant DB terisolasi hasil migrasi nyata (provisi via
  `ProductTenantProvisioner`): bill + kitchen flow + pembayaran rollback/validasi; reuse pelanggan/kendaraan +
  estimasi + tambah item + alur status + histori; order laundry express/deposit + pickup + tahap s/d paid;
  upsert batch + guard farmasis + FEFO + batch expired dilewati + stok kurang rollback + expiry alert.
- Dokumen: `docs/SAAS_CORE/VERTICAL_DOMAIN_SERVICES.md`.
- Targeted suite v2.44.0: `VerticalDomainRuntimeTest` **4 passed / 88 assertions**.
- Full suite v2.44.0: **665 passed / 0 failed / 4777 assertions** (692.363 ms).
- Belum: route/controller HTTP API + UI operasional 4 vertikal; uji MySQL fisik/queue worker produksi.

## Belum diuji / tidak tersedia
- Browser QA 3 viewport (desktop/tablet/mobile), screenshot, Lighthouse, console error, broken-link crawler.
- Pengujian password/upload file nyata untuk revisi, load test, pentest, MySQL fresh migration + rollback drill untuk dua migrasi baru.
- Pembayaran live & email nyata (butuh kredensial).
- Sitemap coverage route baru dan UTM/conversion tracking (fitur belum ada).

