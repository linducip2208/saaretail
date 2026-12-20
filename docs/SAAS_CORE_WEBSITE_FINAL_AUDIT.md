# SAAS CORE WEBSITE & PRICING FINAL AUDIT

Tanggal: 2026-12-19
Status keseluruhan: **NOT PRODUCTION READY** untuk seluruh scope yang diminta
(runtime publik, CMS, pricing, pendaftaran, analitik UTM, dan white-label landing sudah terverifikasi
otomatis; visual section builder, uji live Tripay/SMTP, Lighthouse/aksesibilitas, dan provisioning
aplikasi non-retail end-to-end belum).

## 1. Fitur yang sudah ada (existing, dipertahankan)
- CMS pusat `saas_cms_*` + `CmsController`: halaman, artikel, kategori, FAQ, testimonial, banner, menu, media, setting, leads/export, sanitasi, audit.
- API Core publik CMS + leads; landing lama (`marketing.blade.php`) dan test regresinya.
- Billing/subscription/plan existing: `product_plans`, `plan_addons`, `TenantPlanService`, invoice/webhook/idempotency, entitlement, product tenant, white-label reseller/tenant di panel/API.
- Test host existing 598+ passed; unit monorepo 56 passed / 280 assertions.

## 2. Fitur yang diperbaiki di sesi ini
- Error sintaks awal `SaasLandingController` (ternary tanpa else) — diperbaiki.
- JSON-LD yang rusak karena `@context` terbaca Blade — dipindah ke controller dengan encoding aman.
- Landing query gagal di test/instalasi tanpa migrasi SaaS — `landingEnabled()` fallback aman.
- `CmsController` halaman kini menyimpan revisi + pratinjau + restore; menghapus halaman membersihkan revisi.
- Seeder SaaS mengaktifkan landing SAAS CORE dan setting default (tidak lagi mati default saat seed).
- Registrasi menerima pilihan produk, plan, siklus billing dari CTA dan menyimpan siklus ke subscription tenant.

## 3. Fitur baru
- Public website SAAS CORE: `/`, `/produk`, `/produk/{slug}`, `/harga/{product?}`, `/bandingkan-paket`, `/fitur`, `/solusi`, `/tentang`, `/kontak` (GET/POST), `/wawasan`, `/wawasan/{slug}`.
- Landing dinamis: CMS settings/menu/banner/FAQ/testimonial/posts, Product Registry + blueprint fitur, pricing dari DB, add-on per produk, toggle bulanan/tahunan, tabel perbandingan, JSON-LD Organization, fallback landing lama.
- Form kontak → `SaasLead` (source `website-kontak`) dengan validasi, throttle, honeypot.
- Halaman artikel CMS publik `/wawasan` + detail, views, related, Article JSON-LD.
- Revisi halaman CMS (`saas_cms_page_revisions`) + restore + preview admin noindex.
- Scope produk untuk add-on (`plan_addons.product_slug`) + validasi admin.
- Migrasi baru: `2026_12_19_000001_add_product_scope_to_plan_addons.php`, `2026_12_19_000002_create_saas_cms_page_revisions.php`.
- View baru: `saas-landing.blade.php`, `saas-insights.blade.php`, `saas-insight.blade.php`, `saas/cms-preview.blade.php`; perubahan `saas/cms.blade.php`, `saas/plans.blade.php`, `saas/register.blade.php`.

## 4. Batasan yang tersisa (jujur)
- **v2.43.0:** editor section kustom landing (tambah/duplikat/urut/hapus, gaya latar, HTML tersanitasi) sudah ada
  dan dirender di 3 template; drag-and-drop section bawaan belum.
- **v2.45.0:** custom CSS/scripts governance (`cms.assets`), redirect manager, revisi artikel, dan security headers
  sudah terverifikasi; **v2.46.0:** form builder kontak landing + UI operasional 4 vertikal + QA aksesibilitas/CWV
  proxy 63 halaman sudah terverifikasi.
