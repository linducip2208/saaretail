# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan
[Semantic Versioning](https://semver.org/lang/id/).

## [2.62.0] - 2026-12-27

### Revamp Visual: Landing Publik, Login & Token Tema Dashboard

- **Landing publik (template `mockup`, `minimal`, `bold`)**: lapisan CSS revamp di `saas-landing.blade.php` & `saas-landing-alt.blade.php` — font lokal Manrope + Plus Jakarta Sans (`public/app-assets/fonts`), palet editorial forest/teal (menggantikan indigo/blue default), kanvas krem hangat, judul hero lebih tegas (`clamp(40px,4.4vw,64px)`, letter-spacing `-.045em`, `text-wrap: balance`), kartu dengan radius bervariasi + shadow tinted, tombol `transform` hover/active, `:focus-visible` jelas, permukaan kaca/glass dirapikan, CTA & footer deep forest, dukungan `prefers-reduced-motion`, varian `bold`/`minimal` disesuaikan; warna brand kustom tetap menang karena override brand berada setelah lapisan revamp.
- **Halaman login (`auth/login.blade.php`)**: panel hero forest dengan aksen warna brand (`color-mix`), font lokal, form input radius 12 + focus ring, tombol dengan shadow/aktif, latar kanan krem hangat; tombol SSO OIDC tetap tampil.
- **Token tema dashboard `/app` (`public/app-assets/css/app.css`)**: primary forest `#1F6F5C`, aksen gold `#B98A3E`, surface `#FFFDF9`, background `#F6F5F0`, border `#DFE6E1`, heading/body/muted warm-neutral, dark mode disesuaikan, `@font-face` lokal Manrope + Plus Jakarta Sans menggantikan fallback sistem.
- **Stabilitas Web Push**: `WebPushService` + test `WebPushTest` kini mendeteksi `openssl.cnf` (env `OPENSSL_CONF`, `extras/ssl/openssl.cnf` PHP, `/etc/ssl/openssl.cnf`) agar pembuatan kunci VAPID tetap bekerja di lingkungan tanpa config default OpenSSL (mis. Windows/Laragon setelah restart).
- **Verifikasi**: targeted branding/landing/PWA/security 36 test / 414 assertion lulus; full suite **740 test / 7.556 assertion lulus**; `view:cache` OK.
- **Versi**: `VERSION` & `config/saas.php` → 2.62.0.

## [2.61.0] - 2026-12-26

### Verifikasi Bukti Pembayaran Portal & Query Laporan Chunked

- **Verifikasi bukti pembayaran pelanggan (portal → admin/tenant)**: form upload bukti di `/portal/order/{id}` (metode pembayaran, nominal default sisa tagihan, file, catatan) + riwayat bukti dengan status; halaman `/app/payment-proofs` untuk melihat antrean bukti (filter outlet sesuai akses user, permission `view-transaksi`), tombol Verifikasi/Tolak (`edit-transaksi`); verifikasi membuat record `payments` (metode dari bukti/default aktif, referensi `PROOF-{id}`), menghitung ulang `remaining_amount`/`payment_status`/`order_status`, menandai bukti verified + `payment_id`/`verified_at`/`verified_by`/`review_notes`, menolak bukti tidak membuat payment, anti verifikasi ganda; migrasi tenant `payment_proofs` menambah kolom `payment_method_id`, `payment_id`, `verified_at`, `verified_by`, `review_notes`; test `PaymentProofVerificationTest`.
- **Query laporan chunked untuk dataset besar**: `FinancialReportService::consolidated` memproses entri keuangan via `orderBy('id')->lazyById(1000)` dan mengakumulasi grup/metrik on-the-fly (tidak memuat seluruh entri ke memori); laporan `tax_detail` memakai `lazyById(500)`; perilaku konversi kurs, kelengkapan, dan total tetap sama (seluruh test laporan/event lulus).
- **Template fitur industri per paket**: `TenantPlanService::defaultPlans` kini memakai template fitur spesifik produk — RestO (`meja`, `kitchen-display`, `reservasi-meja`, `menu-resep`, `self-order-qr`), Bengkel (`work-order`, `estimasi-approval`, `booking-servis`, `mekanik`, `sparepart`), Laundry (`tahap-proses`, `pickup-delivery`, `tracking-pelanggan`, `timbangan`), Apotek (`batch-fefo`, `resep`, `interaksi-obat`, `recall-batch`, `expiry-alert`), Retail (`kasir`, `inventory-dasar`, `barcode`, `pelanggan`) + fitur tier Pro/Business; method `featureTemplates()`; test `PlanTemplateTest`.
- **SSO OIDC generik**: `OidcService` (authorization code flow, discovery `.well-known/openid-configuration` atau endpoint eksplisit, state+nonce session, penukaran code server-side, userinfo/id_token claims, auto-provision opsional), `OidcAuthController` route `/auth/oidc` + `/auth/oidc/callback`, tombol "Masuk dengan SSO (OIDC)" di halaman login saat aktif, config `saas.oidc` (`SAAS_OIDC_*`), login masuk ke guard `central` dan melanjutkan alur `/lanjut` (MFA/pilih toko/tenant); test `OidcSsoTest` (3 test / 31 assertion).
- **Verifikasi**: full suite **740 test / 7.556 assertion lulus**; `view:cache` OK.
- **Versi**: `VERSION` & `config/saas.php` → 2.61.0.

## [2.60.0] - 2026-12-26

### Tagihan Overage Otomatis, Top-Up Kuota Mandiri & Multi-Provider Kurs

- **Tagihan overage otomatis ke invoice perpanjangan**: `TenantPlanService::overageForInvoice` menghitung overage transaksi bulan berjalan (dibatasi spend cap `max_overage_amount`), `processLifecycle` menambahkan line item `product_invoice_items.item_type=overage` ke invoice recurring aplikasi sehingga total invoice = base + outlet tambahan + overage; tetap idempoten per `period_key`; test `MeteredBillingTest::test_recurring_product_invoice_bills_capped_overage_and_is_idempotent`.
- **Top-up kuota/add-on mandiri tenant**: `TenantPlanService::purchaseAddon` membeli add-on aktif memakai saldo prepaid wallet (saldo dicek sebelum invoice; invoice otomatis lunas lewat auto-pay wallet; add-on langsung aktif dengan masa berlaku sesuai siklus + perpanjangan bila masih aktif; gagal aman bila saldo kurang), route `POST /app/workspace/addons/purchase` (`workspace.addons.purchase`, permission owner/admin) + form di `/app/workspace` bagian Add-on & Pemakaian, audit `tenant.addon_purchased`, line item `addon`; kuota transaksi/API otomatis bertambah lewat `EntitlementService`; test `MeteredBillingTest::test_self_service_addon_topup_purchase_from_wallet_extends_quota`.
- **Provider kurs berlapis >2**: `SAAS_EXCHANGE_RATE_PROVIDERS` (JSON array) menambah provider bernama setelah primary & fallback; `ExchangeRateSyncService` mencoba berurutan sampai berhasil dan melaporkan `provider`, `attempts`, `failed_providers`; test `MultiCurrencyTest::test_exchange_rate_sync_supports_extra_named_providers`.
- **Kuota pool reseller**: migrasi central `resellers.tenant_quota`, field kuota tenant di form admin `/saas/resellers` (kosong = tanpa batas), `ResellerService::canAcceptTenant`/`remainingTenantQuota` mencegah atribusi tenant melebihi kuota tanpa menggagalkan registrasi; tampilan jumlah tenant/kuota; test `InternalGapClosureTest::test_reseller_tenant_quota_pool_blocks_attribution_beyond_quota`.
- **Laporan pajak detail per event**: laporan company `tax_detail` (`Tax Detail (Per Event)`) di Report Center — tanggal, produk, outlet, tipe event, sumber event, nominal pajak terkonversi kurs, currency; kategori financial di katalog; test `EventReportingTest`.
- **Nomor halaman PDF eksplisit**: footer `Halaman {PAGE_NUM} dari {PAGE_COUNT}` pada semua PDF laporan (`reports/pdf`), opsi DomPDF `isPhpEnabled` diaktifkan hanya untuk view laporan tepercaya (pdfResponse & export async); test `EventReportingTest`/`ReportEngineTest`.
- **Verifikasi**: full suite **734 test / 7.463 assertion lulus**; `view:cache` OK.
- **Versi**: `VERSION` & `config/saas.php` → 2.60.0.

## [2.59.0] - 2026-12-26

### CSP Strict Penuh, Web Push VAPID, Event Alert Plan & Sinkronisasi Dokumentasi

- **CSP strict penuh (tanpa `script-src-attr 'unsafe-inline'`)**: seluruh handler inline `onclick/onsubmit/onchange/oninput/onkeydown/onerror` (162 atribut di ~80 view) direfaktor ke delegasi `addEventListener` melalui `public/app-assets/js/safe-ui.js` + partial `partials/safe-ui.blade.php` (`data-confirm`, `data-call`, `data-change-call`, `data-input-call`, `data-action`, `data-autostubmit`/`data-enter-click`, `data-mirror`, `data-uppercase`, `data-fallback-src`, `data-hide-on-error`, `data-error-placeholder`, `data-stop-propagation`); POS (`pos/index.blade.php`, `pos.blade.php`, `pos-printer.js`) memakai event delegation `data-add-product`, `data-cart-*`, `data-held-*`, `data-load-page`, `data-retry-page`; `SecurityHeaders` mengirim `script-src-attr 'none'`; test `SecurityHardeningTest` memverifikasi tidak ada atribut handler inline di halaman publik.
- **Web Push VAPID + service worker**: `WebPushService` (RFC8291 `aes128gcm` + ECDH P-256 + HKDF + VAPID ES256 JWT via OpenSSL, tanpa dependensi eksternal), command `php artisan push:vapid-keys`, config `saas.web_push` (`SAAS_VAPID_PRIVATE_KEY/PUBLIC_KEY/SUBJECT`); `saas_push_tokens` menambah kolom `p256dh`/`auth`; `PushTokenService` menyimpan subscription; `NotificationService` mengirim push ke endpoint Web Push subscription; `public/app-assets/js/vertical-push.js` mendaftarkan service worker + `pushManager.subscribe` dari halaman publik reservasi RestO & booking Bengkel (meta VAPID + tombol Aktifkan Notifikasi); `public/sw.js` v9 menambah listener `push` & `notificationclick`; test `WebPushTest` + `VerticalWorkspaceUiTest`.
- **Event alert plan proaktif**: `PlanAlertService` mengirim notifikasi `plan.limit_approached`, `plan.limit_reached`, `plan.upgraded`, `plan.downgraded`, `plan.cancelled` (channel `in_app` + `email` pemilik/billing tenant, dedupe per tenant/app/metrik/status/periode); hook di `TenantPlanService` (subscribe/change/cancel), `EntitlementService::assertTransactionAllowed`, middleware `EnforceApiQuota`, dan command `saas:collect-usage`; test `PlanAlertTest`.
- **Provider kurs berlapis/fallback**: `ExchangeRateSyncService` mencoba provider utama lalu provider fallback (`SAAS_EXCHANGE_RATE_FALLBACK_URL/KEY/PATH/BASE`), mengembalikan `provider`, `attempts`, `failed_providers`, dan error jelas bila semua gagal; command/UI menampilkan provider yang dipakai; test `MultiCurrencyTest`.
- **Metered spend cap + hard-block**: migrasi central `product_plans.max_overage_amount`, form admin plan menambah harga overage/transaksi, spend cap overage/bulan, soft limit %; `EntitlementService::transactionOverageDecision` mengizinkan overage selama estimasi ≤ spend cap dan hard-block bila terlampaui (atau spend cap kosong); `EntitlementService` memakai kuota plan aplikasi POS Retail sebagai sumber utama dengan fallback plan dasar; `quotaSummary` memuat `spend_cap`, `spend_cap_reached`, `overage_price_per_transaction`; test `MeteredBillingTest`.
- **Sinkronisasi dokumen**: `docs/TODO.md`, `resources/docs/operations/roadmap-todo.md`, `docs/audit/PRD_GAP_ANALYSIS.md`, `docs/SAAS_CORE/FEATURE_COMPLETION_MATRIX.md`, `MASTER_FINALIZATION_100.md`, `PRODUCTION_READINESS.md`, `SAAS_GAP_ANALYSIS.md`, `ROADMAP.md` diberi catatan status terbaru agar tidak menyesatkan.
- **Verifikasi**: full suite **730 test / 7.427 assertion lulus**; `view:cache` OK; `node --check` untuk `safe-ui.js`, `vertical-push.js`, `sw.js`, `pos-printer.js` OK.
- **Versi**: `VERSION` & `config/saas.php` → 2.59.0.

## [2.58.0] - 2026-12-26

### QR Bengkel/Laundry, Push Device Token Pelanggan, Sinkron Kurs API & Laporan Lintas Kurs

- **QR tautan pelanggan Bengkel & Laundry**: halaman cetak QR generik `vertical-public/link-qr`; route `workspace.vertical.bengkel.booking.qr`, `workspace.vertical.bengkel.work-order.qr`, `workspace.vertical.laundry.order.qr` (signed URL booking 30 hari, approval work order 7 hari, tracking laundry 30 hari); workspace Bengkel menampilkan thumbnail + Cetak QR Booking dan tombol QR per work order, workspace Laundry tombol QR per order; test `VerticalWorkspaceUiTest::test_bengkel_and_laundry_public_links_have_qr_pages`.
- **Push device token per pelanggan**: migrasi central `saas_push_tokens` (tenant, product_slug, contact email/phone, token, platform, active, last_used_at), model `SaasPushToken`, service `PushTokenService` (register/tokensFor/deactivate); endpoint signed URL `POST /push-token/{productTenant}` (`vertical.public.push-token`) untuk registrasi token pelanggan tanpa login; `VerticalCustomerNotifier` membawa `device_tokens` milik pelanggan ke payload push dan otomatis mengaktifkan channel push bila token tersedia; `NotificationService` mengirim `device_tokens` ke endpoint push; test isolasi token per pelanggan di `VerticalWorkspaceUiTest`.
- **Sinkronisasi kurs dari API eksternal**: `ExchangeRateSyncService` membaca API JSON yang dikonfigurasi (`SAAS_EXCHANGE_RATE_URL`, `SAAS_EXCHANGE_RATE_KEY`, `SAAS_EXCHANGE_RATE_KEY_PARAM`, `SAAS_EXCHANGE_RATE_PATH`, `SAAS_EXCHANGE_RATE_BASE`) dan menyimpan kurs relatif IDR (mendukung basis USD/IDR, upsert per tanggal); command `finance:sync-rates`, tombol **Sinkron kurs API** di `/app/exchange-rates` (`POST /app/exchange-rates/sync`, permission `create-finance`), jadwal harian opsional (aktif hanya bila URL diisi); test `MultiCurrencyTest`.
- **Laporan konsolidasi lintas kurs**: `FinancialReportService::consolidated` mengonversi entri mata uang lain ke mata uang laporan memakai kurs historis (`effective_date <= tanggal transaksi`), mencatat `converted_currencies` + `fx_rates` di meta, dan tetap mengecualikan mata uang tanpa kurs ke `excluded_currencies` (perilaku lama dipertahankan); test `EventReportingTest::test_consolidated_report_converts_foreign_currency_when_rate_available`.
- **Versi**: `VERSION` & `config/saas.php` → 2.58.0.

## [2.57.0] - 2026-12-26

### QR Lokal, Notifikasi Email/Push Pelanggan Vertikal, CSP Nonce & Multi-Currency

- **QR code lokal (tanpa layanan eksternal)**: `QrCodeService` memakai `chillerlan/php-qrcode` 5.0; halaman workspace RestO menampilkan thumbnail QR per meja, halaman cetak `/app/workspace/vertical/pos-resto/tables/{table}/qr` berisi QR SVG + URL pemesanan bertanda tangan, tautan Cetak QR/Link Pesan di panel meja; test `VerticalPublicLinksTest`.
- **Notifikasi pelanggan vertikal via email + push**: `VerticalCustomerNotifier::notify` menerima email opsional, mengirim channel `email` (white-label footer) dan `push` bila `saas.push_endpoint` dikonfigurasi; reservasi RestO, booking/konfirmasi/batal/konversi Bengkel, perubahan status work order, order & transisi status Laundry menyimpan dan memakai email pelanggan; migrasi `reservations.email` + `service_bookings.email`; form publik reservasi & booking menambah field email, form order laundry menambah email pelanggan; workspace menampilkan email reservasi. Test `VerticalWorkspaceUiTest` (`test_vertical_customer_notifications_email_and_push_outbox`).
- **CSP berbasis nonce**: `SecurityHeaders` membuat nonce per-request dan mengirim header `Content-Security-Policy` untuk respons HTML (`default-src 'self'`, `script-src/-elem 'self' 'nonce-...'`, `object-src 'none'`, `frame-ancestors 'self'`, `base-uri 'self'`, `form-action 'self' https:`, `style-src 'self' 'unsafe-inline'`, gambar/koneksi/font https); seluruh 101 tag `<script>` di 79 view Blade memakai `nonce="{{ csp_nonce() }}"`; helper `csp_nonce()`; test `SecurityHardeningTest::test_html_responses_send_nonce_based_content_security_policy`. Catatan: handler atribut (`onclick`/`onsubmit`) masih diizinkan lewat `script-src-attr 'unsafe-inline'` sebagai fase transisi.
- **Multi-currency POS**: `CurrencyService` (kurs terbaru `effective_date <= tanggal`, konversi lintas mata uang, daftar mata uang); `CheckoutService` menerima `currency` (default IDR), mengambil kurs server-side dari `exchange_rates` (menolak mata uang tanpa kurs), menyimpan `orders.currency` + `orders.exchange_rate`, mengonversi pembayaran ke rupiah untuk tabel `payments`; `/pos/checkout` memvalidasi `currency`, mengembalikan `currency`, `exchange_rate`, `paid_base`, `change` (mata uang tender), `change_base`; halaman POS menambah pilihan Mata Uang di modal bayar (prefill & kembalian terkonversi); struk menampilkan kurs & nominal dibayar mata uang asing; split bill mewarisi kurs induk. Test `MultiCurrencyTest` (2 test / 33 assertion).
- **Verifikasi**: targeted `CheckoutService`, `MultiCurrency`, `ProductOutletPrice`, `SecurityHardening`, `VerticalPublicLinks`, `VerticalWorkspaceUi` = 27 test / 498 assertion lulus; `view:cache` OK.
- **Versi**: `VERSION` & `config/saas.php` → 2.57.0.

## [2.56.0] - 2026-12-26

### Harga Produk per Outlet (Price Override)

- **Migrasi tenant** `2026_12_26_000001_create_product_outlet_prices_table.php`: tabel `product_outlet_prices` (`product_id`, `outlet_id`, `selling_price`, `member_price`, `wholesale_price`, unique product+outlet).
- **Model & resolver**: `ProductOutletPrice` + `ProductPriceResolver` (`sellingPrice`, `memberPrice`, `wholesalePrice`, `override`) dengan urutan prioritas override outlet → harga varian → harga produk dasar.
- **Checkout server-side** (`CheckoutService`): harga jual memakai resolver per outlet (tetap anti price-tampering; harga klien diabaikan).
- **POS API**: `/api/pos/products?outlet_id=` dan `/api/pos/barcode/{barcode}?outlet_id=` menampilkan harga sesuai override outlet (fallback outlet pertama yang dapat diakses user).
- **UI `/app/product-pricing`**: kartu **Harga per Outlet (Override)** — form pilih produk + outlet + harga jual/member/grosir, tabel daftar override (ter-scope outlet yang dapat diakses user), hapus override. Route `tillora.outlet-price.store` / `tillora.outlet-price.destroy`, permission `edit-inventori` + `authorizeOutlet` (anti tulis lintas outlet).
- **Test**: `ProductOutletPriceTest` (CRUD UI, checkout outlet A pakai override 18.000, outlet B tetap 15.000, API POS menampilkan harga per outlet, upsert & hapus) + regresi checkout/POS/Tillora **35 test / 154 assertion lulus**.
- **Versi**: `VERSION` & `config/saas.php` → 2.56.0.

## [2.55.0] - 2026-12-26

### Reservasi Meja RestO Online & Reseller Multi-Tier + Auto Payout

- **Reservasi Meja RestO Online** (memakai tabel `reservations` yang sudah ada di Product Tenant RestO):
  - `RestoService::createReservation` (validasi meja aktif, kapasitas tamu, bentrok jadwal ±2 jam, set meja `reserved`) dan `updateReservationStatus` (`booked → seated → cancelled/no_show`, meja otomatis `occupied`/`available`).
  - Halaman publik bertanda tangan **`/reservasi/{productTenant}`**: form nama, WA, jumlah tamu, pilih meja, tanggal & jam, catatan; notifikasi WhatsApp konfirmasi reservasi via `VerticalCustomerNotifier`.
  - Panel RestO: tombol **Link Reservasi Online**, tabel reservasi + aksi ubah status (seated/cancelled/no_show). Test `VerticalWorkspaceUiTest` (conflict ±2 jam & kapasitas ditolak, meja reserved→occupied→available, notifikasi tercatat).
- **Reseller Multi-Tier + Payout Otomatis**:
  - Migrasi central `2026_12_25_000003_add_multi_tier_to_resellers.php`: kolom `parent_reseller_id`, `parent_commission_percent`; relasi `parent()`/`children()` di model `Reseller`.
  - `ResellerService::commissionForInvoice` membuat komisi reseller utama **dan** komisi overriding untuk parent aktif (persentase terpisah, idempoten per invoice+reseller); `ResellerController` validasi parent + cegah siklus/self-parent; form create/update reseller menambah pilihan parent & komisi parent.
  - **Auto payout**: `ResellerService::autoPayoutApproved()` mengelompokkan komisi `approved` per reseller → membuat `ResellerPayout` (`method=auto_payout`) + menandai komisi `paid` + audit `reseller.auto_payout`; tombol **Auto payout komisi approved** di `/saas/resellers` dan route `POST /saas/resellers/auto-payout`.
  - Test `InternalGapClosureTest`: invoice 100rb → komisi child 10rb + parent 3rb, auto payout 2 payout/2 komisi/Rp13.000, status paid & payout tercatat.
- **Test**: targeted suite vertikal + public links + gap internal **20 test / 502 assertion lulus**; `view:cache` sukses.
- **Versi**: `VERSION` & `config/saas.php` → 2.55.0.

## [2.54.0] - 2026-12-25

### Notifikasi Pelanggan Vertikal, Booking Servis Online & Recall Batch Lanjutan

- **Notifikasi WhatsApp otomatis pelanggan vertikal** (`VerticalCustomerNotifier`): memakai NotificationService pusat (channel `whatsapp`, outbox `saas_notifications`, adapter eksternal tetap opsional).
  - Laundry: form order menambah Nama + No. WA pelanggan (opsional), tersimpan di `customers` isolasi produk; notifikasi dikirim saat order dibuat & setiap transisi status (washing/ready/paid/dll) berisi link tracking bertanda tangan.
  - Bengkel: transisi work order mengirim update status; status `estimated` mengirim link persetujuan estimasi; konfirmasi booking, pembatalan, dan konversi ke work order juga mengirim WhatsApp.
  - Test `VerticalWorkspaceUiTest` (Http fake + outbox `saas_notifications` status `sent`).
- **Booking Servis Online Bengkel**:
  - Migrasi produk `2026_12_25_000001_create_service_bookings.php` (tabel `service_bookings`: nomor `BK-…`, pelanggan, telepon, plat, merek, keluhan, tanggal/jam preferred, status `pending|confirmed|converted|cancelled`, relasi `work_order_id`).
  - Halaman publik bertanda tangan `/booking/{productTenant}` (tanpa login): form booking pelanggan → tersimpan `pending` + notifikasi WhatsApp konfirmasi.
  - UI panel bengkel: tombol **Link Booking Online**, tabel booking, aksi Konfirmasi / Batal / **Jadikan Work Order** (input jasa & harga; membuat customer/vehicle/work order draft + complaint + promised_at). `BengkelService::createBooking/updateBookingStatus/convertBookingToWorkOrder`.
  - Test `VerticalWorkspaceUiTest`: booking signed URL, validasi tanpa signature 403, konfirmasi, konversi WO (total 111.000), status converted & penolakan aksi lanjutan.
- **Recall batch lanjutan Apotek**: tombol **Pulihkan** (`POST /app/workspace/vertical/pos-apotek/batches/{batch}/unrecall`), `ApotekService::unrecallBatch`, audit central `apotek.batch_recalled` / `apotek.batch_unrecalled`; test memverifikasi `recalled_at` kembali null.
- **Test**: targeted suite vertikal + public links + API + gap internal **21 test / 594 assertion lulus**; `view:cache` sukses.
- **Versi**: `VERSION` & `config/saas.php` → 2.54.0.

## [2.53.0] - 2026-12-25

### Fitur Baru Lintas Aplikasi (Ekspansi Pasca-Hardening)

- **Data Import Wizard (`/app/import`)**: impor massal produk & pelanggan dari CSV dengan pemetaan header fleksibel (Indonesia/Inggris), deteksi delimiter koma/titik koma, parsing angka format Indonesia, laporan baris dilewati + alasan (maks 30), duplikat SKU/barcode/email/telepon dilewati, batas 2.000 baris/transaksi, template CSV unduhan (`/app/import/template/{products|customers}`). Tautan dari halaman Products & Customers. Test `ImportDataTest` (3 test / 35 assertion).
- **Tautan publik pelanggan vertikal via signed URL** (tanpa login, terisolasi per Product Tenant):
  - **RestO self-order meja** `/pesan/{productTenant}/{table}`: halaman menu mobile + form qty/guests, membuat order `open` + kitchen ticket + meja `occupied`; hanya URL bertanda tangan (tanpa signature 403).
  - **Bengkel approval estimasi** `/approval/{productTenant}/{workOrder}`: pelanggan melihat rincian & total estimasi lalu Setujui/Tolak; mengubah status WO (`approved`/`rejected`) lewat `BengkelService`, hanya saat status `estimated`.
  - **Laundry tracking** `/tracking/{productTenant}/{order}`: status terkini, rincian layanan, tahapan proses visual, riwayat status & sisa pembayaran.
  - Tautan (`QR / Link Pesan`, `Link Approval`, `Link Tracking`) muncul di UI operasional `/app/workspace/vertical/*` dengan masa berlaku 7/30 hari. Test `VerticalPublicLinksTest` (3 test / 57 assertion).
- **POS Apotek — peringatan interaksi obat & recall batch**:
  - Migrasi produk `drug_interactions` + kolom `medicine_batches.recalled_at/recall_reason`; `ApotekService::addInteraction/deleteInteraction/interactionWarnings/prescriptionWarnings/recallBatch`; `dispense` & `expiringSoon` melewati batch recall.
  - UI `/app/workspace/vertical/pos-apotek`: kelola pasangan interaksi (minor/moderate/major + catatan), resep dapat berisi 2 obat (field obat tambahan), peringatan interaksi tampil saat resep dibuat & divalidasi; tombol Recall batch beserta alasan; badge `RECALLED`. API `POST /api/v1/vertical/pos-apotek/prescriptions/{id}/validate` mengembalikan `interaction_warnings`.
  - Command `saas:product-tenant-migrate [--slug=]` untuk menerapkan migrasi produk pending pada Product Tenant aktif yang sudah ada. Test `VerticalWorkspaceUiTest` (5 test / 217 assertion).
- **Prepaid Wallet tenant (SaaS Core)**:
  - Migrasi central `tenant_wallets` + `tenant_wallet_transactions`; model `TenantWallet`, `TenantWalletTransaction`; `WalletService` (`credit`, `debit`, `tryPayInvoice`) dengan lock saldo & audit `wallet.credited/debited`.
  - Admin `/saas/billing` → kartu **Wallet Prabayar Tenant** (top-up manual via `POST /saas/wallets/topup` + daftar saldo); Workspace tenant menampilkan saldo & riwayat 10 transaksi terakhir.
  - `BillingService::createInvoice` otomatis melunasi invoice jika saldo cukup: membuat `SubscriptionPayment` provider `wallet` verified, invoice `paid`, saldo terpotong, langganan aktif, komisi reseller & event berjalan normal. Test `InternalGapClosureTest` (+21 assertion).
- **Test**: targeted suite vertikal + billing + import + gap internal **49 test / 966 assertion lulus**, suite gap internal/audit setelah perubahan wallet lulus.
- **Versi**: `VERSION` & `config/saas.php` → 2.53.0.

## [2.52.0] - 2026-12-25

### Penutupan Gap Internal (Hardening Fitur Host)

- **Anti-spam registrasi `/daftar`**: honeypot field `website` + time-trap token terenkripsi; formulir terlalu cepat/diisi bot ditolak sebelum provisioning. Test `InternalGapClosureTest`.
- **Riwayat login tenant**: halaman `/app/team/keamanan` menampilkan 50 aktivitas login terakhir milik user (event, perangkat, IP, status) dari `login_histories`; tautan dari halaman Users & tim. Test isolasi antar-user.
- **Rotasi secret webhook**: secret webhook dibuat acak `whsec_…`, ditampilkan sekali saat create/rotate, tombol "Rotasi secret" (`POST /app/workspace/webhooks/{webhook}/rotate`) dengan audit `company.webhook_secret_rotated`; secret lama langsung tidak berlaku. Test tenant isolation + non-manager.
- **Rate limit API Core per-key/endpoint**: middleware `ThrottleCoreApiKey` dengan bucket per API key/tenant, kolom `company_api_keys.rate_limit_per_minute` (migrasi central), input di workspace, bobot endpoint berat (`financial/summary` 5, laporan & inventory 2), header `X-RateLimit-*`, respons 429 `RATE_LIMITED`. Test bucket terpisah & limit kustom.
- **Grace period lisensi offline**: `ProductLicense::isWithinGrace()` / `isUsableOrInGrace()` / `graceUntil()`; validasi API mengembalikan `grace=true` + `grace_until`, token tetap berlaku selama masa tenggang (`SAAS_LICENSE_GRACE_DAYS`, default 7 hari), lalu `LICENSE_EXPIRED`. Test batas grace.
- **Rekonsiliasi bank manual**: tombol Cocokkan/Batal pada `/app/bank-statements` (`POST /app/finance/bank-statements/{id}/rekonsiliasi`) mengisi `is_matched`, tipe & ID transaksi, ter-scope outlet; test isolasi outlet.
- **Audit SEO CMS**: `CmsSeoAuditService` + halaman `/saas/cms/seo-audit` memeriksa meta title/description, cover/OG, konten tipis, duplikasi judul SEO; skor per konten + ringkasan. Test konten optimal vs belum.
- **Email laporan harian HTML brand-aware**: `DailyReportMail` + template `email/daily-report.blade.php` (brand header, tabel metrik, ringkasan, lampiran XLSX); `pos:send-daily-report --email=` memakai mailable. Test render + attachment.
- **Monitoring antrian `/saas/antrian`**: daftar failed jobs, jumlah pending, cari, retry (`queue:retry`), hapus, audit `queue.retried`/`queue.forgotten`; menu sidebar Operasional. Test halaman + hapus.
- **CI diperluas**: workflow menjalankan lint PHP, `composer validate`, unit test, feature test penuh, dan build aset Vite di GitHub Actions.
- **Dokumentasi debt**: `docs/SAAS_CORE/TECHNICAL_DEBT.md` diperbarui dengan status penutupan gap internal v2.52.0; blocker eksternal tetap dicatat terpisah.
- **Versi**: `VERSION` & `config/saas.php` → 2.52.0.

## [2.51.0] - 2026-12-20

### Event Otomatis Transaksi Host ke Event Bus & Sinkronisasi Audit Standar Aplikasi

- **Konektivitas event otomatis host POS Retail**: `ProductEventPublisher` (idempoten, best-effort,
  hanya aktif saat konteks tenant) dipanggil dari transaksi host — checkout → `sale.completed`,
  payment → `payment.received`, cancel/retur → `sale.refunded` + `payment.refunded`,
  expense → `expense.recorded`, PO received → `purchase.received`. Event masuk inbox →
  `FinancialReportService` → ledger konsolidasi + outbox webhook; transaksi tanpa tenant
  (instalasi single-DB) tidak terpengaruh.
- **Konektivitas event otomatis 4 vertikal host**: `VerticalEventPublisher` mengirim
  `resto.order.completed` (pay), `workshop.service.invoiced` (transisi invoiced + COGS sparepart),
  `laundry.order.completed` (delivered/picked_up/paid), dan `pharmacy.sale.dispensed`
  (dispensing FEFO + COGS batch) — dari UI (`TenantVerticalController`) maupun API
  (`Api\V1\VerticalController`).
- **Test konektivitas**: `ProductEventConnectivityTest` (checkout → sale/payment event → laporan
  konsolidasi; cancel + expense → refund/opex; idempoten), plus assertion event di
  `VerticalApiTest` & `VerticalWorkspaceUiTest`.
- **Audit aplikasi fresh & sinkronisasi dokumen**: audit 13 kategori dijalankan ulang
  (SAAS CORE 90 PASS, SAARetail 89 PASS, POS Retail 66 WARNING, POS RestO 66 WARNING,
  POS Bengkel 69 WARNING, POS Laundry NOT AUDITED, POS Apotek 35 FAIL karena tree GitHub 0 file).
  `PRODUCT_REGISTRY.md`, `PRODUCT_INTEGRATION_STANDARD.md`, `POS_*_INTEGRATION.md`,
  `FEATURE_COMPLETION_MATRIX.md`, `TECHNICAL_DEBT.md`, `PRODUCTION_READINESS.md`, `README`
  SAAS CORE, dan catatan integrasi registry disinkronkan dengan status nyata (tidak ada klaim
  provisioning BLOCKED yang sudah tidak berlaku).
- **Smoke beban lokal**: `tests/Browser/load-smoke.mjs` (`npm run qa:load`) — 80 request / 8
  paralel ke halaman publik/docs: 80 OK, 0 error (latensi bukan benchmark produksi karena
  memakai PHP built-in server).
- **Test**: Full suite `tests/Feature` lulus **636 test / 6.531 assertion** (0 gagal).
- **Versi**: `VERSION` & `config/saas.php` → 2.51.0.

## [2.50.0] - 2026-12-20

### QA Aksesibilitas & Lighthouse, Migrasi/Backup/Restore MySQL, dan Provisioning Vertikal Async

- **QA aksesibilitas otomatis (axe-core / WCAG 2.1 A+AA)**: skrip baru `tests/Browser/axe-qa.mjs`
  (`npm run qa:axe`) mengaudit 24 halaman (publik, `/docs`, `/saas`, `/app`, workspace & tim) - lulus
  0 pelanggaran serious/critical. Perbaikan yang dilakukan: kontras warna token (`--app-muted`,
  `--app-success`, `--docs-muted`, badge solid Tabler, primary Metronic `#1d5fd6`), landmark `<main>`
  landing, target sentuh footer >=24px, asosiasi label/ kontrol form di seluruh view admin/tenant,
  tombol ikon & checkbox berlabel (`aria-label`), serta `aria-label` logo yang sesuai teks terlihat.
- **Audit Lighthouse**: skrip baru `tests/Browser/lighthouse-qa.mjs` (`npm run qa:lighthouse`) untuk
  halaman publik & `/docs`. Mobile: skor Performance 71-89, Accessibility 100, Best Practices 100,
  SEO 100; desktop: Performance 98-100, Accessibility/Best Practices/SEO 100. Perbaikan: `<main>` landing, target sentuh,
  dimensi eksplisit gambar screenshot dokumentasi (`width`/`height`), `robots.txt` dinamis dengan
  `Sitemap:` absolut (file statis `public/robots.txt` dihapus agar route dinamis yang melayani), dan
  label/heading kontras.
- **Verifikasi migrasi MySQL fresh + rollback**: database central fresh (87 tabel) dan tenant fresh
  (107 tabel) diuji naik lalu rollback sampai bersih (1 tabel `migrations`). Bug rollback diperbaiki:
  `dropForeign` sebelum `dropColumn` (`inventory_ledger_and_warehouse_stock`, `happyhour_to_discount_templates`),
  guard kolom `deleted_at` (`fix_softdeletes_and_sessions_fk`), dan recreated `table_areas` dengan
  `softDeletes` di rollback cleanup restoran.
- **Backup & restore drill MySQL lokal**: `pos:backup-database` + import ke database scratch (190 tabel,
  2 tenant identik) dan `saas:backup-tenant toko_demo --encrypt` + `saas:restore-tenant toko_demo --force`
  (6 user/0 order tetap sama, audit log `tenant.backup`/`tenant.restored` tercatat). Perintah backup
  memakai `--no-tablespaces` agar tidak butuh privilege `PROCESS`.
- **Async queue worker + provisioning vertikal MySQL**: job `ProvisionProductTenantJob` diproses
  `queue:work database --once`; Product Tenant `toko_demo-pos-resto` berhasil dibuat di database
  terisolasi `pt_posresto_8fc5c8e6a74fc8f5` (10 tabel, status active, health ok). E2E browser UI
  `/app/workspace/vertical/pos-resto` di MySQL nyata berhasil membuat meja, menu, order, transisi
  `confirmed -> preparing -> ready -> served -> paid` (total Rp57.750) tanpa console error.
- **Responsif topbar aplikasi**: padding/ukuran menu nav disesuaikan pada lebar 1200-1500px sehingga
  tidak ada overflow horizontal di 1200/1280/1366px.
- **Test**: Full suite `tests/Feature` lulus **635 test / 6.353 assertion**; 125 test targeted /
  2.680 assertion lulus (DocsPortal, SlugTerminology, AdminTheme, WebRoutes, CrawlCheck, PWA/Sitemap,
  TeamApp, BackupStreaming, SecurityHardening, ProductTenant, Provisioning, Landing*, Vertical*,
  TenantMemberScope, ProductManagementAudit), lalu 22 test / 1.450 assertion lulus ulang setelah
  assertion baru `robots.txt` dan dimensi screenshot dokumentasi.

## [2.49.0] - 2026-12-20

### Scope User per Toko/Aplikasi & Istilah UI Ramah Pengguna

- **Scope cabang/outlet & aplikasi saat mengundang** (`/app/team/undangan`): pilih cabang/outlet dan
  aplikasi/produk yang boleh diakses; undangan menyimpan `outlet_ids` + `product_scopes` (migrasi central
  `tenant_invitations`), lalu saat diterima otomatis membuat `user_outlet` dan mengisi `users.product_scopes`
  di database tenant.
- **Scope aplikasi/produk per user** (`/app/team/users` + edit): checkbox aplikasi/produk; kolom tenant
  `users.product_scopes` (JSON nullable; null/array kosong = semua aplikasi aktif tenant; owner selalu akses
  penuh). Service `TenantMemberScopeService` memvalidasi hanya aplikasi yang entitled untuk tenant.
- **Enforcement scope aplikasi**: `User::canAccessProduct()`, `accessibleProductSlugs()`, `hasProductRestrictions()`;
  guard di `TenantVerticalController` (UI workspace vertikal), `VerticalController` (API vertikal),
  `EnsureTenantSession` (POS Retail `/app`, `/pos`, `/api/pos`), `EnsureCoreTenant` (path vertikal & `X-Product`),
  middleware `EnsureRetailProductAccess` (API POS Retail), serta tombol "Buka Operasional" di workspace.
  User yang dibatasi aplikasi lain mendapat 403 (`PRODUCT_FORBIDDEN`).
- **Istilah UI "slug" diganti**: `/daftar` memakai **Alamat Toko (subdomain)**; tabel admin memakai **ID Toko**;
  produk **Kode Produk**; paket/add-on **Kode Paket**; halaman/artikel **Alamat URL**; kategori/merek **Kode**;
  RBAC **Kode Role / Kode Permission**; pesan validasi dan dokumentasi publik diperbarui. Field/API/header
  internal (`slug`, `X-Tenant-Slug`) tetap kompatibel.
- **Dokumentasi**: artikel `/docs/tenant/tambah-user-dan-scope` diperbarui (cara mengundang + scope, screenshot
  asli `/app/team/users` & `/app/team/undangan`), roadmap/TODO publik diperbarui.
- Test `TenantMemberScopeTest` (2 test) dan `SlugTerminologyTest` (3 test) lulus.

## [2.48.0] - 2026-12-20

### Tema Admin Metronic `/saas` & Dokumentasi Publik `/docs`

- **Tema admin Metronic untuk `/saas`**: aset Metronic (Tailwind `styles.css`, `core.bundle.js`, `ktui.min.js`,
  keenicons, background auth) ditempatkan di `public/metronic/`; layout `/saas` ditulis ulang menjadi sidebar
  fixed, header sticky, breadcrumb, dropdown akun, tombol collapse sidebar, dan drawer mobile. Bridge CSS
  `public/metronic/css/saas-bridge.css` menyelaraskan komponen legacy (card, grid, tabel, form, tombol,
  badge, tabs, progress chart, alert, print invoice) agar seluruh 40+ halaman admin konsisten. Login, MFA,
  dan dashboard `/saas` dirapikan.
- **Interaksi admin**: `public/metronic/js/saas-admin.js` menangani toggle sidebar mobile + backdrop, tombol
  tutup, dukungan keyboard Escape, dan tab `data-tab`. KTUI menangani dropdown akun, collapse sidebar, dan
  scrollable menu.
- **Dokumentasi publik lengkap di `/docs`**: `App\Services\Docs\DocsService` + `DocsController` menyajikan
  32 artikel Markdown dalam 8 kategori (Mulai, Website & CMS, Panel SaaS `/saas`, Workspace Tenant,
  POS Retail, Aplikasi Vertikal, API & Integrasi, Operasional & Rilis) dengan pencarian, TOC otomatis,
  navigasi kategori/artikel (`/docs/{section}`, `/docs/{section}/{slug}`), lightbox screenshot, drawer mobile,
  dan halaman kategori responsif. Konten panel `/saas` dibawa lengkap ke bawah dokumentasi; panduan
  [Tambah User per Toko, Cabang & Aplikasi](/docs/tenant/tambah-user-dan-scope) juga disertakan.
- **Screenshot asli**: 47 screenshot JPEG diambil dari aplikasi berjalan di `public/docs/screenshots/`
  (landing publik, login SaaS/tenant, dashboard & 30+ halaman `/saas`, tampilan mobile/sidebar, workspace
  tenant, users & undangan tim) plus screenshot asli POS Retail existing. Setiap artikel memakai shortcode
  screenshot berbingkai browser dengan caption dan URL halaman.
- **QA browser**: 26 halaman `/saas` diuji Playwright desktop/tablet/mobile (200, overflow 0, 0 console
  error); 32 URL `/docs` (home, kategori, seluruh artikel) lulus 200, seluruh gambar termuat, tanpa overflow,
  pencarian/lightbox/drawer mobile berfungsi; `tests/Browser/saas-product-qa.js` lulus desktop/tablet/mobile.
- Test `DocsPortalTest` (3 test) dan `AdminThemeMetronicTest` (2 test) lulus; versi aplikasi dinaikkan ke
  2.48.0.

## [2.47.0] - 2026-12-19

### Drag-Drop Urutan & Visibilitas Section Bawaan Landing

- **Section layout builder**: setting `landing_section_layout` (`LandingSectionLayoutService`) untuk mengatur
  urutan dan visibilitas 13 section bawaan (hero, produk, arsitektur, trust strip, blueprint, pricing, add-on,
  insights, testimoni, FAQ, kontak, section kustom, CTA) lewat `/saas/cms/landing`.
- **Admin UI**: daftar section dapat diseret (HTML5 drag-and-drop) atau dipindah dengan tombol naik/turun,
  checkbox tampil/sembunyi; validasi key dikenal, audit `cms.landing_section_layout_updated`, reset landing
  menghapus pengaturan.
- **Render publik**: atribut `data-landing-section` + skrip ringan menerapkan urutan & visibilitas di semua
  template (`mockup`, `minimal`, `bold`); section yang tidak ada di template diabaikan.
- Test `LandingSectionLayoutTest` (2 test / 39 assertions); verifikasi browser Playwright: urutan kustom
  `pricing → hero → cta → addons`, produk & arsitektur tersembunyi, tanpa overflow.

## [2.46.0] - 2026-12-19

### UI Operasional 4 Produk Vertikal, Form Builder Kontak & QA Aksesibilitas Landing

- **UI operasional 4 produk vertikal** di panel tenant `/app/workspace/vertical/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}`
  (`TenantVerticalController` + `workspace-vertical.blade.php`): RestO (meja, menu, order, kitchen display,
  transisi, pembayaran), Bengkel (work order, item, estimasi, transisi), Laundry (layanan, order express/deposit,
  transisi tahap, pickup/delivery), Apotek (obat, batch/expiry, resep, validasi farmasis, dispensing FEFO,
  daftar kedaluwarsa). Memakai sesi tenant existing dan DB Product Tenant terisolasi; link "Buka Operasional"
  di Workspace untuk Product Tenant aktif. Test `VerticalWorkspaceUiTest` (4 test / 178 assertion).
- **Form builder kontak landing**: field kustom (teks/email/telepon/textarea/select) via
  `POST /saas/cms/landing/contact-form` (`cms.manage`), key dinormalisasi snake_case/unik dan tidak menimpa
  field inti/atribusi, field aktif dirender di form kontak semua template, validasi server-side, jawaban
  tersimpan ke lead sebagai ringkasan `Data form`, reset landing menghapus field; test `LandingFormBuilderTest`
  (2 test).
- **QA aksesibilitas & Core Web Vitals proxy**: `tests/Browser/landing-qa.mjs` (`npm run qa:landing`)
  memeriksa 7 halaman × 3 viewport × 3 template (63 halaman): status 200, tanpa overflow, 0 console error,
  label kontrol, alt gambar, nama button/link, hierarki heading, lang/title/viewport, manifest/theme-color,
  LCP/CLS proxy. Perbaikan hasil audit: heading hierarki landing/footer, manifest + theme-color di
  `/wawasan` dan detail artikel, favicon brand di halaman artikel.

## [2.45.1] - 2026-12-19

### Repository Resmi Tunggal: `saaretail`

- `origin` resmi tunggal: `https://github.com/linducip2208/saaretail.git` (`main`); tidak ada remote
  terpisah `saas-core`. Catatan relasi produk SAAS CORE di `ProductRegistryService` menjelaskan kode
  platform berjalan di repository resmi `saaretail`; produk existing di-backfill saat `ensureDefaults()`.
- Dokumen status/TODO/audit dibersihkan dari target remote lama dan menegaskan repository resmi
  `origin` `saaretail`; test regresi `ProductManagementAuditTest` 11 passed / 226 assertions.

## [2.45.0] - 2026-12-19

### API Operasional 4 Vertikal, Governansi Aset CMS, Revisi Artikel, Redirect Manager & Security Headers

- **API operasional 4 produk vertikal** (`/api/v1/vertical/{product}/...`): RestO (tables, menu,
  order + kitchen ticket + transisi + pembayaran), Bengkel (work order, item, estimasi, transisi),
  Laundry (services, order + express/deposit, transisi tahap, pickup/delivery), Apotek (medicines,
  batch/expiry, resep, validasi farmasis, dispensing FEFO, expiring). Memakai token tenant existing
  (`auth:api` + `X-Tenant-Slug`) + `EnsureCoreTenant`, cek entitlement/langganan + `ProductTenant`
  DB terisolasi; koneksi dikembalikan ke central di `finally`. Test `VerticalApiTest` (3 test / 134
  assertion) mencakup alur penuh, validasi, RBAC farmasis, FEFO, 403 entitlement, 401 tanpa token.
- **Governansi custom CSS/scripts landing**: permission terpisah `cms.assets` (role `webmaster`
  `cms.manage+cms.assets`; administrator `cms.manage` saja ditolak 403), sanitasi CSS (`@import`,
  `expression()`, behavior, URL skema berbahaya, tag style/script) dan JS (netralkan tag script),
  JS hanya dirender jika `landing_custom_js_enabled=1`, reset landing menghapus aset; test
  `LandingAssetsGovernanceTest` (2 test).
- **Security headers global**: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  `Permissions-Policy`, `Cross-Origin-Opener-Policy` untuk web/admin/API.
- **Revisi artikel CMS** (`saas_cms_post_revisions`): snapshot create/update, restore dengan
  sanitasi + snapshot baru (riwayat utuh, status publikasi/views tidak berubah diam-diam), restore
  lintas artikel 404, hapus artikel membersihkan revisi; UI CMS menampilkan jumlah revisi + tombol
  pulihkan; test `CmsPostRevisionTest` (2 test).
- **Redirect manager** (`saas_redirects`): CRUD redirect 301/302/307/308, path sistem ditolak,
  target relatif/http(s) tervalidasi (tanpa protocol-relative/skema skrip), query string asli
  dipertahankan, hit counter, middleware global; UI CMS; test `CmsRedirectManagerTest` (2 test).
- **Composer autoload** root memetakan `SaasCore\PosCore\` ke `packages/pos-core/src/`.

## [2.44.0] - 2026-12-19

### Layanan Domain Backend 4 Produk Vertikal (PosCore)

- **RestoService** (`packages/pos-core/src/Vertical/RestoService.php`): buka order meja + item +
  kitchen ticket + status meja occupied, transisi order/kitchen via `RestoWorkflow`, pembayaran dengan
  validasi nominal + release meja.
- **BengkelService**: work order + reuse pelanggan (phone) & kendaraan (plat), estimasi jasa/sparepart,
  tambah item saat draft/estimated, transisi status + histori + approved_total.
- **LaundryService**: order berat/satuan/paket dengan express/deposit, histori tahap proses,
  jadwal pickup/delivery, pelunasan mengosongkan remaining.
- **ApotekService**: upsert batch/expiry, resep + item, validasi farmasis, dispensing FEFO dengan
  rollback penuh bila stok kurang, log dispensing, dan peringatan batch mendekati kedaluwarsa.
- Semua layanan PDO framework-agnostic dan diuji terhadap skema Product Tenant hasil migrasi nyata
  (`VerticalDomainRuntimeTest`, 4 test / 88 assertions).
- Dokumentasi: `docs/SAAS_CORE/VERTICAL_DOMAIN_SERVICES.md`.

## [2.43.0] - 2026-12-19

### Custom Section Blocks Builder Landing (Tambah/Duplikat/Urut/Hapus)

- **Editor section kustom** di `/saas/cms/landing`: blok section bebas dengan judul, isi HTML tersanitasi,
  gaya latar (`light`/`tint`/`dark`), perataan (`left`/`center`), status aktif; tombol tambah, duplikat,
  naik/turun urutan, dan hapus; disimpan ke `saas_cms_settings.landing_custom_sections` (JSON) via
  `POST /saas/cms/landing/sections` (permission `cms.manage`, audit `cms.landing_sections_updated`).
- **Render publik**: section kustom aktif tampil sebelum CTA akhir di semua template (`mockup`, `minimal`,
  `bold`); HTML disanitasi `CmsService` (script/event handler/javascript URL dibuang). Reset landing
  menghapus section kustom sekaligus.
- Test baru `LandingCustomSectionsTest` (2 test): CRUD, duplikat, reorder, aktivasi, sanitasi, render lintas
  template, hapus kosong, reset, validasi style/limit 30, RBAC `cms.manage`.
- Targeted suite 23 passed / 524 assertions.

## [2.42.0] - 2026-12-19

### Provisioning Produk Vertikal & ProductSubscription dari /daftar

- **Migrasi produk vertikal nyata** di `database/product-migrations/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}`:
  RestO (meja, kategori/menu, reservasi, order, kitchen ticket), Bengkel (cabang, pelanggan, kendaraan,
  spare part, work order + item + histori), Laundry (outlet, pelanggan, layanan, order + item + histori +
  pickup/delivery), Apotek (obat, batch/expiry, resep + item, log dispensing). `config('saas.product_adapters')`
  kini default ke path tersebut (env override tetap didukung).
- **Registrasi `/daftar` end-to-end**: produk vertikal kini otomatis membuat `ProductSubscription` trial
  (siklus billing sesuai form) via `TenantPlanService`, mempertahankan entitlement, memprovisioning
  `ProductTenant` database terisolasi + bootstrap outlet/cabang `PUSAT` + owner + health check, serta
  audit `tenant.product_provisioned`. Kegagalan adapter dicatat `tenant.product_provisioning_failed`
  tanpa membatalkan registrasi; dapat di-retry dari panel Product Tenant.
- **Test baru** `VerticalProductProvisioningTest` (2 test): keempat produk terprovisioning dengan DB unik,
  tabel domain lengkap, data domain terisolasi dari DB company, subscription trial yearly, idempotent
  health check, dan skenario gagal adapter tercatat.
- Dokumentasi: `docs/SAAS_CORE/VERTICAL_PRODUCT_PROVISIONING.md`.
- Targeted suite: `VerticalProductProvisioningTest`, `ProductTenantTest`, `SaasLandingPricingTest`,
  `TenantPlanBillingTest`, `SubscriptionBillingTest` — **29 passed / 493 assertions**.

## [2.41.0] - 2026-12-19

### White-Label Landing Runtime, Analitik UTM & Lead Attribution

- **White-label runtime landing publik**: custom domain terverifikasi milik reseller (`white_label_enabled`)
  atau tenant (`tenant_branding_profiles`) kini menimpa brand landing publik: nama, tagline, logo,
  favicon, warna primer/sekunder/aksen, theme-color, dan kontak support. Berlaku di semua template
  (`mockup`, `minimal`, `bold`), halaman `/wawasan`, serta manifest PWA dinamis
  (`/manifest.webmanifest` ikut brand domain + `white_label_source`). Brand tidak bocor ke domain pusat.
- **Public landing bebas lock domain lisensi**: route publik `/produk`, `/harga`, `/bandingkan-paket`,
  `/fitur`, `/solusi`, `/tentang`, `/kontak`, `/wawasan`, `/manifest.webmanifest`, `/newsletter`
  dikecualikan dari gate `RequirePair` agar domain kustom white-label tetap dapat diakses.
- **Analitik landing & atribusi UTM**: tabel `saas_landing_events` (`page_view`, `lead_submit`) dan kolom
  atribusi di `saas_leads` (`utm_source/medium/campaign/term/content`, `referrer`, `landing_page`,
  `visitor_id`). Script landing menyimpan atribusi di localStorage + mengisi hidden input form kontak &
  newsletter; server juga mencatat UTM query dan cookie visitor anonim `saas_vid` (tanpa enkripsi agar
  dibaca JS, tanpa PII). Honeypot tidak mencatat lead/event.
- **Admin analitik**: `/saas/cms/landing/analytics` (page view, unique visitor, lead, konversi,
  top sources/campaign/pages/referrers, lead per sumber, lead terbaru + atribusi); export CSV leads
  memuat kolom UTM/referrer/visitor; tabel leads CMS menampilkan sumber/UTM.
- Test baru `LandingAnalyticsWhiteLabelTest` (3 test / 150+ assertion); targeted suite 66 passed.
- Browser QA Playwright: UTM tersimpan di localStorage, hidden input form terisi otomatis, submit
  newsletter + kontak berhasil, lead di DB membawa UTM `playwright/qa/batch241` + visitor UUID,
  mobile 390 tanpa overflow, 0 console error.

## [2.40.0] - 2026-12-19

### CMS Pricing Edit Penuh, PWA Landing Dinamis, Sitemap & Responsive QA

- **Admin pricing lengkap**: `/saas/product-plans` punya form edit penuh per plan (nama, harga
  bulanan/3bln/tahunan, outlet tambahan, outlet termasuk, kuota user/device/transaksi/storage/API,
  trial, grace, urutan, deskripsi, fitur, aktif) dan `/saas/plans` punya form edit penuh add-on
  (nama, plan, produk, feature key, limit, harga bulanan/3bln/tahunan, deskripsi, aktif). Landing
  publik langsung membaca perubahan; test `PricingAdminUiTest`.
- **PWA landing dinamis**: route `/manifest.webmanifest` (`PwaController`) mengikuti branding CMS
  (site_name, description, ikon PWA, shortcuts `/produk`, `/harga`, `/wawasan`, `/kontak`);
  seluruh template landing memuat manifest, theme-color, apple-touch-icon, dan registrasi `/sw.js`;
  service worker `CACHE_NAME=pos-retail-v8` + precache `/manifest.webmanifest`.
- **Sitemap**: static sitemap memuat route SaaS baru; cms sitemap memuat artikel SaaS CMS published
  (`/wawasan/{slug}`), draft tidak masuk.
- **Responsive QA**: Playwright tablet 768×1024, landscape 1024×768, mobile landscape 844×390 untuk
  `mockup`, `minimal`, `bold` — HTTP 200, tanpa overflow horizontal, 0 console error.
- Test baru: `PricingAdminUiTest` (3), `PwaAndSitemapTest` (2).

## [2.39.1] - 2026-12-19

### Payment Gateway Tidak Hardcode — Admin Configurable

- Tabel central `saas_payment_gateways` + model `SaasPaymentGateway` + admin `/saas/payment-gateways`
  (`PaymentGatewayController`, link sidebar & billing): kelola kode gateway, driver (dari peta
  `config('saas.payment_drivers')`), nama, mode, base URL, kredensial terenkripsi (API key/private key/
  webhook secret), merchant code, default channel, aktif, gateway default; kredensial tidak pernah
  ditampilkan ulang dan update kosong mempertahankan nilai lama.
- Billing SaaS generik: `POST /saas/billing/invoices/{invoice}/pay` (gateway + channel opsional;
  channel default dari gateway DB; error tanpa HTTP jika kosong), callback
  `/api/v1/webhooks/saas/{gateway_code}`, link pembayaran generik (tanpa label/hardcode Tripay/QRIS).
- `PaymentGatewayManager` resolve adapter dari DB + peta driver config (bukan switch provider);
  adapter `TripayPaymentAdapter`, `MidtransPaymentAdapter`, `ManualPaymentAdapter` menerima config
  kredensial per gateway; antarmuka `PaymentCheckoutDriver` untuk driver checkout.
- POS: format provider dari `config('saas.pos_payment_formats')` (dipakai OpsController & form),
  fallback channel `QRIS` dihapus (memakai request `method` atau kode payment method).
- Test: `TripayBillingTest` diperluas menjadi 3 test (DB credentials tanpa ENV, CRUD admin/encryption,
  channel DB, tanpa channel error, missing credentials) + `TripayPosTest` 2 test.
- Belum: uji live sandbox/production Tripay dengan kredensial nyata + callback HTTPS publik.

## [2.39.0] - 2026-12-19

### Landing Page Builder CMS + Template Pilihan + Integrasi Tripay

- Landing page masuk CMS sepenuhnya lewat `/saas/cms/landing` (Landing Page Builder) dan
  `LandingContentService`: seluruh teks hero/checklist/produk/arsitektur/fitur/trust/pricing/
  plan level/add-on/artikel/testimoni/FAQ/kontak/CTA/footer/newsletter dapat diubah dari CMS.
- Tiga pilihan template landing dari CMS: `mockup` (default, sesuai mockup SAAS CORE),
  `minimal` (Minimal Clean), `bold` (Bold Enterprise); tiap template view nyata dengan
  atribut `data-template`; reset default dan audit log tersedia.
- Integrasi Tripay: `TripayClient` + `TripayPaymentAdapter`; checkout invoice SaaS dari
  `/saas/billing` (`POST /saas/billing/invoices/{invoice}/tripay`, idempoten, link pembayaran),
  webhook `/api/v1/webhooks/saas/tripay` (HMAC `X-Callback-Signature`); POS `api_format=tripay`
  (`/transaction/create`, cek status, callback, anti-replay, preset `tripay.json`); ENV
  `TRIPAY_MODE/API_KEY/PRIVATE_KEY/MERCHANT_CODE/BASE_URL`.
- Test: `LandingCmsTemplateTest`, `TripayBillingTest`, `TripayPosTest`; seluruh test terkait lulus.
- Belum: visual section builder bebas (reorder blok tersimpan), uji live sandbox/production Tripay
  (butuh kredensial nyata + callback HTTPS publik), browser QA untuk tiap template baru.

## [2.38.0] - 2026-12-19

### SAAS CORE — CMS-driven Public Website, Product Pages, Pricing & Page Revisions

- **Landing publik SAAS CORE** (`SaasLandingController`, `saas-landing.blade.php`):
  `/`, `/produk`, `/produk/{slug}`, `/harga/{product?}`, `/bandingkan-paket`,
  `/fitur`, `/solusi`, `/tentang`, `/kontak` (GET/POST), `/wawasan`, `/wawasan/{slug}`.
  Konten dari CMS (settings, menu, banner, FAQ, testimonial, artikel, halaman) dan
  Product Registry + Product Domain Blueprint; fallback landing lama jika flag nonaktif
  atau tabel SaaS belum dimigrasi.
- **Pricing nyata dari billing**: kartu paket dari `product_plans` (bulanan/tahunan via
  toggle), tabel perbandingan berbasis field katalog, add-on dari `plan_addons` dengan
  scope produk baru (`product_slug` nullable, migrasi
  `2026_12_19_000001_add_product_scope_to_plan_addons.php`), CTA membawa
  `product`/`plan`/`cycle` ke `/daftar` dan pilihan diteruskan ke provisioning
  (`TenantProvisioner` menyimpan `billing_cycle`).
- **Form kontak publik** → `SaasLead` (`source=website-kontak`) dengan validasi server,
  throttle 10/menit, honeypot anti-spam, dan pipeline lead CMS existing.
- **Artikel CMS publik** `/wawasan` + detail published-only, views, artikel terkait,
  meta SEO + JSON-LD Article; JSON-LD Organization di landing di-encode aman.
- **Revisi halaman CMS** (`saas_cms_page_revisions`, migrasi
  `2026_12_19_000002_create_saas_cms_page_revisions.php`, model
  `SaasCmsPageRevision`): snapshot saat create/update, restore sebagai revisi baru
  (riwayat tidak dihapus), restore lintas halaman ditolak 404, pratinjau draft admin
  `noindex, nofollow`, kontrol di `/saas/cms`.
- **Admin plan/add-on**: pilihan produk pada form add-on dengan validasi
  `exists:central.saas_products,slug`; landing/pricing/enterprise copy dapat diatur
  melalui pengaturan CMS (`saas.cms.settings.update`).
- **Landing Page Builder CMS + pilihan template** (`/saas/cms/landing`): seluruh teks landing
  (hero, checklist, produk, arsitektur, fitur, trust, pricing, level paket, add-on, artikel,
  testimoni, FAQ, kontak, CTA, footer, newsletter) dapat diedit dari CMS; tiga template:
  `mockup` (default sesuai mockup SAAS CORE), `minimal`, `bold`; reset default + audit.
- **Tripay**: klien `TripayClient`, adapter `TripayPaymentAdapter`, checkout invoice SaaS dari
  `/saas/billing` (idempoten), webhook `/api/v1/webhooks/saas/tripay` (HMAC `X-Callback-Signature`),
  POS `api_format=tripay` (`/transaction/create`, status, callback, anti-replay), preset & ENV.
  Test `TripayBillingTest` + `TripayPosTest` (Http::fake); uji live sandbox BLOCKED kredensial.
- **Test baru**: `SaasLandingPricingTest` (8 test), `CmsPageRevisionTest` (3 test), `LandingCmsTemplateTest` (2 test), `TripayBillingTest` (2 test), `TripayPosTest` (2 test); targeted regresi lulus. Browser QA Playwright headless desktop 1536×1024 + mobile 390×844: HTTP 200, tanpa overflow horizontal, 0 console error.
- **Redesign mockup**: landing disesuaikan dengan mockup SAAS CORE (hero laptop/hp/scribble, headline dua baris, CTA Lihat Demo, strip 6 aplikasi, kartu arsitektur & fitur, trust strip, footer navy + newsletter); `POST /newsletter` menambah lead `website-newsletter` (dedup, throttle, validasi).
- **Dokumen**: `docs/SAAS_CORE_CMS_WEBSITE_BLUEPRINT.md`, page/module matrix,
  pricing architecture, billing integration, design system, security, test plan,
  dan final audit website. Status keseluruhan jujur: **NOT PRODUCTION READY** —
  visual section builder, browser QA, white-label runtime landing, checkout/payment
  live, SMTP live, dan provisioning produk end-to-end belum selesai.

## [2.37.0] - 2026-12-19

### Admin Finalization Readiness Dashboard (`/saas/readiness`)

- `FinalizationReadinessService` + `ReadinessController` + view `saas.readiness`: cek live
  konfigurasi/secret, central DB & semua migration central, plan, product registry, product
  plans, report definitions, RBAC admin, status tiap tenant (subscriptionActive + entitlement
  POS Retail + koneksi/skema DB), provisioning MySQL, queue/failed jobs, backup files,
  storage writable; ringkasan OK/WARN/FAIL.
- Tabel skor aktual 28 fitur + daftar 10 blocker/TODO (B-01..B-10); membaca JSON via
  `?format=json`/Accept JSON. Permission `monitoring.view`, link sidebar.
- Test `FinalizationReadinessTest` 2 test / 19 assertions (superadmin HTML+JSON, role tanpa
  permission 403; skor maksimum < 100 untuk mencegah klaim palsu). Full suite v2.37.0:
  **598 passed / 0 failed / 3796 assertions** (608.196 ms).
- TODO dokumentasi MySQL diperjelas: MySQL 8.4.9 **sudah menyala**; blocker restore drill
  adalah hak `CREATE DATABASE` (`1044` untuk `saas_provisioner`), bukan service mati.
- Audit database lanjutan + backfill: 13 product versions, 5 domain blueprint, 154 feature
  blueprint, mapping `outlet_products` pos-retail untuk 2 outlet tenant lama; tabel
  operasional tenant masih kosong (produk/order/stok/warehouse) karena DB tenant bersih.

## [2.36.1] - 2026-12-19

### Backfill Entitlement Produk untuk Tenant Lama (Fix 402/403 di MySQL)

- `saas:product-tenants:backfill` kini juga memanggil `grantDefaultForNewTenant()` agar
  tenant lama (sebelum registry/entitlement ada di DB central) mendapat entitlement
  `pos-retail` enabled, bukan hanya record `product_tenants`.
- Backfill data MySQL live: `SaasSeeder` (13 produk, 12 role admin platform + 56
  permission), 2 `product_tenants` + 2 `tenant_product_entitlements` POS Retail,
  `saas:rbac:seed-industry` di `toko_demo` & `asap_uji` (16 role, 238 mapping permission).
- Test baru `BackfillProductEntitlementTest`; full suite **596 passed / 0 failed / 3777
  assertions** (durasi 587.660 ms). Dokumen finalisasi lengkap ditambahkan
  (`MASTER_FINALIZATION_100.md`, `ARCHITECTURE.md`, `REPOSITORY_BOUNDARIES.md`,
  `API_CONTRACTS.md`, `REPORTING_CATALOG.md`, `PRINTING_GUIDE.md`, `BACKUP_RECOVERY.md`,
  `MOBILE_INTEGRATION.md`, `PERFORMANCE_REPORT.md`, `TESTING_EVIDENCE.md`,
  `PRODUCTION_READINESS.md`).
- Error 402 `toko_demo` diperbaiki dengan perpanjangan trial 14 hari (`trial_ends_at`
  2027-01-02 00:28); `asap_uji` tetap aktif sampai 2026-12-19 13:43.
- Restore drill MySQL dicoba: `CREATE DATABASE` scratch ditolak 1044 untuk `saas_provisioner`
  (butuh root/scratch DB) → dicatat blocker; integritas backup tetap terverifikasi.

## [2.36.0] - 2026-12-19

### Scheduled Plan Change, Quota/Overage per Aplikasi, Laporan Plan & Perbaikan MySQL

- **Scheduled plan change per aplikasi**: `TenantPlanService::scheduledChange`/
  `cancelScheduledChange`; field `scheduled_plan_id/scheduled_billing_cycle/scheduled_at`
  pada `product_subscriptions` diterapkan otomatis oleh `saas:billing-cycle`
  (`product_scheduled_applied`, audit `product_plan.scheduled`/`scheduled_failed`).
  API `POST`/`DELETE /api/core/v1/subscription/products/{product}/schedule` + form
  jadwal/batal di `/app/workspace/plans`.
- **Quota & estimasi overage**: migration central `2026_12_18_000013_product_plan_quota_fields`
  (`overage_transaction_price`, `soft_limit_percent`); `TenantPlanService::quotaSummary`
  menghitung pemakaian transaksi (orders bulan berjalan untuk POS Retail + usage record),
  storage, API; status `ok`/`soft`/`hard`/`unlimited`, persen, estimasi overage. API
  `GET /api/core/v1/subscription/products/{product}/usage`; ditampilkan di workspace.
  `recordUsage`/`incrementUsage` diperbaiki idempoten untuk periode tanggal.
- **Laporan platform plan**: `plan_adoption`, `plan_quota_pressure`, `mrr_by_plan` masuk
  katalog report (kini 21 laporan platform + total 79 definisi ter-seed); tersedia di
  `/saas/reports` dan API Core `/reports/catalog`.
- **MySQL**: migration `000013` diterapkan di `saas_central` (24 migration central total);
  15 plan default di-update dengan field overage; `saas:launch-check` kini cek pending
  migration central + koneksi/skema baru tiap tenant DB aktif (hasil: fail=0 warn=3);
  backup terenkripsi baru `asap_uji` & `toko_demo` diverifikasi bisa didekripsi/gunzip
  berisi 107 tabel termasuk `stock_balances`/`warehouses` (restore import nyata & PITR
  tetap TODO).
- **Tests**: `TenantPlanBillingTest` 5 test / 178 assertions; full suite
  **595 passed / 0 failed / 3767 assertions**.
- **BLOCKED/TODO tetap**: metered overage billing otomatis/prepaid wallet, event alert
  proaktif plan, bundle/shared-branch discount, reseller plan hierarchy, queue worker &
  scheduler service di MySQL, test/CI MySQL, hardening grant provisioner via root,
  procedure charset, pembersihan tabel legacy central, restore drill import nyata/PITR,
  env produksi (mail/webhook/Midtrans/TLS), performance/load test, browser QA visual,
  provisioning POS eksternal (migration bundle repo).

## [2.35.0] - 2026-12-18

### Plan per Aplikasi + per Cabang (MySQL) & Verifikasi MySQL 8.4

- **Plan per aplikasi**: tabel central `product_plans` (MySQL compatible) dengan 15 plan
  default (5 aplikasi × Starter/Pro/Business; harga & outlet tambahan berbeda tiap
  aplikasi), harga bulanan/kuartalan/tahunan, `included_outlets`, kuota user/device/
  transaksi/storage/API, fitur; admin `/saas/product-plans` + API `GET /product-plans`.
- **Subscription per aplikasi & branch seat**: `product_subscriptions`,
  `product_branch_seats` (unique per subscription+outlet), `product_invoice_items`,
  `tenant_usage_records`; `TenantPlanService` untuk quote (simulasi harga + prorasi),
  subscribe (trial sekali per company+aplikasi), ganti plan + downgrade guard, tambah/
  lepas cabang (outlet ke-2+ berbayar; trial belum ditagih), sinkron outlet dari
  `outlet_products`, cancel, recurring/grace/expired di `saas:billing-cycle`.
- **Entitlement & isolasi**: `EntitlementService::hasProduct` menghormati langganan
  aplikasi; `outletAllowedForProduct` + middleware `EnsureCoreTenant`/
  `EnsureProductEntitlement` menolak `X-Branch-Id` di luar seat (403
  `BRANCH_NOT_ENTITLED`). Mutasi API hanya owner/admin/manager (kasir 403); tenant
  selalu dari token/konteks.
- **API Core v1**: `GET /subscription/products`, `POST /subscription/products/quote`,
  `POST /subscription/products/subscribe`, `POST /.../{product}/change`,
  `POST /.../{product}/branches`, `DELETE /.../{product}/branches/{outlet}`,
  `POST /.../{product}/cancel`.
- **Web**: halaman tenant `/app/workspace/plans` (katalog per aplikasi, kalkulator quote,
  subscribe/change, kelola branch seat, sinkron, cancel) + link dari Tenant Dashboard.
- **MySQL 8.4.9**: diterapkan 12 migration central yang pending (`saas:migrate-central`)
  dan 6 migration tenant baru ke `toko_demo` & `asap_uji` (`saas:tenant-migrate`, dengan
  pre-backup `.sql.gz.enc`); katalog 15 plan + 76 definisi laporan di-seed. Detail gap
  MySQL tersisa di `docs/TODO.md` (queue worker/scheduler, test MySQL, hardening grant
  provisioner, restore drill, pembersihan tabel legacy central, mail/webhook/payment).
- **Tests**: `TenantPlanBillingTest` (4 test / 129 assertions).
- **BLOCKED tetap**: provisioning aplikasi POS eksternal (migration bundle belum di-mount),
  audit repo eksternal, browser QA visual halaman baru, load test/APM, export async
  dataset jutaan baris, restore MySQL produksi/off-site, live payment sandbox, Flutter
  runtime/device test.

## [2.34.0] - 2026-12-18

### Report Center Engine (Katalog, Export Async, Scheduler, Print) & Inventory Ledger/Transfer

- **Dokumentasi arsitektur-first**: 36 dokumen di `docs/SAAS_CORE/` (master blueprint,
  repository inventory, 5 blueprint POS, isolasi DB/tenant, inventory, laporan keuangan,
  keamanan, deployment, ADR-001..ADR-012, audit, scoring, roadmap) + addendum katalog
  lengkap `COMPLETE_REPORTING_CATALOG_AND_PRINT_BLUEPRINT.md`.
- **Report Catalog Engine**: tabel `report_definitions` (unik per `scope`+`report_key`),
  `ReportCatalogService`; katalog 18 platform + 16 company + 12 inventory (`available`) +
  30 laporan produk POS (`planned`, adapter belum di-mount); API Core `GET /reports/catalog`;
  halaman admin `/saas/reports` & workspace `/app/workspace/reports`.
- **Report Engine**: `ReportEngineService` mendelegasikan generate ke `ReportCenterService`,
  mencatat `report_runs` + audit `report.generated`; filter/filter outlet scope ditentukan
  server; 12 laporan inventory baru (stock balance/card/movement/transfer/adjustment/opname/
  low stock/valuation/expired/batch/warehouse/branch comparison) dari ledger tenant.
- **Export async**: tabel `report_exports`, job `ExportReportJob` (progress, retry, private
  storage, expiry 24 jam), format CSV (UTF-8 BOM + formula-injection guard), XLSX
  (`SimpleXlsxService`), PDF (DomPDF + branding); download berotorisasi + audit; isolasi
  tenant/scope (cross-company 404). Form export/jadwal & daftar status di halaman report.
- **Scheduler**: tabel `report_schedules` + command `saas:reports:run-scheduled`; menyimpan
  scope user/outlet, membuat export berkala, audit `report.schedule_run`.
- **Inventory ledger**: migrasi tenant `stock_balances` + `InventoryService` (in/out FEFO,
  batch/expired, saldo per outlet-gudang-produk-varian-batch, sinkron `current_stock`);
  `StockTransferService` workflow `draft→requested→approved→in_transit→received→completed`
  + selisih penerimaan; API Core `GET /inventory/balances`, `GET /inventory/transfers`.
- **Tests**: `ReportEngineTest` (3) + `InventoryArchitectureTest` (2); full suite
  **590 passed / 0 failed / 3589 assertions**.
- **BLOCKED tetap**: provisioning aplikasi POS eksternal (migration bundle belum di-mount),
  audit ulang `posretail`/verifikasi `ciptacms`/`laundrypro` private, browser QA visual 3
  viewport halaman baru, load test/APM, export async dataset jutaan baris, restore MySQL
  produksi/off-site, live payment sandbox, Flutter runtime/device test.

## [2.33.0] - 2026-12-18

### White-Label Runtime, Lokasi Fisik & Snapshot Alamat Historis, RBAC Role Industri

- **White-label runtime**: `BrandService` meng-override nama/logo/favicon/warna/API brand
  dari white-label tenant/reseller (host custom domain terverifikasi atau TenantContext);
  login page `/login` memakai brand/logo/warna white-label; `ResolveTenant` sekarang
  me-resolve host `TenantBrandingProfile` terverifikasi (custom domain) ke tenant + DB-nya
  sehingga custom domain berfungsi sebagai host tenant. `toApiArray` menyertakan sumber
  white-label (`tenant`/`reseller`), website, hide_platform_branding.
- **Location/history**: tenant migration `warehouses` (warehouse/work_area/storage per
  outlet) + CRUD workspace `/app/workspace/warehouses` + API Core `GET /warehouses`;
  snapshot alamat cabang & company pada `orders`, `purchase_orders`, dan company identity
  pada `subscription_invoices` (`LocationSnapshotService`); perubahan alamat cabang/company
  tidak mengubah dokumen transaksi lama. 
- **RBAC industri**: `config/saas_industry_roles.php` + `TenantRbacService` mendefinisikan
  11 role industri tenant (Company Administrator, Finance Manager, Branch Manager, Branch
  Supervisor, Cashier, Operational Staff, Mechanic, Laundry Operator, Pharmacist, Auditor,
  Read-only User) dengan mapping permission tenant; otomatis disinkronkan saat provisioning,
  command `saas:rbac:seed-industry {--tenant=}`, halaman admin `/saas/rbac`, API Core
  `GET /rbac/roles`.
- **Tests**: `LocationHistoryAndRbacTest` (3) + method runtime white-label di
  `WhiteLabelPlatformTest`; full suite **585 passed / 0 failed / 3462 assertions**.
- **BLOCKED tetap**: provisioning aplikasi POS eksternal (migration bundle belum di-mount),
  audit ulang `posretail`/verifikasi `ciptacms`/`laundrypro` private, browser QA visual
  halaman baru, load test/APM, export async, restore MySQL produksi/off-site, live payment
  sandbox, Flutter runtime/device test.

## [2.32.0] - 2026-12-18

### Isolasi Foto/Data Produk per Product Tenant, Company Profile, Branch Scope, API Core Lanjutan

- **Isolasi media/foto produk per Company+Product**: `TenantFiles` kini membedakan
  `pt/{productTenantSlug}/...` (RestO/Bengkel/Laundry/Apotek) vs `t/{companySlug}/...`
  (company/legacy POS Retail); `Product`/`ProductVariant` menyimpan guard path (tolak path
  tenant/produk lain), accessor `image_url` menolak path asing, `deleteOwned` hanya menghapus
  file sendiri, view produk memakai `image_url` aman. Command
  `saas:products:isolate-media --tenant=` menyalin foto legacy `products/...` ke scope tenant
  (idempoten, path tenant lain dihitung foreign). MediaService CMS ikut scope product tenant.
- **Company profile**: kolom legal_name, tax_id, business_type, phone, website_url, alamat
  lengkap (province/city/district/postal_code/timezone), billing_email/address; UI admin
  `/saas/tenants/{id}` + workspace company (`company-profile.update`), audit log.
- **Branch/location**: kolom alamat/lokasi/timezone/catatan di `outlets` (tenant DB), form
  tambah cabang workspace menyimpan field baru, API Core `/branches` mengembalikan field
  lokasi, scope outlet user.
- **Report scope & ekspansi**: laporan company memfilter outlet sesuai `user_outlet` (non-owner
  hanya outlet assigned; outlet di luar scope 403 untuk HTML/CSV/XLSX/PDF/print); tambah
  laporan `purchase_summary`, `cash_flow`, `tax_summary`, `payment_report`, `reconciliation`,
  `branch_performance` + meta company legal/address/tax/timezone/generated_by/outlet_scope.
- **API Core lanjutan**: `GET /subscription`, `/branches`, `/users`, `/financial/summary`,
  `/reports/metadata`; middleware `AuthenticateCompanyApiKey` (`X-Api-Key`, hash SHA-256,
  revoked check, tenant mismatch 403, `last_used_at`) untuk
  `GET /api/core/v1/integration/context`.
- **Product Registry**: 6 aplikasi rencana terdaftar extensible (`goerp`, `multivendor`,
  `topup`, `hospital`, `message`, `jodohku`) status draft/not_integrated, tidak dapat
  diaktifkan/diprovisioning (total 13 produk; 5 tenant product tersedia).
- **Docs**: `docs/SAAS_CORE_ISOLATION_STANDARD.md`, `ISOLATION_STANDARD` alias, `README.md`,
  `SYSTEM_CONTEXT.md`, `PRODUCT_REGISTRY.md`, `PRODUCT_INTEGRATION_STANDARD.md`,
  `API_CONTRACT.md`, `RBAC_PERMISSION_MATRIX.md`, `SUBSCRIPTION_BILLING.md`,
  `REPORT_PRINT_STANDARD.md`, `WHITE_LABEL_STANDARD.md`, `PERFORMANCE_AUDIT.md`,
  `BACKUP_DISASTER_RECOVERY.md`, `TESTING_STANDARD.md`, `OPERATIONS_GUIDE.md`,
  `MASTER_EXECUTION_PROMPT.md`, 5 dokumen integrasi POS, update matrix scoring 30 fitur.
- **Tests**: `ProductMediaIsolationTest` (3) + `CompanyProfileAndApiTest` (3) baru, update
  `ProductManagementAuditTest`; full suite **581 passed / 0 failed / 3394 assertions**.
- **BLOCKED (jujur)**: provisioning aplikasi POS eksternal (migration bundle belum di-mount),
  audit ulang `posretail` (rate limit), verifikasi `ciptacms`, repo private Laundry, live
  payment sandbox, MySQL production restore, load test, browser QA visual halaman baru.

## [2.31.0] - 2026-12-18

### Product Blueprints 5 POS, CMS besar, White-Label + Custom Domain

- **Product Domain Blueprint 5 produk POS** (`2026_12_18_000008_product_blueprints_cms_whitelabel.php`):
  `product_domain_blueprints`, `product_feature_blueprints`, `product_readiness_snapshots`;
  `ProductBlueprintService` berisi blueprint lengkap POS Retail, POS RestO, POS Bengkel,
  POS Laundry, POS Apotek (entitas, workflow, area akuntansi, event contract, fitur wajib).
  Readiness evidence-based: `platform_score` (kontrak platform) dipisah dari
  `implementation_score` (fitur verified + bukti). UI `/saas/product-blueprints` +
  detail/update fitur/snapshot; workspace company; API Core `GET /product-blueprints` dan
  `GET /product-blueprints/{product}`.
- **Domain-specific events**: `resto.order.completed`, `resto.order.refunded`,
  `resto.purchase.received`, `workshop.service.invoiced`, `workshop.service.refunded`,
  `workshop.purchase.received`, `laundry.order.completed`, `laundry.order.refunded`,
  `laundry.purchase.received`, `pharmacy.sale.dispensed`, `pharmacy.sale.refunded`,
  `pharmacy.purchase.received`, `pharmacy.expiry.writeoff` terdaftar di event bus dan
  dipetakan ke ledger konsolidasi.
- **CMS besar**: halaman (template, cover, author, tags, scheduled, show_in_menu),
  kategori artikel, posts/blog (featured, tags, SEO, views, scheduled), banner, FAQ,
  testimonial, menu builder (parent + validasi URL), media library (upload aman/URL),
  pengaturan CMS, lead pipeline (catatan, assignment, contacted_at, filter, export CSV
  formula-injection-safe). Sanitasi HTML XSS (`CmsService::sanitize`). Public API CMS:
  posts (filter/pagination), detail + views, categories, FAQ, testimonial, menu, settings
  allowlist, sitemap, pages, banners.
- **White-label besar**: profil reseller lengkap (tagline/deskripsi, logo/favicon/login
  background, warna primer/sekunder/aksen, tema, email sender/footer, invoice prefix,
  kontak, hide platform branding), profil white-label per company di workspace, resolusi
  branding tenant > reseller > default, custom domain (token, verifikasi DNS TXT via
  resolver injectable, endpoint `/.well-known/saas-domain-verification/{token}`, API publik
  `branding/domain/{domain}` dan `branding/resolve`), branding diterapkan ke invoice PDF,
  report PDF, dan report company PDF.
- **Tests**: `ProductBlueprintTest` (4), `CmsPlatformTest` (3), `WhiteLabelPlatformTest` (2)
  baru; full suite **575 passed / 0 failed / 3238 assertions**.
- **Docs**: `PRODUCT_BLUEPRINTS.md`, `CMS_GUIDE.md`, `WHITELABEL_GUIDE.md`, update ledger,
  evidence, matrix, final audit, security audit, API reference, TODO.
- **BLOCKED (jujur)**: implementasi aplikasi POS RestO/Bengkel/Laundry/Apotek tetap di repo
  masing-masing (migration bundle belum di-mount); `implementation_score` 0 sampai fitur
  diverifikasi dengan bukti repo aplikasi; browser QA visual halaman baru belum dijalankan.

## [2.30.0] - 2026-12-18

### Multi-Product Platform: Product Tenant, Event Bus, Consolidated Reporting, Payment Adapter

- **Product Tenant** (`2026_12_18_000006_create_product_tenants_tables.php`): satu Company +
  satu Produk POS = Product Tenant dengan database terisolasi sendiri, kredensial DB
  terenkripsi, provisioning async (lock, retry, log per langkah, cleanup, health check),
  adapter migrasi per produk (`config('saas.product_adapters')`, gagal aman bila belum
  tersedia), POS Retail legacy didaftarkan sebagai `legacy_shared_company_db`.
  UI admin `/saas/product-tenants` (list/detail/retry/suspend/reactivate/health), workspace
  company, API Core `GET /product-tenants` dan `POST /product-tenants/{product}/provision`,
  command `saas:product-tenants:backfill`.
- **Event bus lintas produk** (`2026_12_18_000007_events_financial_reports_integration.php`):
  `event_inbox` idempoten, `event_outbox` + webhook company bertanda tangan HMAC-SHA256,
  retry backoff, dead-letter, replay teraudit, command `saas:events:process` (scheduler),
  endpoint `POST /api/core/v1/events` (signature HMAC, entitlement produk, 10 kontrak event).
- **Consolidated financial reporting & Report Center**: `FinancialReportService`
  (multi-currency, completeness `INCOMPLETE` bukan nol, reconciliation by source events),
  `ReportCenterService` (18 laporan platform + 10 laporan company; HTML, PDF DomPDF, XLSX,
  CSV dengan proteksi formula injection, browser print; permission `reports.view`).
- **Payment adapter**: `PaymentProviderAdapter` + `ManualPaymentAdapter` (HMAC generic) +
  `MidtransPaymentAdapter` (SHA512) + `PaymentGatewayManager`; validasi nominal + currency
  terhadap invoice dan replay/duplicate protection (`payment_webhook_events`).
- **Company API keys & webhooks**: `/app/workspace` — API key `sk_live_...` disimpan hash
  SHA-256 (plaintext sekali tampil, dapat dicabut), webhook company dengan secret
  terenkripsi, filter event, toggle/hapus, isolasi cross-company 404, audit log.
- **Docs**: `EXECUTION_LEDGER.md`, `TEST_EVIDENCE.md`, `PRODUCT_TENANT_ARCHITECTURE.md`,
  `EVENT_BUS.md`, `FINANCIAL_REPORTING.md`, `PAYMENT_ADAPTERS.md`; update matrix, final
  audit, test report, security audit, technical debt, API reference.
- **Tests**: `ProductTenantTest` (6) + `EventReportingTest` (6) baru; full suite
  **566 passed / 0 failed / 2882 assertions**.
- **BLOCKED (jujur)**: provisioning end-to-end POS RestO/Bengkel/Laundry/Apotek menunggu
  migration bundle repo masing-masing; webhook live/sandbox gateway, restore MySQL produksi,
  load test, browser QA visual halaman baru belum dijalankan.

## [2.29.0] - 2026-12-18

### Repository correction POS Retail + audit SAARetail vs POS Retail

- POS Retail (`pos-retail`, kode `POSRETAIL`) kini mereferensikan repository utama
  `https://github.com/linducip2208/posretail` (bukan saaretail).
