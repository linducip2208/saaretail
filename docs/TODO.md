## 2026-12-27 - Revamp Visual Landing, Login & Token Dashboard (v2.62.0)

- [x] **Revamp landing publik**: palet editorial forest/teal, font lokal Manrope + Plus Jakarta Sans, tipografi hero tegas, kartu/shadow tinted, tombol hover/active/focus-visible, CTA/footer deep forest, reduced-motion; brand kustom tetap dihormati; varian mockup/minimal/bold.
- [x] **Revamp login**: panel hero forest aksen brand, form input/focus ring, tombol polish, latar krem hangat.
- [x] **Revamp token dashboard `/app`**: primary forest, accent gold, surface/background warm-neutral, dark mode, font lokal Manrope/Plus Jakarta.
- [ ] Lanjutan backlog: aplikasi standalone `apps/*`, link menu halaman bukti pembayaran, eksternal live payment/SMTP/device/MySQL PITR.

## 2026-12-26 - Verifikasi Bukti Pembayaran Portal & Laporan Chunked (v2.61.0)

- [x] **Portal pembayaran pelanggan**: upload bukti transfer (metode/nominal/catatan/file) + riwayat status di `/portal/order/{id}`; halaman tenant `/app/payment-proofs` verifikasi/tolak bukti (permission `view-transaksi`/`edit-transaksi`, scope outlet), verifikasi membuat `Payment`, update `remaining_amount`/`payment_status`/`order_status`, anti dobel; migrasi kolom verifikasi `payment_proofs`; test `PaymentProofVerificationTest`.
- [x] **Query laporan chunked**: `FinancialReportService::consolidated` streaming `lazyById(1000)` + akumulasi grup; `tax_detail` `lazyById(500)`.
- [x] **Template fitur industri per paket**: fitur default plan per produk (RestO meja/kitchen/reservasi, Bengkel work-order/estimasi/booking, Laundry tahap/pickup/tracking, Apotek batch-fefo/resep/interaksi, Retail kasir/inventory/barcode) + tier Pro/Business; `featureTemplates()`; test `PlanTemplateTest`.
- [x] **SSO OIDC generik**: `OidcService` (discovery/endpoint eksplisit, state+nonce, exchange code, userinfo/id_token, auto-provision opsional), route `/auth/oidc` + callback, tombol login SSO, config `SAAS_OIDC_*`; test `OidcSsoTest`.
- [ ] Lanjutan backlog: aplikasi standalone `apps/*`, menyambungkan link menu halaman bukti pembayaran (jika perlu), eksternal live payment/SMTP/device/MySQL PITR.

## 2026-12-26 - Tagihan Overage Otomatis, Top-Up Kuota Mandiri & Multi-Provider Kurs (v2.60.0)

- [x] **Tagihan overage otomatis**: overage transaksi (dibatasi spend cap) masuk sebagai line item `overage` di invoice perpanjangan produk (`processLifecycle`), idempoten per `period_key`; test `MeteredBillingTest`.
- [x] **Top-up kuota/add-on mandiri**: `TenantPlanService::purchaseAddon` + route `workspace.addons.purchase` + form `/app/workspace`; bayar dari saldo prepaid wallet (auto-pay invoice), add-on aktif dengan masa berlaku siklus & perpanjangan, kuota langsung bertambah; test `MeteredBillingTest`.
- [x] **Provider kurs >2**: `SAAS_EXCHANGE_RATE_PROVIDERS` JSON array provider tambahan setelah primary & fallback; test `MultiCurrencyTest`.
- [x] **Kuota pool reseller**: `resellers.tenant_quota`, field & tampilan pemakaian di `/saas/resellers`, `ResellerService::canAcceptTenant/remainingTenantQuota`, atribusi ditolak aman saat kuota penuh; test `InternalGapClosureTest`.
- [x] **Laporan pajak detail**: report company `tax_detail` per event (tanggal/produk/outlet/event/sumber/pajak/kurs/currency) + kategori financial katalog; test `EventReportingTest`.
- [x] **Nomor halaman PDF laporan**: footer `Halaman X dari Y` via DomPDF page_text pada `reports/pdf` (pdfResponse + export async); test render PDF lulus.
- [ ] Lanjutan backlog: chunk query jutaan baris untuk ekspor besar, SSO/OIDC, template fitur industri detail, customer portal pembayaran, aplikasi standalone `apps/*`, eksternal live payment/SMTP/device/MySQL PITR.

## 2026-12-26 - CSP Strict Penuh, Web Push VAPID & Event Alert Plan (v2.59.0)

- [x] **CSP strict penuh**: 162 handler inline direfaktor ke delegasi `safe-ui.js` (`data-confirm/call/action/...`) + event delegation POS; `SecurityHeaders` kini `script-src-attr 'none'`; tidak ada atribut `onclick/onsubmit/onchange/onerror` tersisa di view; test `SecurityHardeningTest` + `TilloraPageAuditTest` (skip route workspace vertikal yang butuh entitlement).
- [x] **Web Push VAPID + service worker**: `WebPushService` (aes128gcm RFC8291 + VAPID ES256), command `push:vapid-keys`, config `SAAS_VAPID_*`, kolom `p256dh`/`auth` di `saas_push_tokens`, `vertical-push.js` registrasi otomatis dari halaman publik reservasi/booking, `sw.js` v9 `push` + `notificationclick`; test `WebPushTest`, `VerticalWorkspaceUiTest`.
- [x] **Event alert plan**: `PlanAlertService` (`plan.limit_approached`, `plan.limit_reached`, `plan.upgraded`, `plan.downgraded`, `plan.cancelled`) terhubung ke subscribe/change/cancel, kuota transaksi, kuota API, dan `saas:collect-usage`; dedupe cache; test `PlanAlertTest`.
- [x] **Provider kurs berlapis/fallback**: provider fallback (`SAAS_EXCHANGE_RATE_FALLBACK_*`) dicoba otomatis bila provider utama gagal; hasil memuat provider/attempts/failed_providers; test `MultiCurrencyTest`.
- [x] **Metered spend cap + hard-block**: `product_plans.max_overage_amount`, field admin harga overage/spend cap/soft limit, `EntitlementService::transactionOverageDecision` (overage diizinkan selama ≤ spend cap, hard-block bila cap kosong/terlampaui), kuota transaksi POS Retail memakai plan aplikasi + fallback plan dasar, `quotaSummary` memuat spend cap; test `MeteredBillingTest`.
- [x] **Sinkronisasi dokumen MD stale**: catatan pembaruan status di `PRD_GAP_ANALYSIS.md`, `FEATURE_COMPLETION_MATRIX.md`, `MASTER_FINALIZATION_100.md`, `PRODUCTION_READINESS.md`, `SAAS_GAP_ANALYSIS.md`, `ROADMAP.md`, `roadmap-todo.md`.
- [ ] Lanjutan backlog: top-up kuota mandiri/self-service penuh, tagihan overage otomatis ke invoice periodik, laporan pajak detail/chunk jutaan baris, SSO/OIDC, reseller plan hierarchy/pool kuota, template fitur industri detail, customer portal pembayaran, aplikasi standalone `apps/*`, eksternal live payment/SMTP/device/MySQL PITR.

## 2026-12-26 - QR Bengkel/Laundry, Push Token, Sinkron Kurs & Laporan Lintas Kurs (v2.58.0)

- [x] **QR tautan Bengkel & Laundry**: view `vertical-public/link-qr`, route QR booking/work order Bengkel + QR tracking Laundry (signed URL), thumbnail & tombol QR di workspace; test `VerticalWorkspaceUiTest`.
- [x] **Push device token per pelanggan**: migrasi central `saas_push_tokens`, model `SaasPushToken`, `PushTokenService`, endpoint signed `POST /push-token/{productTenant}`, payload `device_tokens` di `VerticalCustomerNotifier`/`NotificationService`, isolasi token per pelanggan; test `VerticalWorkspaceUiTest`.
- [x] **Sinkron kurs API eksternal**: `ExchangeRateSyncService` (config env `SAAS_EXCHANGE_RATE_*`), command `finance:sync-rates`, tombol Sinkron kurs API di `/app/exchange-rates`, jadwal harian opsional; test `MultiCurrencyTest`.
- [x] **Laporan lintas kurs**: konversi `FinancialReportService::consolidated` memakai kurs historis + meta `converted_currencies`/`fx_rates`, fallback `excluded_currencies` bila kurs belum ada; test `EventReportingTest`.
- [ ] Lanjutan backlog: refactor inline `onclick`/`onsubmit` ke `addEventListener` (hapus `script-src-attr 'unsafe-inline'`), registrasi token push otomatis dari JS halaman publik + VAPID/service worker push, provider kurs berlapis/fallback, export laporan PDF multi-kurs.

## 2026-12-26 - QR Lokal, Email/Push Pelanggan Vertikal, CSP Nonce & Multi-Currency (v2.57.0)

- [x] **QR kode gambar lokal**: `QrCodeService` (chillerlan/php-qrcode) + thumbnail QR per meja RestO + halaman cetak QR (`/app/workspace/vertical/pos-resto/tables/{table}/qr`) bertanda tangan; test `VerticalPublicLinksTest`.
- [x] **Notifikasi email/push pelanggan vertikal**: `VerticalCustomerNotifier` mendukung email (footer white-label) + push (bila `saas.push_endpoint` aktif); field email di reservasi RestO, booking Bengkel, order Laundry; notifikasi status reservasi/work order/laundry memakai email pelanggan; migrasi email `reservations` & `service_bookings`; test `VerticalWorkspaceUiTest`.
- [x] **CSP nonce**: middleware `SecurityHeaders` mengirim `Content-Security-Policy` HTML berbasis nonce; 101 tag script di 79 view memakai `nonce="{{ csp_nonce() }}"`; test `SecurityHardeningTest`. Sisa transisi: handler atribut (`onclick`/`onsubmit`) masih `script-src-attr 'unsafe-inline'` sampai direfaktor ke `addEventListener`.
- [x] **Multi-currency POS**: `CurrencyService` + checkout `currency` server-side rate dari `exchange_rates`, simpan `orders.currency`/`exchange_rate`, konversi payment ke rupiah, pilihan mata uang & kembalian di modal POS, kurs di struk, split bill mewarisi kurs; test `MultiCurrencyTest`.
- [x] **Verifikasi**: 27 test / 498 assertion lulus (`CheckoutService`, `MultiCurrency`, `ProductOutletPrice`, `SecurityHardening`, `VerticalPublicLinks`, `VerticalWorkspaceUi`); `view:cache` OK.
- [ ] Lanjutan backlog: refactor inline `onclick`/`onsubmit` ke listener (CSP tanpa `script-src-attr`), kurs otomatis/API kurs, multi-currency laporan lintas kurs, push device token per pelanggan, QR untuk tautan Bengkel/Laundry.

## 2026-12-26 - Harga Produk per Outlet (v2.56.0)

