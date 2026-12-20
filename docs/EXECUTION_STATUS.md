# EXECUTION STATUS - SAAS CORE MONOREPO

Tanggal: 2026-12-20 - Mode: continuous execution - Repository resmi: `origin` (`https://github.com/linducip2208/saaretail.git`), branch `main` (tanpa remote terpisah).

## 2026-12-20 - v2.51.0: Event Otomatis Host → Event Bus & Sinkronisasi Audit Aplikasi

- **Event otomatis POS Retail host**: `ProductEventPublisher` dipanggil dari `CheckoutService`/hook `Order`, `Payment`, `Expense`, `PurchaseOrder`, `Retur` → `sale.completed`, `payment.received`, `sale.refunded`, `payment.refunded`, `expense.recorded`, `purchase.received`; event id deterministik (`auto:sha1(...)`), best-effort, skip bila tidak ada tenant context / tabel central belum ada. `afterCommit` dipakai di produksi; test `RefreshDatabase` dijalankan langsung agar event dapat diverifikasi.
- **Event otomatis 4 vertikal host**: `VerticalEventPublisher` dari UI `TenantVerticalController` & API `Api\V1\VerticalController` — `resto.order.completed` saat pay; `workshop.service.invoiced` saat transisi invoiced; `laundry.order.completed` saat delivered/picked_up/paid; `pharmacy.sale.dispensed` saat dispensing FEFO; payload COGS dihitung dari sparepart/batch.
- **Test**: `ProductEventConnectivityTest` (POS Retail checkout → sale/payment event → laporan konsolidasi; cancel + expense → refund/opex; idempoten) + assertion event di `VerticalApiTest` (RestO/Bengkel/Laundry/Apotek) & `VerticalWorkspaceUiTest`; target group 23 test / 667 assertion lulus.
- **Audit fresh 13 kategori**: SAAS CORE 90 PASS, SAARetail 89 PASS, POS Retail 66 WARNING, POS RestO 66 WARNING, POS Bengkel 69 WARNING, POS Laundry NOT AUDITED, POS Apotek 35 FAIL (tree GitHub 0 file). Blueprint 5 POS 154 fitur `contracted`; `implementation_score` 0/100.
- **Dokumentasi & registry disinkronkan** dengan status host adapter/event/provisioning dan hasil audit fresh; klaim lama "provisioning BLOCKED karena bundle belum di-mount" & "POS Apotek 66 WARNING" dikoreksi.
- **Smoke beban lokal**: `tests/Browser/load-smoke.mjs` (`npm run qa:load`) 80 request / 8 concurrency: 80 OK, 0 error, p95 ~7s pada PHP built-in server single-thread (bukan benchmark produksi).
- **Full suite**: `php artisan test --compact tests/Feature` = **636 passed / 0 failed / 6.531 assertions**.
- **TODO eksternal tetap jujur**: repo `apotik` kosong/perlu diperbaiki, `laundrypro` private, repo eksternal belum punya kontrak API Core/tenant manager; Tripay/SMTP live, MySQL fisik/PITR, Supervisor staging, field CWV, pentest/load staging, CSP strict nonce, perangkat fisik & `apps/*` standalone.

## 2026-12-20 - v2.50.0: QA Aksesibilitas/Lighthouse, Verifikasi Migrasi & Backup/Restore MySQL, Provisioning Vertikal Async