- SAARetail disimpan sebagai produk/repository terkait (`slug=saaretail`,
  `is_related_repository=true`, `related_to_product_id=pos-retail`,
  `relation_type=saas_evolution_candidate`, `is_tenant_product=false`) sampai keputusan final.
- Migrasi `2026_12_18_000005_product_relation_repository_correction.php` (kolom relasi produk).
- UI Product Management menandai REPOSITORY TERKAIT + filter tipe `related` + status relasi.
- Audit perbandingan POS Retail vs SAARetail berbasis clone read-only
  (`docs/REPOSITORY_CORRECTION_POS_RETAIL_AUDIT.md`): 1.066 file identik dari 1.189 file
  bersama; SAARetail menambah SAAS CORE + 3 migrasi; POS Retail tanpa file SaaS Core.
- TODO tindak lanjut di `docs/TODO.md` bagian `## REPOSITORY CORRECTION — POS RETAIL`.
- Audit repository nyata dijalankan: POS RestO 66/100 WARNING, POS Bengkel 69/100 WARNING,
  POS Apotek 66/100 WARNING, SAAS CORE 90/100 PASS, SAARetail 89/100 PASS; POS Laundry &
  POS Retail `NOT AUDITED` (private/rate limit GitHub) tanpa skor palsu.
- Audit engine: parsing laporan test memilih angka suite terbesar (554 passed).