- **v2.41.0:** analytics/UTM/conversion tracking + lead attribution dan white-label runtime landing publik
  (custom domain reseller/tenant terverifikasi, semua template + manifest PWA) sudah terintegrasi dan diuji.
- Checkout/payment live, webhook provider nyata, SMTP nyata tidak dapat diuji tanpa kredensial.
- **v2.42.0:** migrasi domain + provisioning DB terisolasi + `ProductSubscription` trial untuk 4 produk vertikal (`pos-resto`, `pos-bengkel`, `pos-laundry`, `pos-apotek`) dari `/daftar` sudah terverifikasi otomatis; API `/api/v1/vertical/*` + UI `/app/workspace/vertical/*` sudah tersedia (v2.45/v2.46).
- **v2.44.0:** layanan domain backend PDO `RestoService`/`BengkelService`/`LaundryService`/`ApotekService` sudah diuji di atas DB Product Tenant hasil migrasi; UI operasional tersedia di v2.46.0.
- **v2.45.0:** API operasional 4 vertikal (`/api/v1/vertical/*`), custom CSS/scripts governance (`cms.assets`), revisi artikel, redirect manager, dan security headers global sudah diuji; **v2.46.0:** UI operasional 4 vertikal, form builder kontak, dan QA aksesibilitas/CWV proxy 63 halaman lulus; **v2.47.0:** drag-drop urutan & visibilitas 13 section bawaan landing terverifikasi + Playwright. Lighthouse/axe penuh, live Tripay/SMTP, MySQL fisik/async worker, restore drill, pentest/load/CSP strict nonce/fresh migration rollback tetap TODO/BLOCKED.
- Browser QA landing (desktop/tablet/mobile, 3 template) sudah otomatis via `landing-qa.mjs`; Lighthouse penuh, load test, pentest, CI MySQL fresh install/rollback belum dijalankan.
- **v2.50.0:** axe-core 24 halaman (0 serious/critical), Lighthouse lokal (mobile perf 71-89; desktop perf 98-100; A11y/BP/SEO 100), migrasi MySQL fresh+rollback central/tenant, backup-restore drill MySQL lokal, dan provisioning `toko_demo-pos-resto` via queue worker database + E2E browser UI vertikal MySQL nyata sudah terverifikasi; full suite `tests/Feature` 635 test / 6.353 assertion lulus. Sisa TODO jujur: Tripay/SMTP live, server MySQL fisik terpisah, worker Supervisor produksi, field CWV, pentest/load menyeluruh, CSP strict nonce, perangkat fisik & apps standalone.
- Sitemap route publik sudah diperbarui dan diuji (`PwaAndSitemapTest`, v2.40.0).
- Repository resmi tunggal: `origin` (`https://github.com/linducip2208/saaretail.git`), branch `main` yang sudah tersinkron; tidak ada remote terpisah.