- **Axe (WCAG 2.1 A+AA)**: `tests/Browser/axe-qa.mjs` (`npm run qa:axe`) - 24 halaman (9 publik, `/daftar`, 4 `/docs`, 7 `/saas`, `/app`, workspace, users, undangan) lulus 0 serious/critical. Perbaikan kontras token CSS (app/docs/metronic), `<main>` landing, footer target sentuh 24px, label form (pembungkusan implisit seluruh view admin/tenant + `for`/`id` pada form user), `aria-label` checkbox notifikasi/tombol cari/select lead & redirect, `aria-label` logo, badge solid Tabler, serta nav topbar responsif 1200-1500px tanpa overflow.
- **Lighthouse**: `tests/Browser/lighthouse-qa.mjs` (`npm run qa:lighthouse`) - mobile 5 halaman (`/`, `/produk`, `/harga/pos-retail`, `/docs`, `/docs/start/ringkasan`): Performance 71-89, Accessibility 100, Best Practices 100, SEO 100; desktop: Performance 98-100, Accessibility/Best Practices/SEO 100. Perbaikan: `robots.txt` dinamis ber-`Sitemap` absolut (file statis dihapus), dimensi eksplisit screenshot dokumentasi, `<main>` landing, target sentuh footer. QA proxy landing (`landing-qa.mjs`) 21 halaman x viewport lulus (overflow 0, 0 console error).
- **Migrasi MySQL fresh + rollback**: central fresh 87 tabel -> rollback 1 tabel; tenant fresh 107 tabel -> rollback 1 tabel (hanya `migrations`). Bug rollback diperbaiki: `dropForeign` sebelum `dropColumn` (`2026_12_18_000004_inventory_ledger_and_warehouse_stock`, `2026_10_01_000002_add_happyhour_to_discount_templates`), guard `deleted_at` (`2026_05_31_000030_fix_softdeletes_and_sessions_fk`), dan `table_areas` dengan `softDeletes` pada rollback cleanup restoran.
- **Backup/restore drill MySQL lokal**: central `pos:backup-database` (~0.49 MB) diimpor ke scratch -> 190 tabel & 2 tenant identik; tenant `saas:backup-tenant toko_demo --encrypt` + `saas:restore-tenant toko_demo --force` -> 6 user/0 order sebelum-sesudah sama, audit log tercatat. Kedua perintah mysqldump memakai `--no-tablespaces` (tanpa privilege `PROCESS`).
- **Async queue provisioning vertikal MySQL**: `queue:work database --once` memproses `ProvisionProductTenantJob`; `toko_demo-pos-resto` aktif di DB terisolasi `pt_posresto_8fc5c8e6a74fc8f5` (10 tabel, health ok). E2E browser `/app/workspace/vertical/pos-resto` pada MySQL nyata: buat meja, menu, order, transisi `confirmed -> preparing -> ready -> served -> paid` (Rp57.750), tanpa console error.
- **Test**: Full suite `tests/Feature` lulus 635 test / 6.353 assertion. Targeted 125 test / 2.680 assertion lulus (DocsPortal, SlugTerminology, AdminThemeMetronic, WebRoutes, CrawlCheck, PwaAndSitemap, TeamApp, BackupStreaming, SecurityHardening, ProductTenant, Provisioning, Landing*, SaasLandingPricing, PricingAdminUi, TenantMemberScope, VerticalWorkspaceUi, VerticalApi, ProductManagementAudit); setelah assertion baru (`robots.txt` absolut, width/height screenshot) 22 test / 1.450 assertion lulus ulang.
- **TODO terbuka (jujur)**: Tripay sandbox/live + SMTP live (butuh kredensial), isolasi server MySQL fisik terpisah (baru DB-per-tenant + user terbatas di MySQL lokal), provisioning worker Supervisor produksi, field Core Web Vitals, pentest/load test menyeluruh, CSP strict berbasis nonce, E2E perangkat fisik/HP + aplikasi standalone `apps/*`.

## 2026-12-20 - v2.49.0: Scope User per Toko/Aplikasi & Istilah UI Ramah Pengguna