## [2.28.0] - 2026-12-18

### SAAS CORE v1.3: Product Management & Application Audit Dashboard

- 6 produk resmi terdaftar: SAARetail (`pos-retail`), POS RestO (`pos-resto`),
  POS Bengkel (`pos-bengkel`), POS Laundry (`pos-laundry`, private),
  POS Apotek (`pos-apotek`), SAAS CORE (`saas-core`, platform induk, bukan tenant POS).
- Metadata repository & companion Flutter (URL repo, visibilitas, framework/tech stack,
  status pengembangan/produksi/integrasi, catatan audit).
- Halaman: Dashboard Produk (`/saas/products`), Daftar Produk (`/saas/products/list`),
  Detail Produk dengan tab Ringkasan/Repository/Version/Integration/Audit History,
  Repository Management + sync history, Product Version, Integration Status,
  Audit History (`/saas/audits`), Buat Audit manual, Detail Audit.
- GitHub read-only connector (`GitHubRepositoryService`): metadata repo, branch, commit,
  release/tag, tree, manifest; token via `GITHUB_TOKEN` env (tidak hardcoded); kegagalan
  404/private/rate limit dicatat jujur tanpa skor palsu.
- Application Audit engine (`ApplicationAuditService`): 13 kategori, skor 0-100 hanya
  dengan bukti (evidence) wajib; status PASS/WARNING/FAIL/NOT AUDITED; overall = rata-rata
  kategori ber-skor; kategori NOT AUDITED wajib skor null; audit repository otomatis
  (tree GitHub) + audit lokal untuk SAAS CORE/SAARetail.