- [x] **Harga per outlet (override)**: tabel `product_outlet_prices`, model + `ProductPriceResolver`, checkout server-side memakai harga override outlet, endpoint POS products/barcode menampilkan harga per outlet, UI kelola override di `/app/product-pricing` dengan permission + isolasi outlet.
- [x] **Verifikasi**: `ProductOutletPriceTest` + regresi Checkout/SplitBill/RetailPrdGap/POS/Api/Tillora = 35 test / 154 assertion lulus; view cache OK.
- [ ] Lanjutan backlog: QR image lokal, notifikasi email/push pelanggan vertikal, CSP nonce, multi-currency.
## 2026-12-26 - Reservasi Meja RestO & Reseller Multi-Tier (v2.55.0)

- [x] **Reservasi Meja RestO Online**: signed URL `/reservasi/{productTenant}`, validasi kapasitas & bentrok ±2 jam, status booked/seated/cancelled/no_show + sinkron status meja, notifikasi WA, panel reservasi di workspace; test end-to-end.
- [x] **Reseller multi-tier + auto payout**: parent reseller & persen komisi override, komisi otomatis 2 level, form admin + pencegahan siklus, batch payout komisi approved (`auto_payout`), audit; test perhitungan & payout.
- [x] **Verifikasi**: 20 test / 502 assertion lulus (VerticalWorkspaceUi, VerticalPublicLinks, InternalGapClosure); view cache OK.
- [ ] Lanjutan backlog: QR image lokal, notifikasi email/push pelanggan vertikal, price per outlet, CSP nonce, multi-currency/price list lanjutan.
## 2026-12-25 - Notifikasi Pelanggan Vertikal & Booking Servis Online (v2.54.0)

- [x] **Notifikasi WhatsApp otomatis pelanggan Laundry & Bengkel** via `VerticalCustomerNotifier` + NotificationService (outbox `saas_notifications`; adapter eksternal tetap opsional/tidak hardcode). Laundry menyimpan nama/no. WA pelanggan dan mengirim link tracking tiap perubahan status; Bengkel mengirim update status + link approval saat `estimated` serta notifikasi booking.
- [x] **Booking Servis Online Bengkel**: migrasi `service_bookings`, halaman publik signed URL `/booking/{productTenant}`, notifikasi WA, panel booking di workspace (Konfirmasi / Batal / Jadikan Work Order), service `createBooking/updateBookingStatus/convertBookingToWorkOrder`; test end-to-end.
- [x] **Recall batch Apotek lanjutan**: tombol Pulihkan (`unrecall`), audit `apotek.batch_recalled`/`apotek.batch_unrecalled`, test `recalled_at` null.
- [x] **Verifikasi**: 21 test / 594 assertion lulus (VerticalWorkspaceUi, VerticalPublicLinks, VerticalApi, InternalGapClosure); view cache OK.
- [ ] Lanjutan backlog: QR image lokal, notifikasi email/push pelanggan vertikal, booking RestO/reservasi meja, multi-tier reseller & payout otomatis, CSP nonce, price per outlet.
## 2026-12-25 - Fitur Baru Lintas Aplikasi (v2.53.0)

- [x] **Data Import Wizard** /app/import: produk & pelanggan CSV, header fleksibel, laporan error, duplikat dilewati, template unduhan; test `ImportDataTest` (3 test / 35 assertion).
- [x] **Tautan publik pelanggan vertikal (signed URL)**: RestO self-order meja `/pesan/{pt}/{table}`, Bengkel approval estimasi `/approval/{pt}/{workOrder}`, Laundry tracking `/tracking/{pt}/{order}`; tautan di UI operasional vertikal; test `VerticalPublicLinksTest` (3 test / 57 assertion).
- [x] **POS Apotek**: interaksi obat + peringatan saat resep dibuat/divalidasi, resep 2 obat di UI, recall batch (FEFO melewati batch recalled), command `saas:product-tenant-migrate`; test `VerticalWorkspaceUiTest` (5 test / 217 assertion).
- [x] **Prepaid Wallet tenant**: tabel wallet + ledger, top-up admin di `/saas/billing`, saldo & riwayat di Workspace, auto-pay invoice dari saldo (`provider_code=wallet`), audit; test `InternalGapClosureTest`.
- [x] **Verifikasi targeted**: 49 test / 966 assertion lulus (Vertical API/provisioning/domain/workspace/public links, SubscriptionBilling, CommercialOps, ImportData, InternalGapClosure).
- [ ] Lanjutan backlog produk: QR kode gambar (bukan hanya link), notifikasi WA otomatis dari link pelanggan, recall batch restore/unrecall, booking bengkel, multi-tier reseller, CSP nonce.
## 2026-12-25 - Penutupan Gap Internal Host (v2.52.0)

- [x] Anti-spam registrasi `/daftar`: honeypot `website` + time-trap token terenkripsi, test `InternalGapClosureTest`.
- [x] Riwayat login tenant `/app/team/keamanan` (50 aktivitas terakhir, isolasi per email) + tautan dari Users & tim.
- [x] Rotasi secret webhook (`POST /app/workspace/webhooks/{webhook}/rotate`), secret tampil sekali, audit, isolasi tenant/role.
- [x] Rate limit API Core per-key/tenant + kolom `rate_limit_per_minute` + bobot endpoint berat (`ThrottleCoreApiKey`).
- [x] Grace period lisensi offline (`SAAS_LICENSE_GRACE_DAYS`, default 7 hari, `grace=true`/`grace_until`, token tetap valid lalu `LICENSE_EXPIRED`).
- [x] Rekonsiliasi bank manual di `/app/bank-statements` (Cocokkan/Batal, tipe & ID transaksi, isolasi outlet) + test.
- [x] Audit SEO CMS `/saas/cms/seo-audit` (`CmsSeoAuditService`: meta, cover/OG, konten tipis, duplikasi) + test.
- [x] Email laporan harian HTML brand-aware (`DailyReportMail`) + lampiran XLSX + test.
- [x] Monitoring antrian `/saas/antrian` (failed jobs, pending, retry, hapus, audit) + test.
- [x] CI diperluas: lint, composer validate, unit + feature tests, build Vite.
- [x] Dokumentasi: `docs/SAAS_CORE/TECHNICAL_DEBT.md` status v2.52.0; sisa gap eksternal tetap dicatat dan tidak diklaim lolos.
- [ ] Gap eksternal/backlog: Tripay/Midtrans/SMTP live, WA/push endpoint, repo mandiri 5 POS & Flutter, server MySQL fisik/off-site/PITR, Supervisor staging/produksi, pentest/load staging, CSP nonce, marketplace multi-tier.
## 2026-12-20 - Event Otomatis Host → Event Bus & Sinkronisasi Audit Aplikasi (v2.51.0)

- [x] **Event otomatis POS Retail host**: `ProductEventPublisher` + hook model/CheckoutService mengirim `sale.completed`, `payment.received`, `sale.refunded`, `payment.refunded`, `expense.recorded`, `purchase.received` ke inbox/ledger konsolidasi/outbox webhook (idempoten, best-effort, aktif hanya saat tenant context). Test `ProductEventConnectivityTest`.
- [x] **Event otomatis 4 vertikal host**: `VerticalEventPublisher` dipanggil dari UI & API untuk `resto.order.completed`, `workshop.service.invoiced` (+COGS sparepart), `laundry.order.completed`, `pharmacy.sale.dispensed` (+COGS FEFO). Assertion ditambahkan di `VerticalApiTest` & `VerticalWorkspaceUiTest`.
- [x] **Audit aplikasi fresh 13 kategori (2026-12-20)**: SAAS CORE 90 PASS, SAARetail 89 PASS, POS Retail 66 WARNING, POS RestO 66 WARNING, POS Bengkel 69 WARNING, POS Laundry NOT AUDITED, POS Apotek 35 FAIL (tree GitHub 0 file). Blueprint 5 POS: 154 fitur `contracted`, `implementation_score` tetap 0/100 (bukti repo eksternal belum ada).
- [x] **Dokumentasi disinkronkan**: `PRODUCT_REGISTRY.md`, `PRODUCT_INTEGRATION_STANDARD.md`, `POS_*_INTEGRATION.md`, `FEATURE_COMPLETION_MATRIX.md`, `TECHNICAL_DEBT.md`, `PRODUCTION_READINESS.md`, `docs/SAAS_CORE/README.md`, catatan `integration_notes` registry.
- [x] **Smoke beban lokal**: `tests/Browser/load-smoke.mjs` (`npm run qa:load`): 80 request / 8 paralel = 80 OK, 0 error (bukan benchmark produksi).
- [x] **Full suite**: `tests/Feature` 636 test / 6.531 assertion lulus (0 gagal).
- [ ] **Repo eksternal POS**: perbaiki repo `linducip2208/apotik` (tree 0 file / audit 35 FAIL), buka/verifikasi akses `laundrypro` (private/404), dan implementasikan kontrak API Core v1 + TenantDatabaseManager di repo `posretail`/`posresto`/`bengkel` (audit saat ini 66/69 WARNING).
- [ ] **Sisa TODO eksternal**: Tripay/SMTP live, server MySQL fisik terpisah/PITR off-site, Supervisor staging/produksi, field Core Web Vitals, pentest/load staging, CSP strict nonce, perangkat fisik & `apps/*` standalone.

## 2026-12-20 - QA Aksesibilitas/Lighthouse, Migrasi & Backup/Restore MySQL, Provisioning Vertikal Async (v2.50.0)

- [x] **Audit axe-core (WCAG 2.1 A+AA)**: `tests/Browser/axe-qa.mjs` (`npm run qa:axe`) memeriksa 24 halaman publik, `/docs`, `/saas`, `/app`, workspace, users & undangan; hasil akhir 0 pelanggaran serious/critical. Perbaikan: kontras token warna app/docs/Metronic, label & kontrol form seluruh view admin/tenant, `aria-label` checkbox/tombol ikon/select, `<main>` landing, target sentuh footer, badge solid Tabler.
- [x] **Audit Lighthouse lokal**: `tests/Browser/lighthouse-qa.mjs` (`npm run qa:lighthouse`); mobile Performance 71-89, Accessibility/Best Practices/SEO 100; desktop Accessibility/Best Practices/SEO 100. Perbaikan `robots.txt` dinamis (Sitemap absolut), dimensi eksplisit gambar dokumentasi, `<main>`, target sentuh.
- [x] **Verifikasi migrasi MySQL fresh + rollback**: database central fresh 87 tabel -> rollback 1 tabel; tenant fresh 107 tabel -> rollback 1 tabel; 4 perbaikan migration rollback (dropForeign sebelum dropColumn, guard deleted_at, softDeletes table_areas).
- [x] **Backup & restore drill MySQL lokal**: central `pos:backup-database` -> import scratch (190 tabel/2 tenant identik); tenant encrypted `saas:backup-tenant toko_demo --encrypt` -> `saas:restore-tenant toko_demo --force` (verifikasi user/order + audit). Perintah mysqldump kini memakai `--no-tablespaces`.
- [x] **Async queue worker + provisioning vertikal MySQL lokal**: `queue:work database --once` memproses `ProvisionProductTenantJob`; DB terisolasi `toko_demo-pos-resto` aktif (10 tabel, health ok). E2E browser UI RestO MySQL nyata: meja/menu/order + transisi sampai paid Rp57.750 tanpa console error.
- [x] **QA proxy landing**: `landing-qa.mjs` 21 halaman x viewport lulus (overflow 0, 0 console error).
- [ ] **Tripay sandbox/live + SMTP live**: butuh `TRIPAY_API_KEY`, `TRIPAY_PRIVATE_KEY`, `TRIPAY_MERCHANT_CODE`, URL callback HTTPS publik, dan kredensial SMTP.
- [ ] **Isolasi server MySQL fisik terpisah**: saat ini tenant memakai database & user MySQL terpisah di server lokal yang sama; uji multi-host/HA butuh server DB kedua.
- [ ] **Supervisor queue worker produksi**: konfigurasi ada di `DEPLOYMENT.md`; belum dijalankan di server staging/produksi.
- [ ] **Core Web Vitals lapangan**: Lighthouse lokal sudah ada; data lapangan (CrUX/RUM) butuh trafik produksi.
- [ ] **Pentest & load test menyeluruh**: load smoke lokal belum menggantikan uji beban staging; pentest independen belum.
- [ ] **CSP strict berbasis nonce**: security headers global sudah ada; migrasi inline script/handler ke nonce + refactor `onclick` belum.
- [ ] **E2E perangkat fisik/HP + aplikasi standalone `apps/*`**: E2E browser MySQL lokal sudah; perangkat nyata dan app standalone belum.