- **Scope user tenant**: undangan `/app/team/undangan` + form `/app/team/users` memilih cabang/outlet & aplikasi/produk; migrasi `users.product_scopes` (tenant) dan `tenant_invitations.outlet_ids`/`product_scopes` (central); `TenantMemberScopeService`, `User::canAccessProduct()`; enforcement di UI/API vertikal, POS Retail web/API, dan workspace.
- **Istilah UI**: "slug" diganti Alamat Toko (subdomain)/ID Toko, Kode Produk, Kode Paket, Alamat URL, Kode (kategori/merek), Kode Role/Permission; pesan validasi + docs publik diperbarui; field/API internal tetap kompatibel.
- **Test**: `TenantMemberScopeTest` (2 test / 45 assertion) + `SlugTerminologyTest` (3 test) lulus; regresi Saas/Vertical/Team/WebRoutes/SecurityHardening/DocsPortal/AdminTheme lulus.
- **Migrasi MySQL lokal (existing) terverifikasi**: `php artisan saas:migrate-central` menerapkan `tenant_invitations.outlet_ids/product_scopes` di central; `php artisan saas:tenant-migrate --no-backup` menerapkan `users.product_scopes` ke 2 tenant aktif (`toko_demo`, `asap_uji`, 79 migrasi tercatat) tanpa error.
- **Dokumentasi**: `/docs/tenant/tambah-user-dan-scope` diperbarui + screenshot asli terbaru; roadmap/TODO publik & internal diperbarui.
- **Regresi Saas penuh**: 223 test dijalankan (222 lulus, 3.288 assertion); 1 kegagalan `ProductManagementAuditTest` karena brand panel "SAARetail" dianggap nama produk pada halaman terfilter — brand panel `/saas` dikembalikan ke "SAAS CORE"; test terkait (`ProductManagementAuditTest`, `AdminThemeMetronicTest`, `DocsPortalTest`, `SlugTerminologyTest`) lulus ulang 19 test / 1.462 assertion.
- **TODO terbuka (blocked/lingkungan)**: MySQL fisik + async queue worker produksi, Lighthouse/axe penuh + field CWV, live Tripay/SMTP + restore drill, pentest/load/CSP strict nonce/fresh migration rollback, E2E UI vertikal MySQL nyata/HP fisik + app standalone `apps/*`.

## 2026-12-20 - v2.48.0: Tema Admin Metronic `/saas` & Dokumentasi Publik `/docs`

- **Tema admin Metronic `/saas`**: aset `public/metronic/` (styles.css, core.bundle.js, ktui.min.js, keenicons, background auth), layout baru sidebar fixed/header sticky/dropdown akun/collapse/drawer mobile, bridge CSS `saas-bridge.css` untuk komponen legacy seluruh halaman admin, `saas-admin.js` untuk interaksi sidebar/tabs, login/MFA/dashboard dirapikan, `config/saas.php` app_version 2.48.0.
- **QA `/saas`**: 26 halaman diuji Playwright 1440/768/390 → 200, overflow 0, 0 console error, 0 request gagal; collapse sidebar, dropdown akun, drawer mobile & backdrop berfungsi; `saas-product-qa.js` desktop/tablet/mobile lulus.
- **Dokumentasi publik `/docs`**: 32 artikel Markdown dalam 8 kategori (`resources/docs/`), `DocsService` (front matter, TOC, shortcode screenshot, pencarian), `DocsController` index/section/show + route `/docs/{section}` & `/docs/{section}/{slug}`, layout docs responsif (`public/docs/docs.css`, `docs.js`), lightbox, drawer mobile, scrollspy TOC, 47 screenshot asli di `public/docs/screenshots/`, halaman Panel `/saas` disertakan lengkap dengan screenshot, termasuk panduan tambah user per toko/cabang/aplikasi + TODO scope aplikasi per user & penggantian istilah "slug".
- **QA `/docs`**: 32 URL (home, kategori, seluruh artikel) Playwright → 200, semua gambar termuat, 0 overflow desktop/mobile, 0 console error/request gagal, pencarian, lightbox, drawer mobile lulus.
- **Test**: `DocsPortalTest` (3 test) + `AdminThemeMetronicTest` (2 test) → 5 passed / 194 assertions. Full suite dijalankan ulang setelah batch ini (lihat evidence di commit/CHANGELOG).
- **TODO terbuka (belum diklaim selesai)**: MySQL fisik + async queue worker produksi, Lighthouse/axe penuh + field CWV, live Tripay sandbox/production + SMTP live + restore drill MySQL, pentest/load/CSP strict nonce/fresh migration rollback, E2E browser UI vertikal MySQL nyata/HP fisik + app standalone `apps/*`.