- RBAC baru: role `product_manager`, `viewer`; `auditor` diperluas dengan products.view/
  products.audit; permission `products.view`, `products.manage`, `products.audit`.
- UI enterprise sidebar responsive (Tabler CSS lokal + Bootstrap Icons lokal, tanpa CDN),
  grafik bar audit berbasis data aktual, tabel perbandingan produk, filter/pencarian/pagination.
- Command `saas:products:sync` dan `saas:products:audit`.
- Migrasi central `2026_12_18_000004_product_management_audit_tables.php`.
- Test `ProductManagementAuditTest` (11 test).

## [2.27.0] - 2026-12-18

### SaaS Core v1.2: auto-recurring/dunning, add-on, scheduled plan, checkout, template notifikasi, backup admin, CMS/leads, monitoring

- Subscription: `auto_renew`, recurring invoice otomatis H-3 (idempoten `period_key`),
  dunning harian (`payment.reminder`, `dunning_attempts`), scheduled plan change
  (`scheduled_plan_id/at` + eksekusi di `saas:billing-cycle`), marketplace checkout
  (`purpose=plan_checkout`, plan aktif setelah invoice lunas via verifikasi/webhook).
- Add-on: `plan_addons` + `tenant_addons`; menambah kuota numerik atau mengaktifkan fitur
  di `EntitlementService`; aktivasi admin & request tenant; UI di `/saas/plans`,
  `/saas/tenants/{id}`, `/app/workspace`.