## 2026-12-20 - Scope User per Toko/Aplikasi & Istilah UI Ramah Pengguna (v2.49.0)

- [x] **Tambah user tenant per toko/cabang & aplikasi**:
      - `/app/team/users` membuat user + role + checkbox outlet (`user_outlet`) + checkbox aplikasi/produk; `/app/team/undangan` mengirim undangan email 7 hari dengan pilihan cabang/outlet dan aplikasi/produk, lalu otomatis membuat `GlobalUser` + `TenantMembership` + user tenant + `user_outlet` + scope aplikasi saat diterima.
      - Isolasi tenant tetap berjalan: Karyawan A yang diundang/dibuat hanya di Toko A hanya punya membership Toko A; Karyawan B hanya di Toko B; satu email lintas toko memilih toko di `/pilih-toko`.
      - Scope aplikasi per user: kolom tenant `users.product_scopes` (JSON nullable; null = semua aplikasi aktif) + kolom central `tenant_invitations.outlet_ids` & `product_scopes`; service `TenantMemberScopeService` normalisasi hanya aplikasi entitled tenant; method `User::canAccessProduct()` / `accessibleProductSlugs()` / `hasProductRestrictions()`.
      - Enforcement: `TenantVerticalController` (UI workspace vertikal), `VerticalController` (API vertikal), `EnsureTenantSession` (permukaan POS Retail `/app`, `/pos`, `/api/pos`), `EnsureCoreTenant` (header `X-Product` / path vertikal), middleware `EnsureRetailProductAccess` (API POS Retail), dan tombol "Buka Operasional" di workspace. User yang dibatasi aplikasi lain mendapat 403 (`PRODUCT_FORBIDDEN`).
      - Test `TenantMemberScopeTest` (2 test / 45 assertion): undangan dengan outlet + aplikasi, penerapan saat diterima, penolakan `/app`, `/pos`, dan `/api/v1/products`, validasi aplikasi tidak entitled, owner selalu akses penuh.
      - Dokumentasi publik diperbarui di `/docs/tenant/tambah-user-dan-scope` dengan screenshot asli `/app/team/users` dan `/app/team/undangan`.
- [x] **Ganti istilah "slug" di seluruh UI pengguna**:
      - Tenant → **Alamat Toko (subdomain)** di `/daftar` dan **ID Toko** di tabel admin/dashboard/tenant/reseller/backup; produk → **Kode Produk**; paket/add-on → **Kode Paket**; halaman/artikel → **Alamat URL**; kategori/merek → **Kode**; peran/permission → **Kode Role / Kode Permission**.
      - Field/kolom/API/header internal (`name="slug"`, `X-Tenant-Slug`, `slug` DB) tetap kompatibel; pesan validasi custom (`PublicController`, `ProductPlanController`, `BackupController`, `CmsController`, `PlanController`, `WebsiteController`) memakai istilah ramah pengguna.
      - Dokumentasi publik (`resources/docs/**`) diperbarui memakai istilah Alamat Toko/ID Toko/Kode Paket/Alamat URL (header teknis API tetap didokumentasikan).
      - Test `SlugTerminologyTest` (3 test): label `/daftar` & pesan validasi, scan Blade tidak ada label "Slug" yang tampil, dan halaman admin memakai istilah ramah pengguna.

## 2026-12-20 - Tema Admin Metronic `/saas` & Dokumentasi Publik `/docs` (v2.48.0)

- [x] **Tema admin Metronic untuk `/saas`**: aset Metronic disalin ke `public/metronic/` (styles, core bundle,
  KTUI, keenicons, background auth), `resources/views/saas/layout.blade.php` memakai sidebar fixed, header
  sticky, dropdown akun, collapse sidebar, dan drawer mobile; `public/metronic/css/saas-bridge.css` menyelaraskan
  seluruh komponen legacy (card, tabel, form, tombol, badge, tabs, chart, alert) + `saas-admin.js` untuk toggle
  sidebar/tabs. Login, MFA, dan dashboard `/saas` dirapikan.
- [x] **Verifikasi browser `/saas`**: 26 halaman admin dicek pada desktop 1440, tablet 768, dan mobile 390
  (200, overflow 0, 0 console error, 0 request gagal), collapse sidebar, dropdown akun, dan drawer mobile
  berfungsi; `tests/Browser/saas-product-qa.js` lulus desktop/tablet/mobile.
- [x] **Dokumentasi publik lengkap di `/docs`**: `App\Services\Docs\DocsService` memuat 31 artikel Markdown dari
  `resources/docs/` (8 kategori: Mulai, Website & CMS, Panel SaaS `/saas`, Workspace Tenant, POS Retail,
  Aplikasi Vertikal, API & Integrasi, Operasional & Rilis) dengan front matter, TOC otomatis, shortcode
  screenshot, pencarian, dan halaman kategori/artikel; `DocsController` + `routes/web.php` menambah
  `/docs/{section}` dan `/docs/{section}/{slug}`; desain responsif `public/docs/docs.css`, drawer mobile,
  lightbox screenshot, dan scrollspy TOC di `public/docs/docs.js`.
- [x] **Screenshot asli aplikasi**: 45 screenshot JPEG dari aplikasi berjalan di `public/docs/screenshots/`
  (landing publik, login SaaS/tenant, 30+ halaman `/saas` termasuk mobile/sidebar, workspace tenant) ditambah
  screenshot asli POS Retail yang sudah ada; dokumentasi memuat screenshot panel `/saas` di bawah kategori
  khusus `/saas`.
- [x] **QA dokumentasi**: 32 URL `/docs` (home, kategori, seluruh artikel) status 200, seluruh gambar termuat,
  overflow 0 di desktop/mobile, 0 console error/request gagal, pencarian, lightbox, dan drawer mobile lulus;
  test `DocsPortalTest` (3 test) + `AdminThemeMetronicTest` (2 test) lulus.
- [x] **TODO & rilis**: `VERSION` 2.48.0, `CHANGELOG.md`, `config/saas.php` (`app_version`), halaman publik
  Roadmap & TODO di `/docs/operations/roadmap-todo`.
- [ ] Uji isolasi MySQL fisik + provisioning async queue worker produksi untuk produk vertikal.
- [ ] Lighthouse/axe penuh + Core Web Vitals lapangan (QA proxy DOM/LCP/CLS sudah ada).
- [ ] Uji live Tripay sandbox/production + SMTP live + backup-restore drill MySQL.
- [ ] Pentest/load test, CSP strict berbasis nonce, verifikasi migrasi MySQL fresh + rollback.
- [ ] Uji browser E2E UI vertikal pada MySQL nyata/HP fisik + aplikasi standalone `apps/*`.

- [x] **Repository resmi tunggal: `origin` `https://github.com/linducip2208/saaretail.git` (`main`)** -
      tidak ada remote terpisah; catatan produk SAAS CORE di registry menunjuk repo resmi `saaretail`.

## 2026-12-19 - Drag-Drop Urutan & Visibilitas Section Bawaan Landing (v2.47.0)

- [x] **Layout section bawaan landing**: `/saas/cms/landing` punya pengaturan urutan (drag-and-drop / tombol
      naik-turun) & tampil/sembunyi untuk 13 section bawaan via `POST /saas/cms/landing/section-layout`
      (`landing_section_layout`); validasi key, audit, reset menghapus setting.
- [x] **Render publik**: atribut `data-landing-section` + skrip layout di semua template; verifikasi browser
      Playwright urutan kustom & section tersembunyi; test `LandingSectionLayoutTest` (2 test).
- [ ] Uji isolasi MySQL fisik + provisioning async queue worker produksi untuk produk vertikal.
- [ ] Lighthouse/axe penuh + Core Web Vitals lapangan (QA proxy DOM/LCP/CLS sudah ada).
- [ ] Uji live Tripay sandbox/production + SMTP live + backup-restore drill MySQL.
- [ ] Pentest/load test, CSP strict berbasis nonce, verifikasi migrasi MySQL fresh + rollback.

## 2026-12-19 - UI Operasional 4 Vertikal, Form Builder Kontak & QA Aksesibilitas (v2.46.0)

- [x] **UI operasional 4 produk vertikal** `/app/workspace/vertical/{product}` + link "Buka Operasional" di
      Workspace: RestO (meja/menu/order/kitchen/pay), Bengkel (work order/item/transisi), Laundry
      (layanan/order/pickup/tahap), Apotek (obat/batch/resep/validasi farmasis/FEFO/expiring); DB Product
      Tenant terisolasi; test `VerticalWorkspaceUiTest` (4 test / 178 assertion).
- [x] **Form builder kontak landing** (field kustom teks/email/telp/textarea/select, key aman/unik, validasi
      server, jawaban masuk lead `Data form`, render semua template, reset menghapus); test
      `LandingFormBuilderTest` (2 test).
- [x] **QA aksesibilitas & CWV proxy otomatis** `tests/Browser/landing-qa.mjs` (`npm run qa:landing`):
      7 halaman x 3 viewport x 3 template = 63 halaman lulus (200, no overflow, 0 console error, label/alt/
      heading/manifest/theme-color, LCP/CLS proxy); perbaiki heading hierarchy & manifest halaman wawasan.
- [ ] Drag-and-drop urutan/visibilitas section bawaan landing (section kustom sudah bisa kelola/urut).
- [ ] Uji isolasi MySQL fisik + provisioning async queue worker produksi untuk produk vertikal.
- [ ] Lighthouse penuh/audit aksesibilitas mendalam (axe manual) + Core Web Vitals lapangan.
- [ ] Uji live Tripay sandbox/production + SMTP live + backup-restore drill MySQL.
- [ ] Pentest/load test, CSP strict berbasis nonce, verifikasi migrasi MySQL fresh + rollback.