## Phase status
| Phase | Status | Bukti / catatan |
|---|---|---|
| 0 Discovery legacy | PARTIAL/VERIFIED | `docs/SAAS_CORE/LEGACY_FEATURE_PARITY.md` (inventaris read-only) |
| 1 Master blueprint | DONE | `MASTER_SAAS_CORE_MONOREPO_BLUEPRINT.md` (37+14 bagian, Mermaid) |
| 2 Monorepo foundation | IN PROGRESS | apps/packages/infrastructure/tests scaffold, CI workflow, 10+ shared package class |
| 3 SaaS Core foundation | IN PROGRESS | `BillingEngine`, `TenantProvisioner` (unit-tested); HTTP Laravel/UI belum |
| 4 Commercial SaaS | IN PROGRESS | billing idempotent + entitlement resolver; checkout/webhook route belum |
| 5 CMS & white-label | NOT STARTED | blueprint saja |
| 6 Shared engines | IN PROGRESS | inventory FEFO, sales, accounting journal, audit, document number, notification, workflow, reporting, permissions |
| 7 POS Retail | IN PROGRESS (shared core) | Inventory/Sales unit-tested; app HTTP/migration/UI belum |
| 8 POS Resto | IN PROGRESS (workflow) | RestoWorkflow unit-tested; app belum |
| 9 POS Bengkel | IN PROGRESS (workflow) | BengkelWorkflow unit-tested; app belum |
| 10 POS Laundry | IN PROGRESS (workflow) | LaundryWorkflow unit-tested; app belum |
| 11 POS Apotek | IN PROGRESS (workflow) | ApotekWorkflow unit-tested; app belum |
| 12 Enterprise features | NOT STARTED | blueprint saja |
| 13 Integration testing | NOT STARTED | belum ada app runtime |
| 14 Performance/security | PARTIAL | unit tests; load/pentest/backup drill belum |
| 15 Production readiness | IN PROGRESS | repository resmi `saaretail` (`main`), belum deploy produksi |

## Test evidence terkini
- `php artisan test --compact tests/Unit` → **52 passed / 0 failed / 238 assertions**.
- Targeted packages: control plane 3/25, pos core 3/29, workflows 4/?, accounting 3/?, shared engines 3/?, entitlement 2/?, foundation/governance 5+3.
- Full suite host terakhir: 598 passed / 3796 assertions (v2.37.0); belum dijalankan ulang setelah penambahan unit test terbaru.

## Exact next tasks (resume point)
1. Buat skeleton Laravel 13 per `apps/*` + composer path repositories; jalankan app health/route test.
2. Pindahkan/bungkus `BillingEngine`, `TenantProvisioner`, `InventoryLedger`, `SalesEngine`, workflow & accounting ke HTTP/API/UI `apps/saas-core` + POS apps.
3. Implementasi migration per app, isolation/E2E/security tests, CMS/white-label runtime, reporting/print.
4. Repository resmi tunggal: `origin` `https://github.com/linducip2208/saaretail.git` (`main`); tidak ada remote terpisah.
- Update terbaru: Analytics & CMS workflow engines ditambahkan; unit suite 56 passed / 280 assertions.