- Notifikasi: template per event/channel (`saas_notification_templates`, placeholder
  `{title}`, `{body}`, `{tenant}`, `{event}`) + command `saas:notifications:retry`
  (terjadwal 5 menit, maks 3 percobaan) + tombol retry & kelola template di `/saas/notifications`.
- Backup admin: `/saas/backups` (daftar backup per tenant, tombol backup terenkripsi,
  restore dengan konfirmasi slug tenant) + audit `backup.run/backup.restore`.
- CMS & leads central: `saas_cms_pages`, `saas_cms_banners`, `saas_leads`; admin `/saas/cms`
  (permission `cms.manage`), publik `GET /api/core/v1/cms/pages/{slug}`,
  `GET /api/core/v1/cms/banners`, `POST /api/core/v1/leads`.
- Monitoring: command `saas:monitor` (DB central, failed queue jobs, provisioning gagal,
  maintenance mode + alert `system.alert`) terjadwal 15 menit; API usage counter di
  `/app/workspace` + riwayat `usage_metrics`.
- Seeder: permission `cms.manage` untuk administrator/sales.
- Test baru `AdvancedPlatformTest` (10 test).

## [2.26.0] - 2026-12-18

### SaaS Core v1.1: billing lanjutan, notifikasi, support, reseller, RBAC+MFA admin, kuota API