## 2026-12-19 - API Vertikal, Governansi Aset CMS, Revisi Artikel, Redirect & Security Headers (v2.45.0)

- [x] **API operasional 4 produk vertikal** `/api/v1/vertical/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}/...`:
      token tenant + `X-Tenant-Slug` + `EnsureCoreTenant`, cek entitlement + `ProductTenant`, switch DB
      terisolasi, endpoint master/order/transisi/pembayaran/kitchen/work order/laundry/pickup/obat/batch/
      resep/validasi farmasis/dispensing FEFO/expiring; test `VerticalApiTest` (3 test / 134 assertion).
- [x] **Custom CSS/scripts governance + permission terpisah** `cms.assets`: sanitasi CSS/JS, toggle render
      JS, reset menghapus aset, role `webmaster`; administrator tanpa `cms.assets` ditolak 403; test
      `LandingAssetsGovernanceTest` (2 test).
- [x] **Security headers** global (nosniff, SAMEORIGIN, strict-origin-when-cross-origin, Permissions-Policy,
      COOP) untuk web/admin/API.
- [x] **Revisi artikel CMS** (`saas_cms_post_revisions`): snapshot create/update/restore + sanitasi +
      riwayat utuh + hapus cascade; UI CMS; test `CmsPostRevisionTest` (2 test).
- [x] **Redirect manager** (`saas_redirects`): CRUD 301/302/307/308, validasi path sistem/target, query
      string dipertahankan, hit counter, middleware global, UI CMS; test `CmsRedirectManagerTest` (2 test).
- [ ] **UI operasional 4 produk vertikal** (layar floor/KDS/order RestO, work order Bengkel, tahap Laundry,
      resep/FEFO Apotek): API backend sudah ada, tampilan aplikasi khusus belum dibangun.
- [ ] **Form builder landing/kontak** (field kustom dinamis) dan drag-and-drop section bawaan.
- [ ] Uji isolasi MySQL nyata + provisioning async queue worker produksi untuk produk vertikal.
- [ ] Lighthouse/Core Web Vitals + audit aksesibilitas otomatis (axe/kontras/touch target).
- [ ] Uji live Tripay sandbox/production + SMTP live + backup-restore drill MySQL.
- [ ] Pentest/load test, CSP strict berbasis nonce, verifikasi migrasi MySQL fresh + rollback.

## 2026-12-19 - Layanan Domain Backend 4 Produk Vertikal (v2.44.0)

- [x] **RestoService / BengkelService / LaundryService / ApotekService** di `packages/pos-core/src/Vertical`:
      order + kitchen ticket, work order + estimasi + histori, order laundry + tahap + pickup, batch/FEFO +
      resep + guard farmasis + dispensing rollback + expiry alert; seluruhnya PDO transaksional.
- [x] Test `VerticalDomainRuntimeTest` (4 test / 88 assertions) menjalankan keempat service di atas database
      Product Tenant terisolasi hasil migrasi nyata (`ProductTenantProvisioner`).
- [ ] **HTTP/API + UI operasional 4 produk vertikal**: service domain siap, tetapi route/controller dan
      tampilan aplikasi (floor/KDS/order, work order, tahap laundry, resep/FEFO) belum dibangun di host.
- [ ] Uji isolasi MySQL nyata + provisioning async queue worker produksi untuk produk vertikal.
- [ ] Custom CSS/scripts governance + permission terpisah, redirect manager, form builder.
- [ ] Drag-and-drop visual builder untuk section bawaan (section kustom sudah bebas tambah/duplikat/urut).
- [ ] Lighthouse/Core Web Vitals + audit aksesibilitas otomatis (axe/kontras/touch target).
- [ ] Uji live Tripay sandbox/production + SMTP live + backup-restore drill MySQL.
- [ ] Pentest/load test, CSP/security header produksi, verifikasi migrasi MySQL fresh + rollback.

## 2026-12-19 - Custom Section Blocks Builder Landing (v2.43.0)

- [x] **Editor section kustom landing**: `/saas/cms/landing` dapat tambah/duplikat/naik-turun/hapus blok
      section bebas (judul, HTML tersanitasi, gaya `light/tint/dark`, align kiri/tengah, aktif/nonaktif),
      disimpan ke setting `landing_custom_sections` lewat `POST /saas/cms/landing/sections`; audit
      `cms.landing_sections_updated`; reset landing menghapus section kustom.
- [x] **Render section kustom di 3 template** (`mockup`, `minimal`, `bold`) sebelum CTA akhir; HTML
      tersanitasi (script/onclick/javascript URL dibuang); test `LandingCustomSectionsTest` (2 test).
- [ ] **Backend HTTP/API + UI operasional 4 produk vertikal** (RestO: floor/KDS/order; Bengkel: work order;
      Laundry: tahap proses; Apotek: resep/FEFO) - skema DB + provisioning sudah siap, endpoint/app belum.
- [ ] Uji isolasi MySQL nyata + provisioning async queue worker produksi untuk produk vertikal.
- [ ] Custom CSS/scripts governance + permission terpisah, redirect manager, form builder.
- [ ] Drag-and-drop visual builder untuk section bawaan (section kustom sudah bebas tambah/duplikat/urut).
- [ ] Lighthouse/Core Web Vitals + audit aksesibilitas otomatis (axe/kontras/touch target).
- [ ] Uji live Tripay sandbox/production + SMTP live + backup-restore drill MySQL.
- [ ] Pentest/load test, CSP/security header produksi, verifikasi migrasi MySQL fresh + rollback.

## 2026-12-19 - Provisioning Produk Vertikal + ProductSubscription dari /daftar (v2.42.0)

- [x] **Migrasi domain 4 produk vertikal**: `database/product-migrations/pos-resto`, `pos-bengkel`,
      `pos-laundry`, `pos-apotek`; `config('saas.product_adapters')` default path + `domain_tables`.
      Test `VerticalProductProvisioningTest` memverifikasi semua tabel domain ada.
- [x] **Registrasi `/daftar` end-to-end**: `ProductSubscription` trial (plan & siklus billing dari form),
      entitlement aktif, `ProductTenant` DB terisolasi + health check + bootstrap owner/PUSAT,
      audit `tenant.product_provisioned`; kegagalan adapter dicatat `tenant.product_provisioning_failed`
      tanpa membatalkan registrasi (dapat di-retry dari `/saas/product-tenants`).
- [ ] **Backend HTTP/API + UI vertikal** (RestO: floor/KDS/order; Bengkel: work order; Laundry: tahap
      proses; Apotek: resep/FEFO) — skema DB siap, tetapi endpoint/app runtime belum dibangun.
- [ ] Uji isolasi MySQL nyata + provisioning async queue worker produksi untuk produk vertikal.

## 2026-12-19 - Analitik UTM, Lead Attribution & White-Label Landing Runtime (v2.41.0)

- [x] **Analitik landing + UTM/conversion tracking**: `saas_landing_events` (`page_view`, `lead_submit`),
      kolom atribusi di `saas_leads` (`utm_*`, `referrer`, `landing_page`, `visitor_id`), cookie visitor
      anonim `saas_vid`, script localStorage + hidden input otomatis di form kontak/newsletter (template
      `mockup`, `minimal`, `bold`), honeypot tidak tercatat.
- [x] **Admin analitik landing**: `/saas/cms/landing/analytics` (page view, unique visitor, lead, konversi,
      top sources/campaign/pages/referrers, lead per sumber, lead terbaru + atribusi); export CSV leads
      memuat kolom UTM/referrer/visitor; tabel leads CMS menampilkan UTM.
- [x] **White-label/domain kustom pada landing publik**: custom domain reseller terverifikasi
      (`white_label_enabled`) dan tenant branding terverifikasi menimpa brand runtime (nama, tagline, logo,
      favicon, warna, theme-color, support email) di landing semua template, `/wawasan`, dan manifest PWA
      (`white_label_source`); domain belum terverifikasi/domain pusat tetap brand SAAS CORE.
- [x] **Gate lisensi route publik**: route landing/CMS publik + `/manifest.webmanifest` dikecualikan dari
      `RequirePair` agar domain kustom white-label tetap melayani halaman publik.
- [x] Test `LandingAnalyticsWhiteLabelTest` (3 test): event/atribusi lead/newsletter/honeypot, admin
      analitik + RBAC, export CSV, brand custom domain reseller/tenant + manifest, domain belum verifikasi.
- [x] Browser QA Playwright: UTM localStorage + hidden input + submit kontak/newsletter + lead DB
      teratribusi + mobile 390 tanpa overflow + 0 console error.

- [ ] Visual section builder lanjutan (blok section tersimpan dengan tambah/hapus/duplikat/reorder bebas);
      saat ini urutan section mengikuti template, seluruh teks & data sudah CMS-driven.
- [ ] Custom CSS/scripts governance + permission terpisah.

## 2026-12-19 — Landing SAAS CORE sesuai mockup + tracking tindak lanjut (v2.38.0)

- [x] Landing publik disesuaikan dengan mockup: header nav + dropdown + search, hero headline dua baris
      (navy/biru), checklist 6 poin, CTA "Mulai Uji Coba Gratis 14 Hari" + "Lihat Demo", komposisi
      laptop dashboard + phone POS + tulisan "Grow Your Business With SAAS CORE".
- [x] Section "6 Aplikasi Bisnis dalam Satu Ekosistem" (5 produk tenant dari registry + Aplikasi Lainnya).
- [x] Kartu Arsitektur SaaS Modern (diagram isolasi 6 node + database) dan kartu Fitur Unggulan
      8 fitur + ilustrasi pertumbuhan + link "Jelajahi Semua Fitur".
- [x] Trust strip (industri, teaser Paket Berlangganan Fleksibel, testimoni CMS / komitmen keamanan),
      pricing 4 paket + comparison + add-on, CTA, footer navy + newsletter + tombol chat mengambang.
- [x] Newsletter footer berfungsi: `POST /newsletter` → `SaasLead` source `website-newsletter`
      (throttle 5/menit, tanpa duplikat email, validasi email).
- [x] Browser QA lokal (Playwright headless): 1536×1024 dan 390×844 — HTTP 200, tanpa overflow
      horizontal, tanpa console error; screenshot di `%TEMP%/opencode/landing-*.png`.
- [x] **Landing page masuk CMS penuh**: menu `Landing Page Builder` di `/saas/cms/landing` — semua teks
      hero, checklist, produk, arsitektur, fitur, trust strip, pricing, plan level, add-on, artikel,
      testimonial, FAQ, kontak, CTA, footer, newsletter dapat diubah dari CMS; `POST /saas/cms/landing`,
      reset default via `POST /saas/cms/landing/reset` (audit `cms.landing_updated` / `cms.landing_reset`).
- [x] **Pilihan template landing**: `mockup` (default, sesuai mockup SAAS CORE), `minimal` (Minimal Clean),
      `bold` (Bold Enterprise) — dipilih dari CMS, dirender lewat view berbeda + atribut `data-template`.