## 5. Bukti pengujian
- `SaasLandingPricingTest`: 8 passed / 114 assertions.
- `CmsPageRevisionTest`: 3 passed / 34 assertions.
- Targeted regresi CMS/landing/route (`CmsPlatformTest`, `LandingCmsTest`, `WebRoutesTest`, `CmsFinalizeTest`, `SaasLandingPricingTest`, `CmsPageRevisionTest`): **41 passed / 0 failed / 369 assertions**.
- Full suite sebelum redesign mockup: **641 passed / 0 failed / 4145 assertions** (553.306 ms). Setelah redesign view/CSS + route newsletter, 41 test terkait lulus; full suite dijadwalkan ulang di CI/run berikutnya.
- Browser QA Playwright (Chromium headless) terhadap live lokal `/` (MySQL + `php artisan serve`): desktop 1536×1024 dan mobile 390×844 → HTTP 200, tidak ada overflow horizontal, 0 console error; screenshot `%TEMP%/opencode/landing-*.png`.
- **v2.39.0:**
  - `LandingCmsTemplateTest`: 2 passed / 72 assertions — edit semua konten landing via `/saas/cms/landing`, pilih template `mockup`/`minimal`/`bold`, validasi template/URL, reset default, audit, RBAC.
  - `TripayBillingTest`: 2 passed — checkout Tripay invoice SaaS (Http::fake, signature HMAC, callback/return URL), reuse link idempoten, webhook `X-Callback-Signature` valid/invalid/duplikat/mismatch/FAILED, konfigurasi kosong aman.
  - `TripayPosTest`: 2 passed — create transaksi POS `api_format=tripay`, webhook QRIS HMAC valid/invalid, anti-replay, kredensial kurang gagal aman.
  - Targeted suite: `LandingCmsTemplateTest`, `SaasLandingPricingTest`, `CmsPageRevisionTest`, `CmsPlatformTest`, `TripayBillingTest`, `TripayPosTest`, `SubscriptionBillingTest`, `PaymentSecurityTest` → **30 passed / 0 failed / 418 assertions**; ditambah `LandingCmsTest`, `WebRoutesTest`, `OpsCrudTest` → **43 passed / 0 failed / 475 assertions**.
  - Browser QA template `minimal` + `bold` (desktop 1536×1024 & mobile 390×844): HTTP 200, scrollWidth == clientWidth (1536/390), 0 console error/page error; screenshot `%TEMP%/opencode/landing-minimal-*.png`, `landing-bold-*.png`.
  - Belum: full suite regresi setelah v2.39.0, uji live Tripay sandbox/production (butuh kredensial + callback HTTPS publik).
- `php artisan view:cache` sukses; `php -l` seluruh file PHP berubah bersih.

### Mockup fidelity (v2.38.0)
- Landing kini mengikuti mockup `SAAS CORE — Satu Platform. Enam Solusi.`: hero dua baris dengan aksen biru, visual laptop+hp+scribble, checklist 6 poin, CTA "Mulai Uji Coba Gratis 14 Hari"/"Lihat Demo", strip 6 aplikasi, kartu arsitektur + fitur, trust strip, pricing/add-on, footer navy + newsletter + floating chat.
- Data tetap jujur: angka trust strip diambil dari DB (5 aplikasi tenant, 4 paket, 1:1 DB per tenant), bukan statistik karangan; social links/testimoni dari CMS.

## 6. Skor fitur (berbasis bukti)
| Area | Skor | Alasan singkat |
|---|---:|---|
| CMS penuh landing (konten + template) | 90 | Semua teks landing dapat diedit di `/saas/cms/landing`, 3 template nyata, reset/audit/RBAC; belum visual section builder bebas |
| Landing publik CMS-driven | 88 | Runtime + test + browser QA 3 template desktop/mobile; belum white-label runtime & tablet QA |
| Halaman produk & blueprint | 82 | Registry + blueprint dinamis; belum screenshot/galeri/CMS metadata kaya |
| Pricing plan & toggle | 86 | Harga DB, add-on scoped, admin validasi; belum QA browser/checkout live |
| Add-on | 80 | DB scoped + tampil + admin; belum pembelian langsung dari publik |
| Subscription journey | 70 | CTA→daftar→tenant+cycle+entitlement teruji; ProductSubscription/checkout/payment/provisioning produk belum end-to-end |
| CMS admin (halaman/revisi/preview) | 82 | CRUD, revisi, preview, restore, RBAC; visual builder & custom script belum |
| Artikel publik | 78 | List/detail/SEO/views; sitemap/analytics belum |
| Kontak/leads | 88 | Form, honeypot, throttle, pipeline, export; SMTP notifikasi belum live |
| Keamanan | 78 | RBAC, CSRF, XSS/sanitasi, IDOR, rate limit, noindex; pentest/CSP/audit header belum |
| Testing | 82 | Feature tests baru + regresi; browser/E2E/MySQL fresh/load belum |
| **Keseluruhan scope** | **79** | Fitur inti publik berjalan, sesuai mockup, dan teruji; belum 100/100 |