- Billing: kupon (`billing_coupons`), pajak, subtotal/diskon/total, invoice PDF,
  export CSV, refund + credit note (`billing_credit_notes`), verifikasi idempoten,
  webhook paid idempoten (tanpa double charge/perpanjang ganda), ringkasan MRR/ARR/outstanding.
- Subscription: `saas:billing-cycle` (pengingat trial, trial expired, active→past_due+grace,
  grace→expired) terjadwal harian + notifikasi; prorasi upgrade/downgrade via
  `SubscriptionService` (invoice selisih / credit note); permintaan langganan tenant
  (`subscription_requests`) + approve/reject admin.
- Notifikasi pusat (`saas_notifications`, `saas_notification_preferences`): channel in-app,
  email, webhook (HMAC), adapter WhatsApp/push (aktif bila env diisi), retry/attempts,
  rate limit, preferensi user, halaman `/saas/notifications`.
- Support Center (`support_tickets`, `support_ticket_messages`, `knowledge_base_articles`):
  tiket tenant + balasan admin (publik/internal) + lampiran aman + status/prioritas/assignee
  + knowledge base; UI admin `/saas/support` dan tenant `/app/workspace/support`.
- Reseller/referral/white-label (`resellers`, `reseller_commissions`, `reseller_payouts`):
  atribusi registrasi via `ref`, komisi otomatis saat invoice lunas, approve/pay/payout,
  dashboard `/reseller`, endpoint branding publik `/api/core/v1/branding/{code}`.
- Admin Platform: RBAC granular (`saas_role_permissions` + middleware `saas.can`), role
  administrator/finance/support/sales/technical_ops/auditor/reseller, manajemen staf
  `/saas/staff`, MFA TOTP admin (`/saas/keamanan` + challenge `/saas/mfa`), lockout login admin,
  riwayat login (`login_histories`) untuk central & admin.
- Marketplace/plan tenant: `/api/core/v1/plans`, perbandingan plan di `/app/workspace`,
  form permintaan upgrade/downgrade/renew/cancel.
- Kuota API per plan (`plans.api_quota_monthly`) via middleware `EnforceApiQuota` (402
  `API_QUOTA_EXCEEDED`) + header `X-Api-Quota-Limit/Remaining`.
- Migrasi tenant: pre-backup terenkripsi otomatis sebelum `saas:tenant-migrate`
  (opsional `--no-backup`).
- Dashboard admin: metrik lengkap (tenant per status, MRR/ARR, churn, adopsi produk,
  pertumbuhan 6 bulan, monitoring queue/failed jobs/event keamanan/maintenance).
- Test baru `CommercialOpsTest` (13 test).

## [2.25.0] - 2026-12-18

### SaaS Core v1.0: Product Registry, Entitlement, License, Tenant Dashboard, Core API

- Product Registry (`saas_products`, `saas_product_versions`) + katalog default 8 produk
  + lifecycle status tervalidasi + panel `/saas/products`.
- Entitlement produk per tenant (`tenant_product_entitlements`) + limit `plans.max_products`
  + aktivasi/deaktivasi admin, tenant dashboard, dan API Core.
- Mapping cabang → produk (tabel tenant `outlet_products`) + UI di `/app/workspace`.
- License produk + perangkat (`product_licenses`, `license_devices`) + token HMAC pendek
  (TTL 300 detik) + panel `/saas/licenses`.
- Tenant lifecycle state machine (`TenantLifecycleService`) + archive/deletion request.
- Tenant Dashboard SaaS `/app/workspace` (company, usage, produk, cabang, invoice).
- API Core v1 `/api/core/v1/*` + middleware `EnsureCoreTenant`, `EnsureProductEntitlement`.
- Hardening: `X-Tenant-Slug` hanya untuk `api/*`; gating entitlement `pos-retail` di web.
- Plan: `price_quarterly`, `max_products`, `grace_days`; alias `/admin/platform/*` → `/saas/*`.
- Dokumentasi `docs/SAAS_CORE/*` + test `CorePlatformTest` (16 test).

## [2.24.0] - 2026-12-06

### PRD retail: struk email + aging hutang (kompatibel mundur)

- Struk via email (PRD 3.1.5): `POST /api/v1/orders/{order}/email-receipt`
  `{email*}` — PDF dari template struk yang sama dengan cetak thermal
  (`OrderReceiptData` tunggal dipakai cetak web + email),
  kasir outlet bersangkutan (asing → 404, tanpa bocor eksistensi).
  Mailable `OrderReceiptMail` + tes (3).
- Aging hutang supplier (PRD 3.4.4): `GET /supplier-payables/aging` —
  bucket `current/0–30/31–60/61–90/>90` hari + `total_outstanding`,
  sisa = total − terbayar, ter-scope outlet (orphan hanya owner).
  Tes bucket + scoping (2).
- `docs/API.md` + `docs/audit/PRD_GAP_ANALYSIS.md` diperbarui.

## [2.23.0] - 2026-12-06

### PRD retail: tutup 2 gap (kompatibel mundur)

- Catatan per item kasir (PRD 3.1.2): kolom `order_items.notes` (nullable,
  ≤500 char) — API `/orders`, `/orders/sync-batch`, POS web, terbawa ke
  split-bill, tampil di struk thermal + struk Tillora, format API otomatis
  (via `orderItems.toArray`). Tes `RetailPrdGapTest` (5).
- Foto per varian (PRD 3.2.1): kolom `product_variants.image` (nullable) +
  upload di form Tillora (ganti → hapus lama) + tampil di API produk.
- `docs/API.md`: kontrak `items[].notes` + bentuk objek varian.
- `docs/audit/PRD_GAP_ANALYSIS.md`: audit per-baris PRD vs implementasi;
  sisa gap jujur (harga per outlet, batch-FEFO kasir, email struk, label
  barcode, aging AP, segmentasi dormant — sebagian butuh Flutter/keputusan
  produk, dokumentasi alasan + rencana).

## [2.22.3] - 2026-12-06

### Audit keamanan Fase 3 (secrets + upload)

- Secrets: password MySQL tak lagi lewat argv (`--password=` terlihat di
  daftar proses) di `saas:backup-tenant`, `saas:restore-tenant`,
  `saas:move-tenant`, `pos:backup-database`, `pos:cloud-backup`.
  Baru `MysqlCnf::with()` (option-file 0600 + hapus-finally) +
  `nullDevice()` lintas-OS (Windows `NUL`, selainnya `/dev/null`).
  Tes `MysqlCnfTest` (3).
- Upload: `MediaService` paksa ekstensi dari MIME sniffing (satu sumber
  `MIME_EXTENSIONS`; `evil.php` berisi JPEG tersimpan `.jpg`).
  `image_base64` produk verifikasi konten via `getimagesizefromstring`
  (tolak polyglot label-png-berisi-PHP).
- Brand: deteksi SVG dari konten (bukan ekstensi klien) — `logo.png`
  berisi SVG kini tetap lewat `SvgSanitizer`; file SVG brand ikut prefix
  tenant (`TenantFiles`). Tes spoof di `BrandUploadTest` + baru
  `Saas\UploadSecurityTest` (2).
- IDOR diaudit (tanpa perubahan): login API validasi membership
  (`TENANT_FORBIDDEN`/`MULTIPLE_TENANTS`), token Sanctum per-DB tenant,
  `authorizeOutlet` fail-closed, `CheckSubscription` 402 tanpa hapus data,
  throttle login/API/webhook aktif.

## [2.22.2] - 2026-12-06

### Suite SaaS anti-trampling (isolasi per-proses)

- `TenantPaths` (`App\Support\Saas`): satu sumber path sqlite tenant,
  honor `saas.tenant_sqlite_dir` (dipakai provisioner, manager koneksi,
  backup/restore). Default tetap `database/tenants` (produksi tak berubah).
- `SaasTestCase`: direktori sqlite per-PID (`sys temp/saas_tenants_test_*`);
  run paralel (sesi lain/CI/watcher) tidak lagi saling hapus file
  ("Database file does not exist" intermiten pada tes multi-tenant).
- `createDatabase`: selalu mulai dari file segar (purge + hapus file basi)
  agar migrasi tak kena "table already exists" dari run ter-interrupt.
- Koreksi asersi PRG pada `TenantFileIsolationTest`
  (`POST /login` → `/lanjut` → `/app`).

## [2.22.1] - 2026-12-06

### Panel plan bisa edit kuota (SaaS Core)

- Form ubah `/saas/plans` kini edit penuh: nama, harga, trial, maks outlet/
  user/storage/transaksi + toggle aktif (sebelumnya hanya toggle, hidden
  field). Controller pakai `array_merge` + `boolean('active')` agar
  unchecked = nonaktif.
- Daftar plan + halaman `/daftar` tampilkan batas transaksi/storage dengan
  benar saat `null` (= tanpa batas); perbaiki `number_format(null)`.
- Selaraskan `VERSION` (2.22.0 → 2.22.1; CHANGELOG sudah 2.22.0).

## [2.22.0] - 2026-12-06

### PRG login + isolasi file per tenant

- `POST /login` kini selalu redirect (PRG) ke `/lanjut`: URL jujur,
  refresh aman, alur MFA/verifikasi/picker konsisten. Perbaiki bug
  `showPicker` yang redirect ke dirinya sendiri (loop 302) → kini
  render `auth.pick-tenant`.
- Isolasi upload per tenant: `TenantFiles::dir()` → `t/{slug}/...`
  (produk, blog, settings, bukti pembayaran). Tanpa konteks = path
  legacy. Tes `TenantFileIsolationTest` (3 tes).
- `EnsureTenantSession`: tolak sesi bila akun pusat ditangguhkan.
- Throttle `GET /pilih-toko` (30/menit); `POST /pilih-toko` tetap 10/menit.
- QA browser diperbarui untuk alur PRG (`/lanjut` → `/pilih-toko` → `/app`).
- Flutter: widget test pemilih toko (`tenant_picker_test.dart`) hijau.