- [x] **Payment gateway tidak hardcode (v2.39.1)**: admin `/saas/payment-gateways` mengelola gateway
      (kode, driver dari `config('saas.payment_drivers')`, kredensial terenkripsi, mode, base URL,
      default channel, aktif/default); billing memakai `POST /saas/billing/invoices/{invoice}/pay`
      generik + callback `/api/v1/webhooks/saas/{gateway_code}`; channel default dari DB/request
      (tanpa fallback QRIS hardcode); format POS dari `config('saas.pos_payment_formats')`.
      Test: `TripayBillingTest` (3 test) + `TripayPosTest` (2 test).
- [ ] **Uji live Tripay sandbox/production** dengan kredensial asli + URL callback HTTPS publik +
      rekonsiliasi transaksi nyata (BLOCKED: kredensial belum tersedia di environment).
- [x] **CMS pricing UI lengkap (v2.40.0)**: form edit penuh `product_plans` (harga bulanan/3bln/tahunan,
      outlet tambahan, outlet termasuk, kuota user/device/transaksi/storage/API, trial, grace, urutan,
      deskripsi, fitur, aktif) dan edit penuh add-on (nama, plan, produk, feature, limit, harga
      bulanan/3bln/tahunan, deskripsi, aktif); landing publik langsung memakai perubahan; test `PricingAdminUiTest`.
- [x] **Responsive lanjutan (v2.40.0)**: Playwright tablet 768×1024, tablet landscape 1024×768, mobile
      landscape 844×390 untuk template `mockup`/`minimal`/`bold` — HTTP 200, tanpa overflow horizontal,
      0 console error; screenshot `responsive-*`. Audit touch target/kontras otomatis tetap di bawah.
- [x] **PWA landing publik (v2.40.0)**: manifest dinamis `/manifest.webmanifest` mengikuti branding CMS
      (site_name, meta description, ikon `/pwa/*`, shortcuts), link manifest/apple-touch-icon/theme-color
      di semua template, registrasi `/sw.js`, `CACHE_NAME=pos-retail-v8` + precache manifest baru;
      test `PwaAndSitemapTest`. Lighthouse PWA audit tetap TODO.
- [x] **Sitemap (v2.40.0)**: `/sitemap-static.xml` memuat `/produk`, `/harga`, `/bandingkan-paket`,
      `/fitur`, `/solusi`, `/tentang`, `/kontak`, `/wawasan`; `/sitemap-cms.xml` memuat artikel SaaS CMS
      published (`/wawasan/{slug}`) dan bukan draft; test `PwaAndSitemapTest`.

## MASTER EXECUTION — progres (2026-12-06, v2.22.3)

- [x] Fase 1 Identitas pusat: `global_users` + `tenant_memberships` +
      `tenant_invitations` + `global_password_resets` (migrasi 000011);
      guard `central` + broker password terpisah; TOTP tanpa dependensi.
- [x] Login satu domain PRG: email+password → `/lanjut` → auto-masuk/picker;
      migrasi-malas akun lama; lockout; suspend; verifikasi email;
      sesi tenant + cookie; otoritas sesi+membership (`EnsureTenantSession`
      + cek suspend).
- [x] Registrasi `/daftar` → identitas + membership owner + verifikasi.
- [x] Undangan anggota (buat/batal/terima) + sinkron direktori.
- [x] Lupa password + reset (broker central); MFA kelola/verifikasi;
      keluar dari semua perangkat; audit auth.
- [x] API login kompatibel: 1 tenant → token; multi → 409 + daftar;
      header asing → 403. Flutter: pemilih toko + header opsional.
- [x] Isolasi file upload per tenant (`TenantFiles::dir('t/{slug}/...')`).
- [x] Kanonis URL: `/register` → `/daftar`; `/platform/*` → `/saas/*`.
- [x] Fase 2: browser QA 9/9 hijau di 3 viewport (desktop/tablet/mobile,
      `tests/Browser/tillora-qa.js` + `qa-{tablet,mobile}.log`); suite penuh
      504/504 hijau v2.24.0 (isolasi sqlite per-proses + audit keamanan + PRD).
- [ ] Fase 2 sisa: audit modul retail menyeluruh per PRD → v2.23.0 tutup
      2 gap (catatan item, foto varian); v2.24.0 tutup 2 lagi (email struk,
      aging hutang). Sisa jujur di `docs/audit/PRD_GAP_ANALYSIS.md`:
      harga/outlet, batch-FEFO, label barcode, segmentasi — butuh
      Flutter/keputusan produk.
- [x] Fase 3: audit keamanan (IDOR diaudit-bersih; secrets MySQL keluar dari
      argv via `MysqlCnf`; upload diperketat: ekstensi-dari-MIME, verifikasi
      base64, deteksi SVG dari konten + prefix tenant). v2.22.3.
- [ ] Fase 4: gateway produksi (butuh kredensial), keystore, uji HP fisik.

## P0 — User & password ga bisa masuk (SELESAI 2026-12-05, v2.19.0–v2.20.0)

Login web kini SATU DOMAIN, cukup email + password (tanpa kode toko,
tanpa subdomain): backend mencari toko via direktori pusat
(`tenant_user_index`, migrasi `000010`, sinkron harian
`saas:collect-usage` + oportunistik saat login), pindai bila basi, lalu
fallback database tunggal. Cookie `tenant_slug` mengingat pilihan toko.
Terbukti live: apex → `/app` + cookie terset.

Akun demo dev (tenant `asap_uji` + `toko_demo`, password `password`):
owner/manager/admin/kasir/gudang `@pos-retail.test`; owner asli
`owner@asap.local` (Rahasia123!) & `owner@tokodemo.test` (reset bila perlu);
superadmin `/saas/masuk`: `superadmin@pos-retail.test` / `password`.

Rincian perbaikan sebelumnya:

Gejala awal: login kasir (Flutter) ke tenant gagal.

Penyebab yang teridentifikasi (SEBAGIAN DIPERBAIKI 2026-12-05):
1. **Password owner tenant acak & tidak diketahui** — ✅ diperbaiki:
   `saas:reset-tenant-owner-password {tenant} [--password=]` (+ tes).
   Terbukti: reset → `POST /api/v1/login` + header `X-Tenant-Slug`
   → 200 + token (asap_uji, diuji live via `artisan serve`).
2. **Subdomain tenant tidak resolve di dev** — Windows tanpa wildcard.
   → Solusi dev: tambah baris per tenant di `hosts` ATAU pakai URL kustom
   + header `X-Tenant-Slug` (backend + Flutter sudah dukung).
3. **Skema Flutter hardcoded https** — ✅ diperbaiki: field "URL kustom
   (opsional)" di layar Pilih Toko (mendukung
   `http://10.0.2.2:8000/api/v1` untuk emulator). Login di HP fisik tetap
   butuh domain publik + TLS yang valid.
4. **Brand-check selalu gagal** — ✅ diperbaiki: `/api/v1/brand` kini
   mengirim `data.name` (alias), Flutter fallback ke `business_name`.
   Terbukti live: `GET /api/v1/brand` → `data.name` terisi.

Verifikasi login (acuan):
```bash
php artisan saas:reset-tenant-owner-password asap_uji --password=Rahasia123!
php artisan serve --host=127.0.0.1 --port=8765
curl -X POST http://127.0.0.1:8765/api/v1/login -H "X-Tenant-Slug: asap_uji" \
  -H "Content-Type: application/json" \
  -d '{"email":"owner@asap.local","password":"Rahasia123!"}'
# → 200 + token
```

## P1 — Fungsional

- [ ] Flutter: layar khusus untuk code kuota (`TRANSACTION_LIMIT_REACHED` /
      `STORAGE_LIMIT_REACHED`) — saat ini hanya pesan generik.
- [x] Panel plan: form tambah + ubah bisa edit batas transaksi/storage (v2.22.1).
- [ ] Uji HP fisik (lihat `docs/PHYSICAL_TEST_CHECKLIST.md` di repo Flutter).
- [ ] Keystore rilis Android untuk `com.saaposretail.saapos`.

## P2 — Operasional produksi

- [ ] Isi `SAAS_WEBHOOK_SECRET` + `MIDTRANS_SERVER_KEY` (auto-billing).
- [ ] Wildcard DNS `*.domain.id` + TLS; worker + scheduler prod.
- [ ] Procedure `saas_procedures.sql` per server MySQL baru.

## REPOSITORY CORRECTION — POS RETAIL

Koreksi referensi repository POS Retail (2026-12-18):
- [x] Tetapkan **POS Retail** di Product Registry menggunakan repository utama
      `https://github.com/linducip2208/posretail` (slug `pos-retail`, kode `POSRETAIL`).
      Jangan menetapkan SAARetail sebagai POS Retail utama.
- [x] Simpan **SAARetail** (`https://github.com/linducip2208/saaretail`) sebagai
      produk/repository terkait (`is_related_repository=true`,
      `related_to_product_id=pos-retail`, `relation_type=saas_evolution_candidate`,
      `is_tenant_product=false`) sampai keputusan final dibuat.
- [x] Audit perbandingan POS Retail vs SAARetail berbasis bukti (clone/inspeksi read-only):
      lihat `docs/REPOSITORY_CORRECTION_POS_RETAIL_AUDIT.md`.
- [ ] Keputusan final hubungan SAARetail ↔ POS Retail (evolusi SaaS POS Retail / fork /
      dipisah) — menunggu keputusan pemilik produk. Jangan gabung/hapus/ganti sebelum itu.
- [ ] Implementasi kontrak integrasi API Core v1 SAAS CORE di repository `posretail`
      (setelah keputusan arsitektur).
- [ ] Audit runtime/test suite & browser QA di repository `posretail` dan companion Flutter
      (`posretailflutter`).
- [ ] Evaluasi pemisahan repository SAAS CORE dari SAARetail bila diputuskan.
- [ ] Pastikan tidak ada duplikasi source code jangka panjang antara POS Retail dan
      SAARetail (saat ini 1.066 file identik dari 1.189 file bersama).

## MULTI-PRODUCT PLATFORM — ROADMAP IDE PENGEMBANGAN (v2.30.0+)

Status v2.30.0 yang sudah selesai (lihat `docs/SAAS_CORE/EXECUTION_LEDGER.md`):
- [x] Product Tenant (Company + Product = database terisolasi, provisioning async,
      adapter produk gagal aman, UI admin/workspace, API Core, test).
- [x] Event bus lintas produk (inbox idempoten, outbox webhook company HMAC, retry,
      dead-letter, replay, audit) + endpoint `POST /api/core/v1/events`.
- [x] Consolidated financial reporting + Report Center (18 laporan platform + 10 laporan
      company; HTML/PDF/XLSX/CSV/print; multi-currency, completeness, reconciliation).
- [x] Payment provider adapter (generic HMAC + Midtrans, currency/replay protection).
- [x] Company API keys (hash SHA-256) + company webhooks (secret terenkripsi, filter event).
- [x] Dokumentasi `EXECUTION_LEDGER.md`, `TEST_EVIDENCE.md`, `PRODUCT_TENANT_ARCHITECTURE.md`,
      `EVENT_BUS.md`, `FINANCIAL_REPORTING.md`, `PAYMENT_ADAPTERS.md`; full suite
      **566 passed / 0 failed / 2882 assertions**.