## 2026-12-19 — SAAS CORE Public Website, Pricing & CMS Revisions (v2.38.0)
- Implementasi runtime publik: `/`, `/produk`, `/produk/{slug}`, `/harga/{product?}`, `/bandingkan-paket`, `/fitur`, `/solusi`, `/tentang`, `/kontak` (GET/POST), `/wawasan`, `/wawasan/{slug}`.
- CMS reusable: settings, menu, banner, FAQ, testimonial, artikel, halaman published, leads; revisi halaman (`saas_cms_page_revisions`) + preview admin + restore; add-on scope produk (`plan_addons.product_slug`).
- Pricing dari `product_plans`, toggle bulanan/tahunan, perbandingan, CTA `/daftar?product=&plan=&cycle=`; `TenantProvisioner` menyimpan billing cycle; add-on difilter per produk.
- Test baru: `SaasLandingPricingTest` 7 test/98 assertions; `CmsPageRevisionTest` 3 test/34 assertions. Regresi CMS/landing/route 40 test/218 assertions lulus. Full suite & hasil final lihat `docs/SAAS_CORE_WEBSITE_FINAL_AUDIT.md`.
- Belum (jujur): visual section builder, custom CSS/scripts governance, white-label landing runtime, checkout/payment live, SMTP live, provisioning DB produk otomatis dari form publik, browser QA 3 viewport, sitemap route baru, pentest/load (repository resmi: `saaretail`).
- Remote push tetap ke `origin` (`saaretail.git`) `main`.

## 2026-12-19 — v2.39.0: Landing Page Builder CMS + 3 Template + Integrasi Tripay
- `/saas/cms/landing`: edit seluruh teks landing + pilih template `mockup`/`minimal`/`bold` + reset default + audit; service `LandingContentService`.
- Tripay: `TripayClient`, `TripayPaymentAdapter`, checkout invoice SaaS `/saas/billing` (idempoten), webhook `/api/v1/webhooks/saas/tripay` (X-Callback-Signature), POS `api_format=tripay` + preset + ENV.
- Test baru: `LandingCmsTemplateTest`, `TripayBillingTest`, `TripayPosTest`; belum uji live sandbox (kredensial belum ada) dan visual section builder bebas belum.

## 2026-12-19 — v2.40.0: Pricing Edit UI, PWA Landing Dinamis, Sitemap & Responsive Tablet
- CMS pricing UI lengkap: edit penuh product_plans & add-ons (harga/kuota/fitur/scope/plan/aktif), landing langsung mengikuti; test `PricingAdminUiTest`.
- PWA landing: `/manifest.webmanifest` dinamis dari branding CMS, link manifest/apple icon/theme-color + registrasi `sw.js` di semua template, `sw.js` cache v8 (+ `/manifest.webmanifest`); test `PwaAndSitemapTest`.
- Sitemap: static memuat route SaaS baru (`/produk`, `/harga`, `/bandingkan-paket`, `/fitur`, `/solusi`, `/tentang`, `/kontak`, `/wawasan`); CMS sitemap memuat artikel `/wawasan/{slug}` published saja.
- Responsive QA Playwright tablet 768×1024, landscape 1024×768, mobile landscape 844×390 untuk mockup/minimal/bold: HTTP 200, tanpa overflow, 0 console error.
- Sisa TODO: Lighthouse/aksesibilitas, white-label landing, visual section builder bebas, analytics/UTM, live Tripay/SMTP, provisioning produk non-retail.

- **v2.47.0:** drag-drop urutan & visibilitas 13 section bawaan landing sudah terverifikasi via admin + Playwright; sisa TODO: MySQL fisik/async worker, Lighthouse/axe penuh, live Tripay/SMTP/restore, pentest/load/CSP strict nonce/fresh migration rollback.

## 2026-12-19 — v2.47.0: Drag-Drop Urutan & Visibilitas Section Bawaan Landing
- `LandingSectionLayoutService` (`landing_section_layout`) + `/saas/cms/landing` UI drag-drop/naik-turun/tampil-sembunyi untuk 13 section bawaan; render publik via `data-landing-section` + skrip layout di ketiga template; audit + reset.
- Test `LandingSectionLayoutTest` (2 test / 39 assertions); verifikasi browser Playwright urutan kustom & section tersembunyi + overflow 0; full suite v2.47.0 **682 passed / 0 failed / 5346 assertions** (478.629 ms).
- Sisa TODO: uji isolasi MySQL fisik + async queue worker produksi, Lighthouse/axe penuh + CWV lapangan, live Tripay/SMTP/restore drill, pentest/load/CSP strict nonce/fresh migration rollback.