## [2.21.0] - 2026-12-06

### Identitas pusat SaaS (satu login, tanpa kode toko)

- Baru: `global_users` + `tenant_memberships` + `tenant_invitations` +
  `global_password_resets` (migrasi `000011`); model + guard `central` +
  broker password terpisah.
- `POST /login` hanya butuh email + password: verifikasi identitas pusat,
  migrasi-malas akun lama (password dicek per tenant, membership dibuat),
  lockout brute-force, suspend, verifikasi email, tantangan MFA,
  masuk otomatis (1 toko) atau pemilih toko (`/pilih-toko`).
- Otoritas tenant web = sesi + membership tervalidasi
  (`EnsureTenantSession`): cookie/subdomain/header hanya hint kompatibel.
  Tanpa membership = tendang ke pilih-toko/login (fail-closed).
- Undangan anggota (`/app/team/undangan` + `/undangan/{token}`):
  buat/batalkan, terima akun baru (password + verifikasi otomatis) atau
  akun lama (masuk dulu), membership + akun operasional + role pivot.
- Verifikasi email (tautan 24 jam), lupa password (broker terpisah),
  MFA TOTP tanpa dependensi (±1 langkah, 8 kode pemulihan sekali pakai),
  kelola di `/mfa/kelola` (tautan "Keamanan & MFA" di menu profil),
  keluar dari semua perangkat (cabut semua token API),
  audit `auth.*` per peristiwa.
- API `POST /api/v1/login` kompatibel mundur: 1 tenant → `{token, user}`;
  multi-tenant tanpa petunjuk → `409 MULTIPLE_TENANTS + tenants`;
  header `X-Tenant-Slug` asing → 403 `TENANT_FORBIDDEN`.
- Registrasi `/daftar` membuat/mendaftar-ulang identitas pusat +
  membership owner + verifikasi email.
- Panel plan: `max_storage_mb` nullable; form tambah batas transaksi.
- Tes: TotpTest (vektor RFC 6238) + CentralSecurityTest + CentralApiAuthTest
  + TenantWebLoginTest; suite 476+ hijau.

## [2.20.0] - 2026-12-05

### Login satu domain (tanpa subdomain per tenant)

- Hapus kebutuhan kode toko manual: POST /login cukup email + password.
  Backend mencari toko pemilik email via direktori pusat `tenant_user_index`
  (baru, migrasi `000010`), pindai tenant bila direktori basi (batas 100),
  lalu fallback database tunggal legacy. Pesan gagal selalu generik.
- Cookie httpOnly `tenant_slug` di-set saat login; `ResolveTenant` membaca
  cookie (dekripsi dua mode + strip prefix) sebagai fallback resolusi
  setelah subdomain & header `X-Tenant-Slug`. Logout menghapus cookie.
- Form /login: field kode toko dihapus; banner "Masuk ke toko: X" bila
  konteks tenant sudah ada (subdomain/cookie).
- Baru `TenantWebLoginTest` (5): resolusi otomatis, email ganda di 2 tenant,
  pindai saat direktori basi, tanpa bocor nama toko, kompatibilitas slug.
  Suite 466 hijau. Terbukti live: apex → /app + cookie terset.

## [2.19.0] - 2026-12-05

### Login tenant diperbaiki (P0 TODO)

- Baru `saas:reset-tenant-owner-password {tenant} [--email=] [--password=]`:
  pemulihan akses owner (password ditampilkan di console, tercatat di audit
  tanpa nilainya) + tes (2).
- `/api/v1/brand` mengirim `name` (alias `business_name`) — layar "Cek toko"
  Flutter yang baca `data.name` kini akurat (terbukti live).
- Panel plan: `max_storage_mb` nullable (sejajar transaksi) + field batas
  transaksi di form tambah; toggle plan tanpa-batas tidak lagi 422.
- Dokumen `docs/TODO.md` (P0→P2).
- Terbukti live: reset → login 200 + token via `X-Tenant-Slug`.
- Suite 461 hijau.

## [2.18.0] - 2026-12-05

### SaaS usage-metering (kuota plan ditutup loop-nya)

- `EntitlementService`: hitung transaksi bulanan, cap transaksi/storage,
  `assertTransactionAllowed` / `assertStorageAllowed` (context-aware: tanpa
  switch koneksi di tengah request tenant), `usageReport()` untuk panel.
- `QuotaExceededException` (402 + code `TRANSACTION_LIMIT_REACHED` /
  `STORAGE_LIMIT_REACHED`): API/POS/JSON dapat envelope code (konsumsi
  Flutter), web Tillora kembali dengan error validasi.
- Enforcement: `CheckoutService` menolak order baru saat cap transaksi
  tercapai; `MediaService::store` menolak upload saat storage penuh.
  Instalasi tunggal tanpa konteks tenant lolos (kompatibel mundur).
- Baru `saas:collect-usage [--tenant=]` (snapshot users/outlet/transaksi/
  storage per bulan, idempoten) + jadwal harian 01:15.
- Migrasi central `000009`: `plans.max_storage_mb` nullable (= tanpa batas,
  sejajar `max_transactions_monthly`).
- Panel tenant: kartu "Pemakaian vs batas plan" di `tenant-show`.
- Tes baru `UsageEntitlementTest` (5): snapshot 4 metrik + idempoten,
  blokir checkout di cap, unlimited lolos, blokir storage. Suite 457 hijau.

## [2.17.0] - 2026-12-05

### SaaS siap jual (operasional Paket B)

- `/daftar` diperketat: validasi slug `^[a-z0-9][a-z0-9_]{2,31}$` + unik di
  central, normalisasi lowercase otomatis; halaman register kini halaman
  jualan (kartu 3 plan + limit outlet/user/transaksi/storage + trial + FAQ alur).
- `SaasSeeder` kanonis: roles superadmin + customer + billing; 3 plan
  starter/pro/business + 8 entitlement fitur.
- Baru `saas:launch-check [--json]`: pre-flight 10 item (APP_KEY, central +
  tabel, plans + trial plan, server aktif, roles, queue, mail, secrets
  billing, domain, storage, provisioner). FAIL = belum boleh jual;
  WARN = boleh soft-launch invoice manual.
- Dokumen baru `docs/SAAS_LAUNCH_CHECKLIST.md` (runbook 5 menit → produksi).
- Tes baru `LaunchCheckTest` (3): launch-check hijau di test env, JSON 0 fail,
  slug buruk ditolak + uppercase dinormalisasi.

## [2.16.0] - 2026-12-05

### SaaS hardening (Paket B siap jual)

- Backup terenkripsi format v2 streaming (`SBS2` + secretstream
  XChaCha20-Poly1305, constant-memory); backup/restore sqlite & gunzip kini
  streaming 1 MB (tidak lagi `file_get_contents`/`gzdecode` full-memory).
  Dekripsi v1 legacy tetap didukung (backward-compatible).
- Retensi otomatis: `saas:backup-tenant --keep=14` (default 14 file terbaru
  per tenant, termasuk `.enc`).
- SEO per-tenant: `IndexNowService` memakai domain primer tenant
  (`TenantContext`) untuk `host`/`keyLocation`; cache `submitNewOnly`
  di-scope per-host agar tenant A/B tidak saling menelan dedup.
  Jadwal `saas:for-each-tenant seo:indexnow` mingguan tetap.
- Tes baru `BackupStreamingTest` (3): roundtrip multi-chunk >140 KB,
  kompatibilitas v1, host SEO per-tenant. Suite SaaS 35/35 hijau.

## [2.15.0] - 2026-12-04

### SaaS database-per-tenant (arsitektur baru, aditif)

- Central SaaS (`saas_central`, 17 tabel): tenant, domain, server DB,
  koneksi, provisioning jobs/logs, status, migrasi per tenant, saas_users/
  roles, plans, subscriptions, invoices, payments, entitlements, usage,
  audit. Database `pos_retail` tidak dipakai lagi.
- Provisioning otomatis end-to-end (database + user MySQL khusus per tenant
  via procedure DEFINER-root least-privilege; migrasi; seeder; owner;
  health check; aktivasi). Tenant demo `toko_demo` ACTIVE terverifikasi.
- Isolasi: resolver subdomain/domain/header, koneksi dinamis + purge,
  guard tenant aktif/langganan, enforcement batas outlet/user per plan.
- Langganan & billing: trial, invoice manual, verifikasi pembayaran,
  webhook HMAC-SHA256. Panel superadmin `/saas` (guard terpisah).
- Backup/restore per tenant, pindah server lintas-instance terverifikasi
  (3306↔3307), `saas:for-each-tenant` untuk scheduler sadar-tenant, rotasi
  kredensial, enkripsi backup, isolasi file upload per tenant, adapter
  webhook Midtrans (SHA512) + HMAC generik, SEO per tenant (IndexNow),
  dashboard ops + status backup, 32 tes SaaS baru.
  Suite: 446/446 hijau.

## [2.14.0] - 2026-12-04

### Finalisasi (audit otonom penuh)
- API aditif (kompatibel mundur): `POST purchase-orders/{id}/order|cancel`,
  `GET stock-transfers|opnames|returns/{id}`, `POST returns/{id}/reject`,
  `DELETE suppliers/{id}` (guard dipakai). Guard status: receive wajib
  `ordered`, retur complete/reject wajib `pending`, opname approve wajib
  `pending`, transfer receive wajib `sent` (API + web selaras).
- Keamanan: `authorizeOutlet` fail-closed + flag opsional; export wajib
  `view-laporan`; filter jurnal `order_split/return/payment*`; split-bill
  lock + guard status + cek outlet service-level; daily report owner/star;
  level notifikasi di-whitelist; skema URL sosial dibatasi; logo
  tulis-dulu-baru-hapus; outlet aktif saja untuk non-owner.
- Sanitizer SVG: tanpa `LIBXML_NOENT`, tolak DOCTYPE/ENTITY, hapus
  animate*/set/use, cek URL semua atribut, pertahankan `url(#grad)` internal.
- Hapus: aset `public/css+js/filament` (4.3 MB), `outletIdOrNull`,
  `sales-create.blade.php`, `detail-picker` + service, duplikat nav +
  redirect key; komentar Filament basi; banner HISTORIS di 9 dokumen.
- UX: konfirmasi broadcast-wa, hint format logo/favicon.
- Dokumen: API + parity + DEPLOYMENT + TESTING + README + CHANGELOG
  diselaraskan; laporan final `docs/FINALIZATION_REPORT.md`.
- Tes: `ApiWriteActionsTest` (7), `SecurityRegressionTest`,
  `ExportOutletIsolationTest`; suite 414 hijau, 0 risky; QA 3 viewport 9/9.

## [2.13.1] - 2026-12-04

### Perbaikan upload logo & favicon
- Penyebab: aturan `image` menolak file `.ico` (kontradiksi dengan
  `mimes:...ico`), SVG ditolak pasca-hardening, logo >2 MB ditolak,
  dan favicon layout hardcoded sehingga file yang terunggah tak tampil.
- Logo/sekunder: `file|mimes:png,jpg,jpeg,svg,webp` maks 5 MB; SVG
  disanitasi server-side (`App\Support\SvgSanitizer`: buang script,
  handler `on*`, URL javascript:/eksternal, foreignObject).
- Favicon: `file|mimes:png,jpg,jpeg,svg,webp,ico` maks 1 MB;
  layout `/app` memakai `BrandService::faviconUrl()`.
- Form brand menampilkan format & batas ukuran yang diterima.
- Tes `BrandUploadTest` (6): PNG tampil di `/app`, SVG jahat disanitasi,
  favicon SVG tampil di layout, ICO asli diterima, file lama dihapus.

## [2.13.0] - 2026-12-04