## 8. Tambahan v2.39.0 — CMS Landing Penuh, Template & Tripay
- Landing CMS penuh: `/saas/cms/landing` mengedit seluruh teks landing (hero, checklist, produk, arsitektur, fitur, trust strip, pricing, plan level, add-on, artikel, testimoni, FAQ, kontak, CTA, footer, newsletter); pilihan template `mockup` (default), `minimal`, `bold`; reset default + audit log. Test `LandingCmsTemplateTest` 2 passed.
- Tripay: adapter billing SaaS (checkout invoice + webhook HMAC) dan POS (`api_format=tripay`, callback, anti-replay). Test `TripayBillingTest` + `TripayPosTest` 4 passed; targeted suite 30 passed / 418 assertions.
- Belum: uji live Tripay sandbox/production (butuh `TRIPAY_API_KEY`, `TRIPAY_PRIVATE_KEY`, `TRIPAY_MERCHANT_CODE`, callback HTTPS publik), full suite regresi setelah v2.39.0, visual section builder bebas, PWA landing, responsive tablet.

## 7. Status final
**NOT PRODUCTION READY** — untuk menjadi production ready penuh masih diperlukan: visual section builder + observability/analytics, browser QA 3 viewport, sitemap/SEO refresh, white-label runtime, checkout/payment & SMTP live dengan kredensial, provisioning produk penuh, load/pentest, serta verifikasi migrasi MySQL fresh + rollback.

Checklist aktivasi eksternal:
1. Kredensial payment gateway sandbox/production + URL webhook + uji rekonsiliasi.
2. SMTP/domain/TLS untuk verifikasi email dan notifikasi.
3. Browser runner (Playwright/Chromium) untuk QA responsif & console.
4. Akses/hak root MySQL untuk restore/provisioning hardening.
5. Repository resmi `origin` (`https://github.com/linducip2208/saaretail.git`) `main` sudah tersinkron; tidak ada repository terpisah.

## Tambahan v2.40.0 — Pricing Edit UI, PWA Dinamis, Sitemap & Responsive Tablet
- `PricingAdminUiTest` (3 test): form edit lengkap product plan & add-on; landing langsung mencerminkan harga/nama baru; RBAC `plans.manage`.
- `PwaAndSitemapTest` (2 test): manifest dinamis dari CMS (`site_name`, meta description), ikon/shortcuts, link manifest + apple icon + theme-color + registrasi SW di template mockup/bold, `sw.js` v8; sitemap static memuat route SaaS baru, sitemap CMS hanya artikel `/wawasan/{slug}` published.
- Browser QA responsif: Playwright tablet 768×1024, landscape 1024×768, mobile landscape 844×390 pada tiga template → HTTP 200, scrollWidth == clientWidth, 0 console error; service worker terdaftar dan manifest termuat.
- Suite v2.41.0 (`LandingAnalyticsWhiteLabelTest`, `SaasLandingPricingTest`, `LandingCmsTemplateTest`, `PwaAndSitemapTest`, `WhiteLabelPlatformTest`, `TripayBillingTest`, `OpsCrudTest`, `CrawlCheckTest`, `WebRoutesTest`, `LaunchCheckTest`, `FinalizationReadinessTest`): **66 passed / 0 failed / 652 assertions**. Full suite menyusul setelah batch v2.41.0.