### A. Blueprint & kesiapan 5 produk POS (kontrak platform + domain workflow)

- [x] Product Domain Blueprint central untuk 5 produk: entitas inti, workflow, area
      akuntansi, event contract, dan fitur wajib per produk (platform_score 100/100).
- [x] POS Retail: preserve retail inventory, purchasing, sales, returns, stock management,
      outlets, financial reports (blueprint + kontrak; verifikasi aplikasi di repo posretail).
- [x] POS RestO: preserve restaurant workflows, tables, orders, kitchen workflow, menus,
      recipes, purchasing, sales, restaurant accounting (blueprint + kontrak).
- [x] POS Bengkel: preserve customer vehicles, service orders, mechanics, spare parts,
      work orders, invoices, workshop accounting (blueprint + kontrak).
- [x] POS Laundry: preserve laundry orders, weighing, services, processing stages, pickup,
      delivery, laundry accounting (blueprint + kontrak).
- [x] POS Apotek: preserve medicines, batches, FEFO, expiration, prescriptions, purchasing,
      dispensing, stock, pharmacy accounting (blueprint + kontrak).
- [x] Domain-specific event contracts + mapping ke consolidated financial reports
      (resto/workshop/laundry/pharmacy).
- [x] UI Admin Product Blueprint + API Core blueprint + tampilan workspace company;
      readiness evidence-based (tanpa skor palsu).
- [ ] Integrasi nyata repo POS RestO/Bengkel/Laundry/Apotek: mount migration bundle repo
      masing-masing lalu provisioning end-to-end (BLOCKED sampai bundle tersedia).
- [ ] Verifikasi implementasi fitur aplikasi (implementation_score) dengan bukti test repo
      aplikasi masing-masing — belum ada bukti di host ini, tetap 0/100 jujur.

### B. CMS besar (central platform)

- [x] Kategori artikel, posts/blog (draft/published/scheduled, featured, tags, SEO, views),
      halaman dengan template/cover, banner, FAQ, testimonial, menu builder, media library,
      pengaturan CMS.
- [x] Public API CMS: posts (filter kategori/tag/search + pagination), detail post
      (increment views), kategori, FAQ, testimonial, menu, sitemap; sanitasi HTML/XSS.
- [x] Lead pipeline lengkap: status, catatan, assignment, export CSV (formula injection
      dilindungi), audit log.
- [x] UI admin CMS terpadu + RBAC `cms.manage` + test CRUD/visibilitas/isolasi.

### C. White-label besar

- [x] Profil white-label reseller lengkap: brand name/tagline/description, logo/favicon,
      login background, warna/tema (primary/secondary/accent/sidebar/font), email sender +
      footer, invoice prefix, dukungan kontak, hide platform branding.
- [x] Profil white-label per company (tenant branding) dengan override reseller + fallback
      default; UI workspace company.
- [x] Custom domain (reseller & company): token verifikasi, endpoint `.well-known`,
      verifikasi DNS TXT (resolver injectable), status verified, resolusi branding publik
      by domain.
- [x] Terapkan branding ke invoice PDF, report PDF, dan email notifikasi; API publik
      branding by code/domain. (Catatan: halaman login publik runtime masih TD-21.)
- [x] Test white-label: CRUD, verifikasi domain (fake resolver), fallback/override,
      cross-company 404, RBAC, branding di PDF/email, tidak ada secret bocor.

### D. Hardening & rilis lanjutan

- [ ] Browser QA 3 viewport untuk halaman baru (Product Tenant, Report Center, Product
      Blueprint, CMS, White-Label).
- [ ] Export async dataset besar, rotasi secret per-produk event, adapter provider payment
      tambahan, sandbox live, restore MySQL produksi, load test.
- [ ] Terapkan branding white-label ke halaman login publik & CSS runtime aplikasi (TD-21).

## MASTER EXECUTION PROMPT — SAAS CORE ECOSYSTEM (v2.32.0)

Prompt induk lengkap dirangkum di `docs/SAAS_CORE/MASTER_EXECUTION_PROMPT.md`; scoring 30 fitur
di `docs/SAAS_CORE/FEATURE_COMPLETION_MATRIX.md`. Status eksekusi continuous:

### Selesai (bukti test 581 passed / 3394 assertions)

- [x] Isolasi foto & data produk per Company + Product Tenant: folder `pt/{productTenantSlug}/`
      untuk produk non-legacy, `t/{companySlug}/` untuk company/legacy POS Retail; guard path
      `Product`/`ProductVariant`, `image_url` menolak path asing, `deleteOwned` hanya file
      sendiri, command `saas:products:isolate-media --tenant=`.
- [x] Company profile lengkap (legal_name, tax_id, business_type, kontak, alamat
      provinsi/kota/kecamatan/kodepos/timezone, billing) di admin & workspace + audit.
- [x] Branch/outlet location fields + form tambah cabang + API Core `/branches`.
- [x] Scope outlet laporan company di backend (kasir hanya outlet assigned; outlet lain 403
      untuk HTML/CSV/XLSX/PDF/print); 6 laporan tambahan (`purchase_summary`, `cash_flow`,
      `tax_summary`, `payment_report`, `reconciliation`, `branch_performance`); meta laporan
      company legal/address/tax/timezone/generated_by/outlet_scope.
- [x] API Core lanjutan: `/subscription`, `/branches`, `/users`, `/financial/summary`,
      `/reports/metadata`, `/integration/context` via `X-Api-Key` (hash SHA-256, revoked,
      tenant mismatch, `last_used_at`).
- [x] Product Registry extensible: 6 aplikasi rencana (`goerp`, `multivendor`, `topup`,
      `hospital`, `message`, `jodohku`) draft/not_integrated, tidak bisa diaktifkan tanpa
      implementasi (13 produk total, 5 tenant product tersedia).
- [x] Standar & dokumen wajib: `docs/SAAS_CORE_ISOLATION_STANDARD.md` + alias, `README.md`,
      `SYSTEM_CONTEXT.md`, `PRODUCT_REGISTRY.md`, `PRODUCT_INTEGRATION_STANDARD.md`,
      `API_CONTRACT.md`, `RBAC_PERMISSION_MATRIX.md`, `SUBSCRIPTION_BILLING.md`,
      `REPORT_PRINT_STANDARD.md`, `WHITE_LABEL_STANDARD.md`, `PERFORMANCE_AUDIT.md`,
      `BACKUP_DISASTER_RECOVERY.md`, `TESTING_STANDARD.md`, `OPERATIONS_GUIDE.md`,
      `MASTER_EXECUTION_PROMPT.md`, 5 dokumen integrasi POS, scoring 30 fitur.

### Selesai v2.33.0 (bukti test 585 passed / 3462 assertions)

- [x] White-label runtime: `BrandService` override chrome UI/login/API brand, halaman
      `/login` memakai logo/nama/warna white-label, `ResolveTenant` resolve custom domain
      tenant terverifikasi ke tenant + DB.
- [x] Location/history: tabel `warehouses` (warehouse/work_area/storage) per outlet + UI
      workspace + API `/warehouses`; snapshot alamat cabang/company pada `orders`,
      `purchase_orders`, dan `subscription_invoices`; perubahan alamat tidak mengubah
      dokumen lama.
- [x] RBAC industri: 11 role tenant (company_admin, finance_manager, branch_manager,
      branch_supervisor, cashier, operational_staff, mechanic, laundry_operator,
      pharmacist, auditor, read_only_user) + permission mapping; auto-seed provisioning,
      command `saas:rbac:seed-industry`, admin `/saas/rbac`, API `/rbac/roles`.
- [x] Test baru: `LocationHistoryAndRbacTest` (3) + white-label runtime method; full suite
      **585 passed / 0 failed / 3462 assertions**.

### Selesai v2.32.0 (bukti test 581 passed / 3394 assertions)

### Belum / BLOCKED (jujur, tidak diklaim 100)

- [ ] Provisioning end-to-end & implementasi aplikasi POS RestO/Bengkel/Laundry/Apotek:
      migration bundle repo eksternal belum di-mount di host; `implementation_score` 0/100.
- [ ] Audit ulang repo `posretail` (rate limit GitHub), verifikasi repo `ciptacms`, akses
      repo private `laundrypro`; jangan klaim integrated tanpa bukti repo.
- [ ] Browser QA visual 3 viewport untuk halaman baru (Product Tenant, Report Center,
      Product Blueprint, CMS, White-Label, RBAC, Warehouse); baru feature test.
- [ ] Performance/load test konkuren, APM, export async dataset besar, MySQL production
      restore, off-site backup, live payment sandbox, Flutter runtime/device test.
- [ ] Role industri lanjutan per produk eksternal (mapping detail mekanik/operator/apoteker
      ke endpoint aplikasi produk masing-masing) menunggu app repo di-mount.

## MASTER CODE — DOCUMENTATION FIRST (v2.34.0)

Prompt "MASTER CODE — SAAS CORE, ARCHITECTURE DOCUMENTATION FIRST" dijalankan dengan urutan
DOCOUMENT → VALIDATE → IMPLEMENT → TEST → AUDIT. Seluruh 36 dokumen arsitektur ada di
`docs/SAAS_CORE/` (daftar & validasi di `ARCHITECTURE_AUDIT.md`).

- [x] 36 dokumen arsitektur berdasarkan audit repo aktual (bukan kerangka kosong).
- [x] Keputusan teknis & ADR-001..ADR-012 ditulis (`TECHNICAL_DECISION_RECORDS.md`).
- [x] Architecture consistency audit (`ARCHITECTURE_AUDIT.md`).
- [x] Implementasi inventory ledger + saldo per cabang/gudang + workflow transfer
      (`stock_balances`, `InventoryService`, `StockTransferService`, API Core `/inventory/*`).
- [ ] Implementasi aplikasi POS eksternal (RestO/Bengkel/Laundry/Apotek): BLOCKED migration
      bundle repo belum di-mount.
- [ ] Integration test end-to-end repo eksternal & audit ulang repo (BLOCKED akses/lingkungan).
- [ ] Browser QA 3 viewport halaman baru, load test/APM, export async, restore MySQL
      produksi/off-site, live payment sandbox, Flutter runtime/device test (BLOCKED lingkungan).

## ADDENDUM — COMPLETE REPORT CENTER (v2.34.0)

Katalog & blueprint lengkap: `docs/SAAS_CORE/COMPLETE_REPORTING_CATALOG_AND_PRINT_BLUEPRINT.md`.

- [x] Dokumentasi katalog laporan lengkap (platform 18, financial 6, company consolidated/
      financial 16, inventory 12, produk POS 30 planned) + aturan print/export/scoring.
- [x] Report Catalog Engine (`report_definitions`, `ReportCatalogService`, API
      `/reports/catalog`, halaman katalog admin & workspace).
- [x] Report Engine (`ReportEngineService`): generate + `report_runs` history/audit,
      filter scope backend, preview, export & format.