### Filament Dihapus Penuh
- Paket composer `filament/*` dihapus (`composer remove` setara +
  hook `filament:upgrade` dibuang): tidak ada lagi kode vendor Filament
  di instalasi. Nol referensi `Filament\` di `app/` dan `tests/`.
- Notifikasi console beralih ke `App\Notifications\OperationalAlert`
  (database-native, payload `title`/`body`/`level`) — tampilan
  `/app/notifications` tidak berubah (membaca kunci generik).
- `TablerFilamentIcons` + helper `heroiconMap`/`filamentSvg` dihapus.
- Fresh install + seed penuh terverifikasi di SQLite terpisah
  (migrate:fresh + db:seed hijau); seeder memakai
  `Schema::disable/enableForeignKeyConstraints` agar lintas driver.
- Berkas staging mati `updatephp/app/Filament/.../ProvidersTable.php`
  (tak direferensikan) dihapus.
- 5 tes risky `SchedulerTest` diperbaiki (`Artisan::call` + asersi nyata,
  0 risky) — upaya sebelumnya via PendingCommand di-revert karena fatal.

## [2.12.0] - 2026-12-04

### Notifikasi & Dead Code
- Penerima notifikasi operasional kini memakai `User::notifyTargets()`
  (owner string + pemegang permission pivot, hanya user aktif) — user
  dengan hak via pivot tidak lagi terlewat; user tanpa hak tidak lagi
  menerima notif modul lain. Berlaku untuk pending payment, stok menular,
  expiry, birthday, reminder, auto-PO, daily report.
- Hapus kode mati: `TablerFilamentIcons` (boot + file) pasca penghapusan
  panel; helper `heroiconMap`/`filamentSvg` di `TablerIcons`; komentar
  "Filament" basi di middleware/controllers/support.
- Tes `NotificationRecipientsTest` (2): pivot vs string vs nonaktif.

### QA
- Skrip browser QA mendukung `QA_VIEWPORT=tablet` (768×1024) + prefix
  screenshot `t-`; sentuhan (`hasTouch`) aktif untuk mobile/tablet.

## [2.11.0] - 2026-12-04

### Keamanan
- Upload SVG ditolak (media library + logo/brand): cegah stored XSS dari
  `/storage`. File SVG lama tetap tampil; hanya upload baru yang diblokir.
- License fail-closed: default `LICENSE_DEV_BYPASS=false`; suite pengujian
  mengaktifkan bypass eksplisit via `phpunit.xml`. Template `.env.example`
  menandai `APP_ENV=production` + `LICENSE_DEV_BYPASS=false` wajib produksi.
- Throttle login: `POST /login` (web) dan `POST /portal/login|register`
  dibatasi 10/menit (sejajar API).
- Reset password anti-enumerasi: email tak terdaftar mendapat respons
  generik yang sama (tanpa `withErrors`) + tes regresi.
- CORS default fail-closed (kosong = tolak lintas-origin); `.env.example`
  mewajibkan origin eksplisit + `SESSION_SECURE_COOKIE` untuk produksi.

### Isolasi Outlet
- API: `reports/stock`, `inventory/forecast`, `supplier-payables` (+bayar),
  `marketplace-orders` kini di-scope ke outlet user; `orders/today|history`
  403 eksplisit untuk `outlet_id` asing (tidak disenyapkan);
  `POST /orders/{id}/split` wajib ability `pos-access`;
  `held-carts/{id}` hapus cek outlet; `byBarcode` (web+API) grup OR
  diperbaiki + produk nonaktif disembunyikan; `categories/update` dan
  `raw-materials/show` tolak lintas outlet.
- Web `/app/*`: helper `authorizeOutlet()` di semua store/update yang
  menerima `outlet_id` (Finance, Supply, Sales, Promo, Ops, Retail stocktake);
  `defaultOutletId()` menggantikan outlet hardcoded (PO cepat, held cart).
- Model tanpa scope kini terproteksi: `HasOutletScope` ditambahkan ke
  Budget, CompanyAsset, BankStatement, Delivery, Roster, SalesTarget,
  TaxInvoice, WriteOff.
- Laporan/export: `AdvancedReportService` menerima `int|array|null`
  (termasuk array kosong = fail-closed); controller export memakai
  `effectiveOutletIds()` (user terbatas tanpa pilihan = outletnya saja);
  filter jurnal laba-rugi/neraca mendukung array; `dailySummary`
  men-scope hutang jatuh tempo; produk pusat tetap terlihat lintas outlet.
- Dashboard/utilitas: `marketplaceOrders` + `installments` (Tillora),
  `salesPayments` + `cashManagement` + `registersList` (SalesData) di-scope;
  grup OR pencarian diperbaiki agar tak lolos dari filter.

### Keuangan
- Split-bill diperbaiki: induk dikurangi (item + total pro-rata diskon
  header/pajak), anak tertaut `parent_order_id` (migrasi baru), jurnal
  penyeimbang `order_split` menjaga ledger netral, tolak item order lain,
  dukung split penuh. Tes `SplitBillTest` (4) + `ApiOutletIsolationTest` (9).

### API (kompatibel mundur)
- `meta.per_page` ditambahkan ke products/customers; `per_page`
  customers di-cap 100 + validasi.
- Aditif: `GET /v1/raw-materials/{id}`, `GET /v1/users/me`.
- N+1: `returns` eager `returnItems.product`; `installments` eager
  `order.outlet,customer`.
- Dokumen: `docs/API.md` § Konvensi diperbarui + catatan v2.11.0 di
  `API_CONTRACT_MOBILE_PARITY.md`.

### UI/Tillora
- Hapus duplikasi Users: `/app/users-roles` → redirect `/app/team/users`,
  view + method + nav diperbarui; hapus `users-roles.blade.php`.
- Dead UI: tombol + modal "Schedule report" (stub) dihapus; link Support
  footer → `/contact`; "Lihat" blog-posts → `/blog/{slug}` publik;
  teks Filament yang salah diperbaiki (role-permissions, blog-posts).
- Brand: footer PDF + layout portal + CTA blog + teks install PWA +
  halaman privacy memakai `BrandService`; chart dashboard mengikuti
  `--app-primary`; copy "Laravel + Filament" diperbarui ke Tillora UI
  (PSEO, marketing, purchase-cta, seeder).

## [2.10.0] - 2026-12-04

### Fitur

- Alur lupa password mandiri (email token, halaman brand, throttle,
  password min 8) + tes; link "Lupa password?" kini fungsional.
- Rating supplier diisolasi per outlet di Tillora (paritas gate Filament).
- Hapus total kode mati Filament: `app/Providers/Filament`,
  `resources/views/vendor/filament-*`, `resources/css/filament`
  (input vite dibuang + rebuild); provider tidak diregistrasi.
- White-label global: nama/warna/logo brand di seluruh chrome Tillora,
  halaman publik, blog, PDF, error pages, login, manifest PWA.
- Audit UI sistematis (`TilloraPageAuditTest`): 3 form `@json` inline
  500 + kolom ambigu sales-overview diperbaiki.

## [2.9.0] - 2026-12-04

### Fitur

- Alur lupa password mandiri (token DB, email identitas brand, throttle,
  password min 8) + halaman login/daftar diperbaiki (tanpa dead link).
- Rating supplier diisolasi per outlet di Tillora (paritas gate Filament).
- Hapus total sumber `app/Filament/*` + views `filament/*`; provider
  dinonaktifkan permanen; tes otorisasi dimigrasi ke gate HTTP Tillora.
- White-label: nama brand di title/header/sidebar/footer/struk/PDF/
  error pages/blog/publik/login + theme-color + logo dinamis + fallback.

## [2.8.0] - 2026-12-04

### Fitur

- White-label global: nama/warna/logo brand di seluruh chrome Tillora,
  halaman publik, blog, PDF, error pages, login, manifest PWA.
- Audit UI sistematis (`TilloraPageAuditTest`): semua rute GET `/app`
  merender, tanpa sisa Filament, tanpa dead link.
- Perbaiki: 3 form `@json` inline error 500, kolom ambigu di sales-overview.

## [2.7.0] - 2026-12-04

### Fitur

- Menu Website disusun ikut alur bisnis (Langkah 1 Fondasi → 2 Homepage →
  3 Konten rutin, bernomor 1–8) di desktop & mobile.
- Empty state CMS memandu (guna modul + 3 langkah pertama + CTA).

## [2.6.0] - 2026-12-04

### Fitur

- Browser QA otomatis (`npm run qa:browser`, `tests/Browser/tillora-qa.js`):
  Chrome headless asli — login, dashboard website, CRUD halaman + RTE,
  pratinjau draf, upload media, brand/site, hapus-bersih, semua menu 200,
  logout; gagal bila ada 1 JS error / request gagal / HTTP ≥400.
- Upload foto produk di Tillora (buat + ubah, file lama dihapus);
  repro test dimigrasi dari Filament ke rute Tillora.
- Normalisasi domain lisensi (www ≡ apex, buang port); staging = domain berbeda.
- Manifest PWA diregenerasi dari brand setiap simpan; subjek email laporan pakai brand.
- Dokumen: `docs/TESTING.md`, `docs/DEPLOYMENT.md`, `docs/FINALIZATION_PROGRESS.md`;
  README menunjuk `/app` + `/login`.

## [2.5.0] - 2026-12-04

### Fitur (finalisasi CMS + white-label, single UI Tillora)

- Panel Filament dinonaktifkan (provider di-unregister; `route:list
  --path=admin` hanya menyisakan 3 redirect kompat).
- Upload foto produk di Tillora (buat + ubah, file lama dihapus);
  repro test dimigrasi ke rute Tillora.

### Fitur (finalisasi CMS + white-label, single UI Tillora)

- Panel Filament dinonaktifkan (provider di-unregister; `route:list
  --path=admin` hanya menyisakan 3 redirect kompat). GET `/admin/*`
  tetap dialihkan ke `/app/*`.
- Dashboard Website (`/app/website`): KPI halaman/artikel/banner/media,
  jalan pintas, checklist brand belum lengkap, status lisensi, pratinjau.
- Homepage builder: gambar hero (upload), CTA primer/sekunder (label+URL),
  dirender di landing; fallback bila kosong.
- Pratinjau draf halaman/artikel (gate view-website, header noindex);
  publik tetap 404 untuk draf; tombol pratinjau gantikan "Lihat".
- Media: multi-upload (≤10), filter tipe, kolom dimensi, ubah alt inline.
- Banner: thumbnail di daftar, datalist picker + pratinjau live di form,
  teks tombol CTA (`cta_text`, migrasi baru).
- RTE lokal tanpa dependensi (bold/italic/judul/daftar/kutipan/link/gambar/
  tabel/source) di form halaman, artikel, blog; sanitasi server tetap.
- Menu CMS dirender dinamis di publik (komponen `x-cms-menu` + fallback
  statis): nav + footer landing, nav + footer halaman/artikel/blog;
  artikel terkait (3, kategori sama).
- Lisensi: normalisasi domain (www ≡ apex, buang port); staging/dev =
  domain berbeda; test ekuivalensi www.
- Brand: manifest PWA diregenerasi dari brand setiap simpan
  (`app:refresh-pwa-manifest`); subjek email laporan pakai brand.

## [2.4.0] - 2026-12-04

### Fitur

- Impor mutasi bank (CSV) di Tillora: deteksi header, validasi baris,
  duplikat dilewati otomatis, ringkasan hasil impor.

## [2.3.0] - 2026-12-04

### Fitur

- Retur penjualan di Tillora: buat (validasi kumulatif anti-refund
  ganda), selesaikan (stok kembali + mutasi + jurnal), hapus pending —
  paritas penuh API.
- Retur supplier di Tillora + halaman daftar baru (`/app/supplier-returns`):
  buat, terima (stok berkurang + hutang terkoreksi), hapus draft.
- Peta redirect `/admin/*` +2 slug (returs, supplier-returns).

## [2.2.0] - 2026-12-04

### Fitur

- Write-off di Tillora (`/app/supply/writeoffs/baru`): paritas Filament —
  kurangi stok, mutasi adjustment, akun + jurnal beban otomatis terposting.
- Peta redirect `/admin/*` +1 slug (write-offs).

## [2.1.0] - 2026-12-04

### Fitur

- Alur PO di Tillora: ubah draft, pesan (draft→ordered), terima
  (ordered→received + jurnal otomatis via event model), batalkan,
  hapus draft — langsung dari daftar PO.
- Transfer stok di Tillora (`/app/supply/transfers/*`): draft → kirim →
  terima (mutasi keluar/masuk per outlet) / batalkan / hapus draft.
- Notifikasi: tandai satu/semuanya dibaca dari halaman.
- Daftar harga: tombol Ubah per baris menuju product-edit.

## [2.0.0] - 2026-12-04

### Fitur

- CRUD Finance penuh di Tillora (`/app/finance/*`): akun (guard
  anak/jurnal/terkunci), jurnal berimbang (draft→posting→void),
  biaya (auto-post jurnal), anggaran (unik per outlet+tahun+bulan),
  kurs (unik per mata uang+tanggal), aset (kode otomatis + depresiasi),
  deposit (saldo pelanggan terkoreksi), cicilan (header + jadwal).
- CRUD Supply di Tillora (`/app/supply/*`): PR (draft→diajukan),
  kontrak, rating (rata-rata otomatis), konsinyasi, bahan baku,
  assembly (header + bahan), bin (guard produk), serial/IMEI,
  konversi satuan.
- CRUD Promo/Loyalitas di Tillora (`/app/promo/*`): template diskon
  (termasuk BOGO & happy hour), harga grosir, kupon (guard terpakai),
  bundling (header + isi + estimasi hemat), varian (SKU otomatis),
  tier (guard pelanggan), reward.
- CRUD Operasional di Tillora (`/app/ops/*`): absensi, provider
  (kunci terenkripsi), outlet (nonaktif bila terpakai, bukan hapus),
  grup pelanggan (guard pelanggan); karyawan → Teams.
- Peta redirect `/admin/*` dilengkapi 25 slug baru; badge status aset
  & tipe kupon di daftar diperbaiki mengikuti enum DB.

## [1.9.0] - 2026-12-04

### Fitur

- Konsolidasi routing satu UI Tillora: semua halaman GET `/admin/*`
  dialihkan ke padanan `/app/*` (produk, penjualan, pelanggan, supplier,
  PO, master data, tim, CMS, lisensi); `/admin/login` → `/login`;
  login/logout default ke `/app`; tambah `POST /logout` Tillora.
- URL lama tetap hidup sebagai redirect kompatibel: struk
  `/admin/orders/{id}/receipt` → `/app/orders/{id}/receipt`,
  `/admin/image-progress` → `/app/image-progress`.
- Seluruh tombol "Tambah/Buat" di halaman `/app` kini menunjuk target
  Tillora (tidak ada lagi link `/admin/*/create` di UI); topbar,
  nav desktop/mobile, dan halaman marketing/pos/pseo memakai `/login`.

### Hapus

- Pengecualian `?panel=1` dihapus — tidak ada lagi jalan membuka panel
  Filament. Aksi non-GET (logout, unduh) tetap lolos agar tidak rusak.

## [1.8.0] - 2026-12-04

### Fitur

- Pelanggan & supplier kelola penuh di Tillora: ubah + hapus (dengan
  proteksi relasi), tambah supplier, tombol Ubah di halaman detail.
- Navigasi desktop & mobile disaring per role; link Filament dilabeli
  "Master Data (lengkap)" agar tidak dikira UI baru.

## [1.7.0] - 2026-12-04

### Fitur

- Edit produk di Tillora (`/app/product-edit`, tombol Ubah di detail produk):
  nama, SKU, barcode, kategori, brand, satuan, harga, min/max stok, status.
  Stok sengaja tidak bisa diubah langsung (lewat penyesuaian stok agar
  tercatat di mutasi). Gate `edit-inventori`.

## [1.6.0] - 2026-12-04

### Fitur

- Master data di Tillora (`/app/master/*`): kategori, brand, satuan,
  metode pembayaran — buat/ubah/hapus dengan validasi, slug otomatis,
  dan proteksi hapus bila masih dipakai produk/transaksi.
- Menu "Master data" di navigasi Katalog (desktop & mobile).

## [1.5.0] - 2026-12-04

### Fitur

- Satu UI Tillora dibedakan per role: gate halaman `/app/*` via
  `pagePermissions`, gate aksi simpan, navigasi desktop & mobile disaring
  per permission (termasuk Panel Admin & link laporan bersyarat).
- `HasRoles::hasAny/hasAllPermissions` menghormati superadmin/owner.

## [1.4.0] - 2026-12-04

### Fitur

- Kelola pengguna & hak akses role dari UI Tillora (`/app/team/users`,
  `/app/team/roles`): tambah/ubah/nonaktif/hapus pengguna, assign role +
  outlet, matriks permission per role dengan pengaman (tak bisa hapus/
  nonaktifkan diri sendiri & owner terakhir; hak `*` owner tak bisa dicabut).
- Hak manager diselaraskan: lihat/buat/edit konten (tanpa hapus/brand/lisensi).
- Link Panel Admin + Website di navigasi desktop & mobile.

## [1.3.0] - 2026-12-04

### Fitur

- Seluruh kelola Website & Brand tersedia di UI Tillora (`/app/website/*`):
  Identitas brand, Pengaturan website + Konten landing, Halaman, Artikel +
  Kategori, Banner, Menu navigasi + item, Pustaka media, Status lisensi.
  Otorisasi sama dengan panel Filament (permission website/brand/license).
- Menu topbar & mobile **Website** (+ tombol Panel Admin tetap ada).
- Samakan hak manager: lihat/buat/edit konten (tanpa hapus/brand/lisensi).

## [1.2.0] - 2026-12-04

### Fitur

- Landing page bisa diubah via CMS (tanpa page builder): badge/judul/
  sub-judul/tagline hero, saklar tampil section (statistik, testimoni,
  liputan media, FAQ, harga), dan 4 angka statistik. Judul mendukung
  `<br>`/`<span>` yang disanitasi (`HtmlSanitizer::cleanInline`).
- 5 test landing baru; total suite 227 test.

## [1.1.0] - 2026-12-04

Modul CMS White Label terintegrasi: 1 lisensi = 1 domain = 1 instalasi =
1 brand = banyak outlet. Bukan SaaS, bukan multi-tenant.

### Fitur

- Identitas brand global (nama, badan hukum, logo, favicon, 3 warna,
  kontak, WA, alamat, medsos) via **Website & Brand → Identitas Brand**,
  plus checklist kelengkapan buyer.
- CMS website opsional (bisa dimatikan tanpa mengganggu POS): halaman,
  kategori artikel, artikel, banner, menu navigasi, pustaka media —
  publik di `/halaman/{slug}` dan `/artikel/{slug}` + `sitemap-cms.xml`.
- Pustaka media: validasi tipe/ukuran, pratinjau, folder, hapus aman
  (ditolak bila dirujuk konten published/brand), downscale otomatis.
- API publik `GET /api/v1/brand` untuk branding aplikasi Flutter
  (cache lokal, offline-first, tanpa secret).
- Halaman admin Status Lisensi (payload, heartbeat, nonaktifkan +
  audit log); aktivasi tercatat di audit log.
- Nomor WhatsApp & email kontak terpusat (satu sumber untuk semua halaman).
- Permission baru `website` / `brand-manage` / `license-manage`
  (seeder non-destruktif `CmsPermissionSeeder`).
- 24 test baru (brand, CMS, API brand, aturan lisensi); total 221 test.

### Keamanan

- Gate lisensi paripurna: `RequirePair` kini global + prioritas di atas
  auth — instalasi belum pairing diarahkan ke `/__pair` walau belum login,
  termasuk seluruh rute panel admin (sebelumnya `/admin/*` lolos).
- API tanpa lisensi tetap JSON 403 `LICENSE_REQUIRED`; webhook dikecualikan.
- `LicenseClient::verify()` fail-closed: lock yang dihapus heartbeat /
  revokasi langsung berlaku pada request yang sama.
- Otorisasi CMS & brand via permission (kasir/gudang tidak punya akses).

### Dokumen

- `docs/CMS_WHITE_LABEL_AUDIT.md`, `CMS_WHITE_LABEL_ARCHITECTURE.md`,
  `CMS_WHITE_LABEL_USER_GUIDE.md`, `LICENSE_BUSINESS_RULES.md`,
  `FLUTTER_BRANDING.md`; `docs/API.md` + `DEPLOYMENT.md` (§13.5, §14) diperbarui.

## [1.0.0] - 2026-11-29

Rilis pertama yang dikemas untuk distribusi komersial (source code / whitelabel),
self-hosted per domain dengan License v3.

### Fitur

- POS kasir web: katalog, barcode, keranjang, tahan transaksi, pembayaran,
  kembalian, struk, dan mode offline (service worker + antrean sync).
- Multi-outlet dengan scope data per outlet.
- Inventori: stok, mutasi, stock opname, transfer antar outlet, alert stok minimum.
- Pembelian: purchase order, penerimaan, hutang supplier, auto-PO terjadwal.
- Akuntansi: jurnal, laba rugi, neraca, tutup hari, buku besar.
- CRM & loyalitas: pelanggan, grup, poin, tier, reward, deposit.
- Laporan penjualan, stok, keuangan, komisi, pembatalan, piutang.
- Panel admin Filament + dashboard retail `/app`.
- API v1 untuk aplikasi kasir Flutter (auth, produk, order, shift, laporan).
- PWA: manifest, service worker, prompt install, banner offline, toast update.
- 17 command artisan dan 14 job terjadwal (backup, reminder, expiry, SEO).

### Keamanan

- License v3: payload RSA-signed, lock AES-256-GCM per domain, heartbeat 24 jam,
  grace 7 hari.
- Gate lisensi untuk web **dan** API; webhook pembayaran tetap diizinkan agar
  status pembayaran tidak menggantung.
- CSRF aktif untuk checkout POS; endpoint AJAX POS wajib login + throttle.
- Demo account otomatis nonaktif di produksi (`pos:disable-demo-accounts`).

### Perbaikan

- Donut chart tidak lagi lonjong: canvas dikunci rasio 1:1 (dashboard & laporan).
- Grafik "Top 10 Produk" tidak lagi memakai wadah donut.
- Tes kedaluwarsa diperbaiki; suite menjadi 191 test / 636 assertion, semua lulus.
- PWA dapat dipasang dari dashboard `/app` (manifest + meta iOS + theme-color).
- Nginx: `no-cache` untuk `/sw.js` dan `/manifest.json`, immutable untuk `/build/`.
- CSS dashboard memakai `?v=<mtime>` sehingga perubahan tampilan langsung terlihat.

### Operasional

- `php artisan license:status` untuk cek domain, masa aktif, heartbeat, sisa grace.
- `DEPLOYMENT.md` bagian 13: prosedur update, rollback, dan khusus PWA.
- `VERSION` + `CHANGELOG.md` sebagai acuan rilis.