## 2026-12-20 - v2.49.0: Scope User per Toko/Aplikasi & Istilah UI Ramah Pengguna
- Undangan tim (`/app/team/undangan`) & form pengguna (`/app/team/users`) mendukung pilihan cabang/outlet dan aplikasi/produk; migrasi `users.product_scopes` (tenant) + `tenant_invitations.outlet_ids`/`product_scopes` (central); `TenantMemberScopeService`; `User::canAccessProduct()`; enforcement UI/API vertikal, POS Retail web/API, workspace; test `TenantMemberScopeTest` (2 test / 45 assertion).
- Istilah teknis "slug" di UI diganti dengan Alamat Toko (subdomain)/ID Toko, Kode Produk, Kode Paket, Alamat URL, Kode, Kode Role/Permission; pesan validasi & dokumentasi publik diperbarui; field/API internal tetap kompatibel; test `SlugTerminologyTest` (3 test).
- Screenshot dokumentasi diperbarui dari UI terbaru (`landing-register`, `tenant-team-users`, `tenant-team-invitations`, halaman admin terkait).
- TODO terbuka tetap: MySQL fisik + async queue worker produksi, Lighthouse/axe penuh + field CWV, live Tripay/SMTP + restore drill, pentest/load/CSP strict nonce/fresh migration rollback, E2E UI vertikal MySQL nyata/HP fisik + app standalone `apps/*`.

## 2026-12-20 - v2.48.0: Tema Admin Metronic `/saas` & Dokumentasi Publik `/docs`
- Panel `/saas` memakai template Metronic (sidebar fixed, header sticky, dropdown akun, collapse sidebar, drawer mobile, bridge CSS legacy) dengan verifikasi 26 halaman desktop/tablet/mobile (200, overflow 0, 0 console error) dan `saas-product-qa.js` lulus.
- Dokumentasi publik lengkap di `/docs`: 32 artikel Markdown dalam 8 kategori (termasuk Panel SaaS `/saas`, Workspace Tenant, POS Retail, 4 vertikal, API, Operasional & Roadmap/TODO), pencarian, TOC, lightbox, drawer mobile, dan 47 screenshot asli aplikasi di `public/docs/screenshots/`.
- TODO lanjutan dicatat jujur di `docs/TODO.md` dan `/docs/operations/roadmap-todo`: scope user per cabang/outlet & aplikasi per user (undangan/form user, enforcement UI/API vertikal, test E2E) serta penggantian istilah teknis "slug" di UI pengguna (ID Toko/Alamat Toko/Kode/Nama Pendek/URL); belum diimplementasikan pada rilis ini.
- Test baru: `DocsPortalTest` (3 test) dan `AdminThemeMetronicTest` (2 test) lulus; QA Playwright 32 URL `/docs` lulus (200, semua gambar termuat, tanpa overflow/console error).
- Batasan tetap jujur: live Tripay/SMTP, restore drill MySQL, Lighthouse/axe penuh + field CWV, pentest/load/CSP strict nonce, fresh migration rollback, MySQL fisik + async queue worker produksi, dan E2E browser UI vertikal di perangkat nyata belum dijalankan.

## 2026-12-19 - v2.41.0: Analitik UTM, Lead Attribution & White-Label Landing Runtime
- Landing analytics: tabel `saas_landing_events`, kolom atribusi di `saas_leads`, cookie visitor anonim `saas_vid` (dikecualikan dari enkripsi cookie agar terbaca JS), script localStorage + hidden input otomatis di form kontak/newsletter semua template.
- Admin analitik `/saas/cms/landing/analytics` + export CSV UTM + tabel leads CMS menampilkan UTM.
- White-label landing runtime via custom domain terverifikasi reseller (`white_label_enabled`) / tenant: brand, logo, favicon, warna, theme-color, support email; manifest PWA mengikuti brand domain; domain belum terverifikasi tetap default.
- `RequirePair` mengecualikan route publik landing/manifest/newsletter agar domain kustom white-label tetap melayani halaman publik.
- Browser QA Playwright: UTM localStorage + hidden input + submit kontak/newsletter berhasil, lead DB teratribusi, mobile 390 tanpa overflow, 0 console error.
- Test `LandingAnalyticsWhiteLabelTest` (3 test); targeted suite 66 passed / 652 assertions.
- Full suite v2.41.0: **657 passed / 0 failed / 4496 assertions** (561.346 ms).