- [x] Async export queue (`report_exports`, `ExportReportJob`, progress, private storage,
      expiry 24 jam, authorized download + audit, isolasi tenant).
- [x] Scheduler laporan (`report_schedules`, command `saas:reports:run-scheduled`, audit,
      scope user tersimpan).
- [x] Inventory reports 12 (stock balance/card/movement/transfer/adjustment/opname/low stock/
      valuation/expired/batch/warehouse/branch comparison) dari ledger + rekonsiliasi.
- [x] Inventory ledger engine + warehouse/transfer workflow (`stock_balances`,
      `InventoryService`, `StockTransferService`, API Core `/inventory/*`).
- [x] Tests: `ReportEngineTest` (3 test) + `InventoryArchitectureTest` (2 test) —
      5 passed / 115 assertions; full suite **590 passed / 0 failed / 3589 assertions**.
- [ ] Adapter laporan produk POS eksternal (30 laporan planned) → menunggu migration
      bundle/repo produk di-mount; saat ini status `planned` dan ditolak generate.
- [ ] Bank reconciliation, konversi kurs otomatis, laporan pajak detail, chunk query jutaan
      baris, page number PDF eksplisit, load test export besar (belum).
- [ ] Browser QA visual halaman Report Center baru 3 viewport (belum).

## IDE BESAR - PLAN KE TENANT (v2.35.0: PONDASI SELESAI, LANJUTAN BELUM)

Fokus: plan bukan sekadar angka limit, tetapi **kontrak kapasitas + entitlement + harga
per produk** yang bisa dipilih tenant dan ditegakkan terpusat.

- [ ] **Plan 2 dimensi: kapasitas platform x entitlement produk**. Plan dasar mengatur
      kapasitas (outlet, user, storage, transaksi, API quota); pembelian produk (POS Retail,
      RestO, Bengkel, Laundry, Apotek) menjadi paket terpisah per Product Tenant dengan
      limit/fitur sendiri (`tenant_product_entitlements` + `product_plan_templates`),
      sehingga satu tenant bisa punya plan berbeda per produk.
- [ ] **Hybrid usage-based + add-on metered**. `usage_metrics` menjadi dasar billing
      pemakaian: pack transaksi, storage, API call, outlet/user tambahan; ada soft limit
      (peringatan), grace period, hard limit, overage price, dan spend cap agar tenant
      tidak kaget tagihan.
- [ ] **Add-on marketplace + ekspansi per unit**. Tenant bisa membeli outlet slot, user
      slot, storage pack, transaksi pack, API quota, atau feature flag (advanced report,
      multi-branch consolidation) dengan prorasi otomatis di tengah siklus dan credit note
      saat turun/berhenti.
- [ ] **Lifecycle plan otomatis**. Trial ?+' paid, upgrade instan, dowgrade di akhir periode
      dengan **guard** (cek jumlah outlet/user/produk aktif; blokir atau minta arsipkan dulu),
      scheduled plan change, dunning/grace, price lock/grandfathering, dan audit setiap
      perubahan.
- [ ] **Entitlement-first + impact simulator**. Semua fitur membaca `EntitlementService`
      terpusat (tanpa hardcode di controller/view); sebelum ganti plan tampilkan simulasi
      dampak (limit sekarang vs target, fitur yang hilang, estimasi prorasi/tagihan).
- [ ] **Plan per industri & template produk**. Template paket RestO (kitchen station,
      meja, resep), Bengkel (mekanik, work order), Laundry (stage, pickup-delivery), Apotek
      (batch/FEFO, resep) memakai `feature_key` yang sama dengan blueprint dan event contract;
      status fitur tetap `planned` sampai repo produk di-mount.
- [ ] **Reseller/white-label plan hierarchy**. Reseller punya paket & margin sendiri, bisa
      mengalokasikan kuota pool ke sub-tenant, dan branding/domain ikut paket white-label.
- [ ] **Self-service billing transparan**. Halaman paket tenant: usage bar real-time,
      rekomendasi upgrade, preview invoice + prorasi, kupon, metode bayar, riwayat perubahan
      plan; admin platform punya matriks plan/entitlement/usage per tenant.
- [ ] **Event, guard, dan observability plan**. Event `plan.limit_approached`,
      `plan.limit_reached`, `plan.upgraded/downgraded/cancelled`; alert proaktif ke tenant;
      laporan platform (Plan Adoption, Quota Pressure, MRR/Churn by Plan); API Core
      `GET /plans`, `GET /subscription/usage`, `POST /subscription/change` dengan preview.
- [ ] **Pricing & packaging eksperimen**. Dukungan harga berbeda per segmen/region/kurs,
      trial fleksibel, kupon time-bound, dan alat bantu analisis fitur mana yang mendorong
      upgrade (butuh data usage nyata; belum dikerjakan).

Catatan: pondasi plan per aplikasi+cabang (`product_plans`, `product_subscriptions`,
`product_branch_seats`, `product_invoice_items`, `tenant_usage_records`) sudah
diimplementasikan di v2.35.0; sisa item di atas yang belum dicentang masih TODO.

### Usulan konkret: Plan per Aplikasi + per Cabang (v2.35.0) — STATUS

Prinsip: **1 aplikasi = 1 subscription produk** (harga sendiri, termasuk 1 toko/outlet);
cabang tambahan = branch seat add-on per aplikasi; pemakaian besar = metered usage.

### Status implementasi v2.35.0

Sudah diimplementasikan & diuji: katalog plan per aplikasi (15 plan, 5 aplikasi × 3 paket),
`product_subscriptions` per aplikasi, `product_branch_seats` per cabang + billing outlet
tambahan, `product_invoice_items` (line item + prorasi), `tenant_usage_records` (record &
ringkasan), quote/simulasi harga, subscribe/ganti plan/downgrade guard/cancel, trial sekali
per aplikasi, recurring/grace/expired via `saas:billing-cycle`, entitlement & isolasi branch
seat (`BRANCH_NOT_ENTITLED`), API Core + UI tenant/admin, serta migration MySQL 8.4 live.
Test: `TenantPlanBillingTest` (4 test / 129 assertions); full suite **594 passed / 3718
assertions**. Sisa yang belum: lihat daftar `[ ]` di atas + `MYSQL PRODUCTION READINESS`.

Sudah diimplementasikan di host (v2.35.0): migration central
`2026_12_18_000012_product_plans_and_branch_seats.php` (`product_plans`,
`product_subscriptions`, `product_branch_seats`, `product_invoice_items`,
`tenant_usage_records`), `TenantPlanService`, `EntitlementService` per aplikasi/cabang,
middleware `BRANCH_NOT_ENTITLED`, API Core `/product-plans`, `/subscription/products*`,
halaman `/app/workspace/plans` + `/saas/product-plans`, test `TenantPlanBillingTest` (4 test).

- [x] **Hierarki billing**: `Billing Account (Company)` → `Subscription per Aplikasi
      (product_subscriptions)` → `Branch Seat per aplikasi/outlet` → `User/Device/Usage`;
      satu invoice company berisi line item `product_invoice_items` (app_base, branch_seat,
      proration).
- [x] **Harga per aplikasi berbeda**: `product_plans` per slug produk (5 aplikasi ×
      Starter/Pro/Business = 15 plan default) dengan harga, `included_outlets`, outlet
      tambahan, kuota user/device/transaksi/storage/API, `features`.
- [x] **Aturan hitung cabang & aplikasi**: 1 aplikasi 1 toko = 1 app subscription
      (termasuk outlet pertama); 1 aplikasi 2 toko = app subscription + branch seat
      berbayar; 2 aplikasi di toko yang sama = 2 app subscription. Default outlet tanpa
      pilihan = outlet pertama (tidak otomatis menagihkan outlet lain). Test
      `TenantPlanBillingTest`.
- [x] **Add-on cabang per aplikasi**: `addBranch`/`removeBranch`/`rebalanceSeats` +
      `syncOutletSeats` dari `outlet_products` tenant DB; invoice otomatis untuk outlet
      berbayar (kecuali trial); API Core + halaman workspace.
- [x] **Usage record, quota & estimasi overage**: `tenant_usage_records` +
  `quotaSummary` (transaksi/storage/API, soft limit %, status ok/soft/hard, estimasi
  overage dari `overage_transaction_price`) di API `GET /subscription/products/{product}/
  usage`, `usageSummary`, dan tampilan workspace.
- [ ] **Metered enforcement + prepaid wallet**: hard-block billing/overage otomatis,
  top-up quota QRIS/VA, wallet/saldo & spend cap belum (estimasi overage sudah ada).
- [x] **Lifecycle per aplikasi**: trial sekali per company+aplikasi, upgrade/downgrade
      prorata + invoice/credit note, downgrade guard (plan tanpa izin outlet tambahan
      ditolak bila cabang aktif melebihi jatah), cancel + disable entitlement, recurring
      invoice & grace/expired lewat `saas:billing-cycle`.
- [x] **Scheduled plan change per aplikasi**: `scheduledChange`/`cancelScheduledChange`,
      field `scheduled_plan_id/at` diterapkan otomatis oleh `saas:billing-cycle`
      (`product_scheduled_applied`), API POST/DELETE `/subscription/products/{product}/
      schedule`, form & pembatalan di `/app/workspace/plans`, audit.
- [x] **Entitlement-first + simulasi harga**:
      `EntitlementService` cek company → aplikasi → cabang; quote simulasi harga + prorasi
      tampil di halaman tenant dan API `POST /subscription/products/quote`.
- [x] **Self-service tenant**: `/app/workspace/plans` (katalog per aplikasi, quote,
      subscribe, ganti plan, tambah/lepas cabang, sinkron outlet, cancel) + admin
      `/saas/product-plans`. Matriks langganan per company × aplikasi × cabang di admin
      masih partial (belum halaman khusus).
- [x] **Peringatan produk**: katalog menampilkan 3 paket jelas per aplikasi + outlet
      tambahan; fleksibilitas engine 3 sumbu (aplikasi × cabang × usage) di backend.
- [x] **Laporan & observability plan**: laporan platform `plan_adoption`,
      `plan_quota_pressure`, `mrr_by_plan` (katalog + API + render/export) sudah ada.
- [ ] **Event alert proaktif plan**: `plan.limit_approached`, `plan.limit_reached`,
      `plan.upgraded/downgraded/cancelled` ke notifikasi/webhook tenant + laporan
      Plan Adoption/Quota Pressure/MRR sudah ada laporannya, event alert belum.
- [ ] **Bundle/shared-branch discount, template fitur industri detail** (kitchen station,
      mekanik, dll), reseller plan hierarchy/margin, analitik MRR/churn/plan adoption,
      eksperimen pricing/kurs/pajak — belum dikerjakan.
- [ ] **Level SaaS lanjutan**: SSO penuh, API/webhook/rate limit per plan, customer portal
      pembayaran, marketplace add-on, SLA/monitoring, export/migrasi data, backup/restore
      teruji penuh, rekonsiliasi pembayaran.

## MYSQL PRODUCTION READINESS (2026-12-18)