## 2026-12-19 — v2.46.0: UI Operasional 4 Vertikal, Form Builder Kontak & QA Aksesibilitas
- UI operasional 4 produk vertikal `/app/workspace/vertical/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}` (`TenantVerticalController`, `workspace-vertical.blade.php`) + link "Buka Operasional" di Workspace; DB Product Tenant terisolasi; test `VerticalWorkspaceUiTest` 4 test / 178 assertions.
- Form builder kontak landing (`LandingFormService`, route `POST /saas/cms/landing/contact-form`, UI di Landing Builder): field kustom teks/email/telp/textarea/select, validasi, jawaban masuk lead `Data form`, render 3 template; test `LandingFormBuilderTest` 2 test.
- QA aksesibilitas/CWV proxy `tests/Browser/landing-qa.mjs` (`npm run qa:landing`): 7 halaman × 3 viewport × 3 template = 63 halaman lulus; perbaikan heading hierarchy landing/footer + manifest/theme-color halaman wawasan/artikel.
- Full suite v2.46.0: **680 passed / 0 failed / 5307 assertions** (793.921 ms).
- Sisa TODO: drag-drop section bawaan, Lighthouse/axe penuh, isolasi MySQL fisik + async queue worker, live Tripay/SMTP/restore drill, pentest/load/CSP nonce/fresh migration rollback.

## 2026-12-19 — v2.45.0: API Vertikal, Governansi Aset CMS, Revisi Artikel, Redirect & Security Headers
- API operasional 4 vertikal `/api/v1/vertical/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}/...` di atas `ProductTenant` DB terisolasi (token tenant + `X-Tenant-Slug` + `EnsureCoreTenant`); test `VerticalApiTest` 3 test/134 assertion.
- Custom CSS/scripts landing dengan permission `cms.assets` terpisah (role `webmaster`), sanitasi CSS/JS, toggle render JS, reset menghapus aset; test `LandingAssetsGovernanceTest` 2 test (termasuk security headers global).
- Revisi artikel `saas_cms_post_revisions` + restore + UI CMS; test `CmsPostRevisionTest` 2 test.
- Redirect manager `saas_redirects` + middleware global + UI CMS; test `CmsRedirectManagerTest` 2 test.
- Security headers global web/admin/API.
- Targeted suite v2.45.0: 38 passed / 1037 assertions; full suite v2.45.0 **674 passed / 0 failed / 5078 assertions** (726.740 ms).
- Sisa TODO: UI operasional 4 vertikal, form builder + drag-drop section bawaan, isolasi MySQL nyata + async queue worker, Lighthouse/aksesibilitas, live Tripay/SMTP, backup-restore drill, pentest/load/CSP nonce. Repository resmi: `origin` `saaretail.git` (`main`).

## 2026-12-19 — v2.44.0: Layanan Domain Backend 4 Produk Vertikal (PosCore)
- `packages/pos-core/src/Vertical/{RestoService,BengkelService,LaundryService,ApotekService}.php`: layanan PDO transaksional untuk order meja + kitchen ticket + bayar, work order + estimasi + histori, order laundry + express/deposit + tahap + pickup, batch/FEFO + resep + guard farmasis + dispensing rollback + expiry alert.
- Test `VerticalDomainRuntimeTest` (4 test / 88 assertions) memakai 4 Product Tenant hasil provisi + migrasi nyata; seluruh operasi lulus; full suite v2.44.0 **665 passed / 0 failed / 4777 assertions** (692.363 ms).
- Dokumen: `docs/SAAS_CORE/VERTICAL_DOMAIN_SERVICES.md`.
- Sisa TODO: route/controller HTTP API + UI 4 vertikal, custom CSS/scripts governance, drag-drop section bawaan, isolasi MySQL nyata + async queue worker, Lighthouse/aksesibilitas, live Tripay/SMTP, pentest/load, backup-restore drill.
- Remote push tetap ke `origin` (`saaretail.git`) `main`.