Status host: MySQL 8.4.9 aktif di 127.0.0.1:3306; koneksi central `saas_central` OK,
koneksi `provisioning` OK, 2 tenant DB MySQL (`toko_demo`, `asap_uji`) OK.

- [x] Terapkan 13 migration central yang sebelumnya **PENDING** via
      `php artisan saas:migrate-central` (2026_12_18_000001..000013) — tabel
      `saas_products`, `product_tenants`, `report_definitions`, `product_plans`,
      `product_subscriptions`, `product_branch_seats`, `product_invoice_items`,
      `tenant_usage_records`, kolom quota/overage sekarang ada di MySQL.
- [x] Terapkan 6 migration tenant baru ke `toko_demo` & `asap_uji` via
      `php artisan saas:tenant-migrate` (pre-backup `.sql.gz.enc` dibuat otomatis);
      tabel `outlet_products`, `warehouses`, `stock_balances`, kolom transfer baru ada.
- [x] **Seed katalog di MySQL central**: 15 `product_plans` (termasuk quota/overage fields) +
      79 `report_definitions` (3 laporan plan baru ikut ter-seed).
- [x] **Backfill registry/entitlement/RBAC untuk tenant lama di MySQL**:
      `db:seed --class=SaasSeeder` → 13 `saas_products`, 12 `saas_roles` (56
      `saas_role_permissions`), feature entitlement; `saas:product-tenants:backfill`
      (diperbaiki ikut `grantDefaultForNewTenant`) → 2 `product_tenants` + 2
      `tenant_product_entitlements` POS Retail enabled; `saas:rbac:seed-industry` → tiap
      tenant DB 16 role (5 dasar + 11 industri) & 238 mapping permission, 6 user per
      tenant (identitas pusat lazy-migrate saat login pertama). Test
      `BackfillProductEntitlementTest`.
- [ ] **Tenant `toko_demo` trial berakhir** (2026-12-18 20:41) → masih `402
      SUBSCRIPTION_INACTIVE` sampai diperpanjang/checkout; `asap_uji` aktif s.d.
      2026-12-19 13:43. Renew atau biarkan terkontrol.
- [ ] **Queue worker + scheduler**: `QUEUE_CONNECTION=database`; `schedule:list` sudah
      memuat 21 jadwal (billing cycle, collect usage, event outbox, backup, monitor, dll),
      tetapi `queue:work`/cron `schedule:run` belum berjalan sebagai service/Supervisor
      di host ini.
- [ ] **Test/CI MySQL**: suite otomatis masih SQLite in-memory; perlu database test khusus
      (mis. `saas_central_test`, bukan `saas_central`) + integration test MySQL untuk
      migration, relasi, unique index, dan query laporan/inventory.
- [ ] **Hardening grant provisioner**: `saas_provisioner` saat ini masih punya
      `GRANT ... ON retail_tenant\_%.* WITH GRANT OPTION`; sesuai standar seharusnya hanya
      `EXECUTE` 3 procedure (`saas_provision_tenant`, `saas_drop_tenant`,
      `saas_rotate_tenant_password`). Perlu `REVOKE` via root.
- [ ] **Procedure charset**: metadata procedure lama tercatat `cp850`; recreate via
      `docs/saas_procedures.sql` (sudah ada) dengan koneksi utf8mb4 sebagai root, lalu
      re-grant EXECUTE ke `saas_provisioner`.
- [ ] **Pisahkan legacy tables dari central**: `saas_central` berisi 185 tabel campuran
      (tabel retail legacy ikut termigrasi di DB central). Bersihkan/arsipkan tabel non-SaaS
      atau dokumentasikan topology single-server dengan benar; backup dulu sebelum cleanup.
- [x] **MySQL 8.4.9 AKTIF** (127.0.0.1:3306; `saas_central` terhubung; provisioning
      connection OK; 2 tenant DB aktif). Blocker restore drill **bukan service MySQL mati**:
      user `saas_provisioner` ditolak `1044 Access denied` saat `CREATE DATABASE` scratch
      karena haknya hanya pola `retail_tenant\_%.*` (bukan global CREATE DATABASE); butuh
      root/scratch DB — lihat detail di bawah.
- [x] **Restore readiness parsial + PITR gap**: backup terenkripsi `.sql.gz.enc` baru
      (`asap_uji`, `toko_demo`) berhasil didekripsi + gunzip + verifikasi 107 tabel
      termasuk `stock_balances`/`warehouses`; `log_bin=ON`. Percobaan membuat DB scratch
      `retail_tenant_restore_drill_*` via koneksi provisioning ditolak MySQL 1044
      (`CREATE DATABASE` butuh root/akses lebih tinggi), jadi restore import nyata tetap
      **BLOCKED** sampai root/scratch DB tersedia; off-site backup, retensi binlog/PITR,
      jadwal backup otomatis, RPO/RTO belum terverifikasi.
- [ ] **Environment produksi**: `MAIL_MAILER=log` (warn), `SAAS_WEBHOOK_SECRET` kosong,
      `MIDTRANS_SERVER_KEY` kosong, `APP_URL`/`SAAS_CENTRAL_DOMAIN` masih `.test`,
      session/cookie secure + TLS/wildcard DNS belum; cache/config/route cache produksi
      belum dioptimalkan.
- [x] **Perbaiki `saas:launch-check` (parsial)**: sekarang mengecek semua tabel baru,
      migration central pending (`database/saas-migrations` vs tabel `migrations`),
      serta koneksi & skema baru tiap tenant DB aktif; masih belum mengecek grant
      procedure, worker queue, atau pending migration tenant per DB.
- [ ] **Tenant `toko_demo` trial berakhir** (2026-12-18 20:41, terdeteksi `saas:health`
      langganan nonaktif) — cek/renew atau biarkan suspended terkontrol; server
      `db-kedua-3307` terdaftar aktif belum diverifikasi reachability-nya.
- [ ] **Performance MySQL**: EXPLAIN/indeks laporan & inventory database besar, slow query
      log, timezone MySQL `Asia/Jakarta`, `max_connections`/`wait_timeout`, monitoring/APM
      dan load test konkuren belum dijalankan.
- [ ] **Production e2e eksternal**: repo aplikasi **sudah ada & dibangun** di lokal
      (`D:\project laravel\posresto` 97 migrasi/118 test, `bengkel` 153 migrasi/117 test,
      `laundrypro` 29 migrasi/27 test, `posapotek` 80 migrasi/40 test, `pos-retail`
      72 migrasi/78 test). Yang belum: mount adapter (`POS_*_MIGRATIONS_PATH` masih null),
      provisioning Product Tenant `pt_*` + entitlement + event/API contract test dari host,
      integrasi laporan (masih planned), dan QA. Bukan karena aplikasi belum dibuat.
- [ ] **POS Retail legacy shared DB**: aplikasi berjalan di host tetapi DB-nya memakai DB
      company (`legacy_shared_company_db=true`); migrasi data/cutover ke DB Product Tenant
      khusus (`pt_posretail_*`) belum dilakukan.

## AUDIT DATABASE LENGKAP 2026-12-19 (setelah MySQL aktif)

- [x] **Central**: 24 migration SaaS diterapkan; `saas_products=13`, `saas_product_versions=13`,
      `product_tenants=2`, `tenant_product_entitlements=2` (pos-retail enabled),
      `product_domain_blueprints=5`, `product_feature_blueprints=154`, `plans=3`,
      `feature_entitlements=24`, `product_plans=15`, `report_definitions=79`,
      `saas_roles=12`, `saas_role_permissions=56`, `global_users=1`, `tenant_memberships=2`,
      `saas_users=1`, `tenant_user_index=12`, `tenant_database_servers=2`,
      `tenant_database_connections=2`, `tenant_domains=2`, `tenant_migration_statuses=156`,
      `saas_audit_logs=34`.
- [x] **Tenant DB (`toko_demo`, `asap_uji`)**: 107 tabel, 78 migration, 6 user, 1 outlet
      (mapping `outlet_products` pos-retail = 1 per tenant sudah di-backfill), 16 role,
      51 permission, 238 mapping `role_permission`, 5 `role_user`.
- [x] **Backfill data dilengkapi**: versi produk (13), blueprint domain/fitur (5/154),
      mapping outlet-produk lama (2).
- [ ] **Data operasional tenant masih 0** (`products`, `orders`, `stock_balances`,
      `stock_movements`, `warehouses`) karena DB tenant masih bersih — isi lewat aplikasi
      atau seeder demo terkontrol (bukan migrasi hilang); warehouse default belum dibuat.
- [ ] **Data opsional/belum ada transaksi**: `subscription_invoices/payments=0`,
      `product_subscriptions/branch_seats/usage_records=0`, `product_licenses/devices=0`,
      `event_inbox/outbox/financial_entries=0`, `company_api_keys/webhooks=0`,
      `report_runs/exports/schedules=0`, `cms_*`/`resellers`/`plan_addons`/`support_*` = 0
      (normal untuk instalasi yang belum dipakai transaksi; siap diisi oleh fitur terkait).
- [x] `saas:launch-check`: fail=0 warn=3 (mail log, webhook secret, Midtrans); `saas:health`:
      kedua tenant DB OK, langganan aktif.

## ADMIN FINALIZATION READINESS — CEK SEMUA DARI PANEL (v2.37.0)

- [x] Halaman admin `/saas/readiness` (permission `monitoring.view`, link sidebar
      "Finalization Readiness", JSON `?format=json`) menampilkan pemeriksaan live:
      konfigurasi/secret, koneksi & migration central, plan, katalog produk/plan/laporan,
      RBAC admin, status semua tenant (langganan + entitlement + DB), provisioning MySQL,
      queue/failed jobs, file backup, storage writable.
- [x] Halaman menampilkan tabel 28 fitur (ID, modul, skor aktual, status, bukti) dan daftar
      10 blocker/TODO utama (B-01..B-10) agar admin bisa mengecek seluruh gap 100/100.
- [x] Test `FinalizationReadinessTest` (2 test): superadmin akses HTML+JSON + data tenant
      nyata; role tanpa `monitoring.view` ditolak 403. Skor tidak diklaim 100 (assert < 100).
- [ ] TODO untuk mencapai 100/100 (dipantau di halaman admin):
      - B-01 restore drill import MySQL nyata + PITR/off-site (butuh root/scratch DB; MySQL
        sudah menyala).
      - B-02 hardening grant `saas_provisioner` + recreate procedure utf8mb4 + cleanup 185
        tabel legacy central (root).
      - B-03 queue worker + cron scheduler aktif sebagai service/Supervisor.
      - B-04 test/CI MySQL terpisah.
      - B-05 payment sandbox Midtrans/webhook + SMTP/domain/TLS produksi.
      - B-06 mount repo+migration bundle 4 POS eksternal + integration test.
      - B-07 browser QA ulang 3 viewport halaman plan/report/CMS/readiness.
      - B-08 load test/APM/pentest/dependency scan eksternal.
      - B-09 Flutter build/runtime/device test.
      - B-10 metered billing/prepaid wallet otomatis, event alert plan, bundle/reseller plan
        hierarchy.