## 2026-12-19 — v2.43.0: Custom Section Blocks Builder Landing
- `/saas/cms/landing`: editor section kustom (judul, HTML tersanitasi, style light/tint/dark, align, aktif) dengan tombol tambah/duplikat/naik-turun/hapus; route `POST /saas/cms/landing/sections`; setting `landing_custom_sections`; audit `cms.landing_sections_updated`; reset menghapus section kustom.
- Render section kustom aktif sebelum CTA di template `mockup`, `bold`, `minimal`; CSS `.custom-block` style/align.
- Test `LandingCustomSectionsTest` (2 test); targeted suite 23 passed / 524 assertions; full suite v2.43.0 **661 passed / 0 failed / 4689 assertions** (689.973 ms).
- TODO berikutnya: backend HTTP/API + UI operasional 4 vertikal, isolasi MySQL nyata + async queue worker, custom CSS/scripts governance, drag-drop section bawaan, Lighthouse/aksesibilitas, live Tripay/SMTP, pentest/load, backup-restore drill.
- Remote push tetap ke `origin` (`saaretail.git`) `main`.

## 2026-12-19 — v2.42.0: Provisioning Produk Vertikal & ProductSubscription dari /daftar
- Migrasi domain nyata untuk 4 produk: `database/product-migrations/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}`; default path di `config('saas.product_adapters')` + `domain_tables`; env override tetap ada.
- `/daftar` kini membuat `ProductSubscription` trial (plan & siklus billing dari form) + entitlement + `ProductTenant` DB terisolasi + bootstrap owner/outlet PUSAT + health check; audit `tenant.product_provisioned` / `tenant.product_provisioning_failed`; kegagalan adapter tidak membatalkan registrasi dan bisa di-retry dari panel.
- Test `VerticalProductProvisioningTest` (2 test); targeted suite 29 passed / 493 assertions (`VerticalProductProvisioningTest`, `ProductTenantTest`, `SaasLandingPricingTest`, `TenantPlanBillingTest`, `SubscriptionBillingTest`); full suite v2.42.0 **659 passed / 0 failed / 4620 assertions** (371.885 ms).
- Dokumentasi: `docs/SAAS_CORE/VERTICAL_PRODUCT_PROVISIONING.md`.
- Belum: endpoint HTTP/API + UI operasional 4 vertikal, uji isolasi MySQL nyata, async queue worker.
- Remote push tetap ke `origin` (`saaretail.git`) `main`.

## 2026-12-19 — v2.41.0: Analitik UTM, Lead Attribution & White-Label Landing Runtime
- Landing analytics: `saas_landing_events`, kolom UTM/referrer/landing_page/visitor_id di `saas_leads`, service `LandingAnalyticsService`, cookie visitor anonim `saas_vid` (non-enkripsi), script localStorage/hidden input di 3 template, admin `/saas/cms/landing/analytics`, export CSV UTM, tabel leads CMS.
- White-label landing runtime: custom domain terverifikasi reseller/tenant menimpa nama, logo, favicon, warna, theme-color, support email di landing & `/wawasan` & manifest PWA; domain belum verifikasi/domain pusat tetap default.
- `RequirePair` mengecualikan route publik landing/manifest/newsletter; middleware `encryptCookies(except: ['saas_vid'])`.
- Test `LandingAnalyticsWhiteLabelTest` (3 test), targeted suite 66 passed / 652 assertions; full suite v2.41.0 **657 passed / 0 failed / 4496 assertions** (561.346 ms); browser QA Playwright UTM + submit form + lead DB + mobile 390 + 0 console error.
- Belum: visual section builder, custom CSS/scripts governance, Lighthouse/aksesibilitas, pentest/load, live Tripay/SMTP, provisioning produk non-retail (batch berikut).
- Remote push tetap ke `origin` (`saaretail.git`) `main`.

