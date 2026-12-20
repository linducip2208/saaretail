# TEST EVIDENCE - SAAS CORE v2.37.0

Tanggal: 2026-12-19
Environment: Windows, PHP 8.3, Laravel 13, SQLite `:memory:` central + file sqlite per tenant
(`SaasTestCase`), DomPDF, SimpleXlsxService. Semua angka di bawah adalah hasil eksekusi nyata.

## 1. Ringkasan eksekusi

| Suite | Perintah | Hasil |
|---|---|---|
| Product Tenant | `php artisan test --compact tests/Feature/Saas/ProductTenantTest.php` | **6 passed / 0 failed / 48 assertions** |
| Event, Reporting, Payment, Webhook | `php artisan test --compact tests/Feature/Saas/EventReportingTest.php` | **6 passed / 0 failed / 114 assertions** |
| Full regression suite v2.30.0 | `php artisan test --compact` | **566 passed / 0 failed / 2882 assertions** (265.661 ms) |
| Full regression suite v2.31.0 | `php artisan test --compact` | **575 passed / 0 failed / 3238 assertions** |
| Full regression suite v2.32.0 | `php artisan test --compact` | **581 passed / 0 failed / 3394 assertions** (durasi 476.741 ms) |
| Full regression suite v2.33.0 | `php artisan test --compact` | **585 passed / 0 failed / 3462 assertions** (durasi 543.839 ms) |
| Full regression suite v2.34.0 | `php artisan test --compact` | **590 passed / 0 failed / 3589 assertions** |
| Full regression suite v2.35.0 | `php artisan test --compact` | **594 passed / 0 failed / 3718 assertions** |
| Full regression suite v2.36.0 | `php artisan test --compact` | **595 passed / 0 failed / 3770 assertions** |
| Full regression suite v2.36.1 | `php artisan test --compact` | **596 passed / 0 failed / 3777 assertions** |
| Full regression suite v2.37.0 | `php artisan test --compact` | **598 passed / 0 failed / 3796 assertions** |
| Full regression suite v2.50.0 | `php artisan test --compact tests/Feature` | **635 passed / 0 failed / 6353 assertions** |
| Full regression suite v2.51.0 | `php artisan test --compact tests/Feature` | **636 passed / 0 failed / 6531 assertions** |

Tidak ada test yang dinonaktifkan, dilewati, atau dihapus untuk memperoleh hasil hijau.
Baseline sebelumnya 554 passed / 2719 assertions; total penambahan 12 test / 163 assertions
(durasi full suite bervariasi tergantung mesin).

## 2. Cakupan `ProductTenantTest`

1. `test_company_provisioning_registers_legacy_retail_product_tenant` â€” company provisioning
   mendaftarkan Product Tenant POS Retail legacy (database sama, flag
   `legacy_shared_company_db`, status active, health ok, idempoten).
2. `test_second_product_gets_its_own_isolated_database` â€” produk kedua (POS RestO dengan
   adapter migrasi uji) mendapat database terisolasi `pt_*`, tabel produk dibuat di DB
   product tenant, DB retail company tetap utuh/terpisah, health check ulang OK, create ulang
   idempoten (tidak membuat duplikat).
3. `test_unavailable_product_adapter_fails_safely_without_fake_schema` â€” adapter produk yang
   belum tersedia ditolak `ValidationException`, tidak ada Product Tenant/skema palsu.
4. `test_superadmin_product_tenant_pages_and_actions` â€” halaman `/saas/product-tenants`,
   detail (provisioning history, migration status), suspend/reactivate/health/retry + audit.
5. `test_company_workspace_and_core_api_expose_product_tenants` â€” workspace company
   menampilkan Product Tenant; API Core `GET /api/core/v1/product-tenants`; provisioning
   produk belum entitled ditolak 403 `PRODUCT_NOT_ENTITLED`.
6. `test_product_tenant_rbac_requires_tenants_manage` â€” role viewer tanpa permission
   `tenants.manage` mendapat 403.

## 3. Cakupan `EventReportingTest`

1. `test_event_ingest_idempotent_signed_and_consolidated_report` â€” signature salah 401;
   event sale/expense/payment masuk 202; duplikat `event_id` idempoten (1 inbox, 1 entry per
   tipe); event USD tidak dijumlah ke IDR; laporan konsolidasi IDR menghitung gross, discount,
   net sales, COGS, gross profit, opex, net profit, cash, status complete + reconciled.
2. `test_consolidated_report_marks_missing_product_as_incomplete_not_zero` â€” Product Tenant
   kedua tanpa event membuat laporan `partial`, total `null` (bukan nol), baris produk
   `missing: [no_events]`.
3. `test_company_webhook_delivery_signature_retry_dead_letter_and_replay` â€” pengiriman
   webhook company dengan `X-Core-Signature` HMAC-SHA256 raw body terverifikasi; gagal 3x â†’
   `dead_letter`; replay â†’ `pending` â†’ sukses `delivered`.
4. `test_company_workspace_webhook_and_api_key_management` â€” tambah webhook (secret
   terenkripsi, event filter), buat API key (`sk_live_...`, disimpan hash SHA-256, plaintext
   hanya sekali), revoke key; cross-company key/webhook lain 404 dan tidak berubah.
5. `test_platform_and_company_report_center_exports` â€” 18 laporan platform + 10 laporan
   company merender; CSV melindungi formula injection (`'=HYPERLINK`), XLSX valid, PDF
   diawali `%PDF`; angka laporan (gross/net/COGS/opex/net profit) tampil konsisten;
   isolasi company B tidak melihat entry company A (`no_data`).
6. `test_payment_webhook_currency_and_replay_protection` â€” webhook HMAC valid tetapi currency
   berbeda dari invoice ditolak 422 dan invoice tetap pending; pembayaran IDR valid menandai
   paid; replay callback identik mengembalikan `duplicate: true` tanpa menambah payment/event.

## 4. Pemeriksaan statis & smoke

- `php -l` untuk seluruh file baru/berubah (controller, service, model, job, command,
  migration, test): tidak ada syntax error.
- `php artisan view:cache` dijalankan pada audit akhir.
- `node --check public/sw.js` tidak berubah pada rilis ini (tidak ada perubahan SW).
- Full suite dijalankan ulang setelah perbaikan terakhir sebelum commit.

## 4b. Hasil v2.31.0 (Product Blueprints, CMS besar, White-Label)

| Suite | Perintah | Hasil |
|---|---|---|
| Product Blueprint | `php artisan test --compact tests/Feature/Saas/ProductBlueprintTest.php` | **4 passed / 0 failed / ~104 assertions** |
| CMS besar | `php artisan test --compact tests/Feature/Saas/CmsPlatformTest.php` | **3 passed / 0 failed / ~160 assertions** |
| White-Label | `php artisan test --compact tests/Feature/Saas/WhiteLabelPlatformTest.php` | **2 passed / 0 failed / ~90 assertions** |
| Gabungan test baru | ketiga file di atas | **9 passed / 0 failed / 356 assertions** |
| Full regression suite | `php artisan test --compact` | **575 passed / 0 failed / 3238 assertions** (durasi 253.954 ms) |

Cakupan v2.31.0:
- Blueprint 5 produk: seluruh fitur wajib sesuai daftar Retail/RestO/Bengkel/Laundry/Apotek
  ada di katalog; seed idempoten; seluruh event contract produk terdaftar di event bus;
  aturan evidence `verified` wajib bukti; RBAC `products.view/manage`; snapshot readiness.
- Workspace + API Core blueprint; produk belum entitled 403; aktivasi 4 produk lain;
  event domain-specific lintas 5 produk masuk laporan konsolidasi (complete, total benar).
- CMS: CRUD halaman/kategori/posts/FAQ/testimonial/menu/item/media/settings/banner/leads;
  sanitasi XSS (`<script>`, `onerror`, `javascript:` hilang); slug unik; menu parent satu
  menu; URL javascript ditolak; public API filter/visibilitas/views/sitemap/settings
  allowlist; CSV formula injection dilindungi; RBAC 403.
- White-label: CRUD reseller lengkap + token; verifikasi domain TXT gagal/sukses; branding
  publik by code/domain; well-known endpoint; domain invalid ditolak; fallback reseller ->
  override tenant; cross-company isolation; non-manager 403; branding di invoice PDF dan
  report PDF; route PDF valid `%PDF`.

Tidak ada test yang dinonaktifkan/dilewati. Tetap BLOCKED (tidak diklaim lulus): provisioning
end-to-end POS eksternal (migration bundle repo belum di-mount), `implementation_score`
fitur aplikasi eksternal (butuh bukti repo), browser QA visual halaman baru, webhook live,
restore MySQL produksi, load test.

## 4c. Hasil v2.32.0 (Isolasi Media, Company Profile, Branch Scope, API Core Lanjutan)

| Suite | Perintah | Hasil |
|---|---|---|
| Test baru media + company/API | `php artisan test --compact tests/Feature/Saas/ProductMediaIsolationTest.php tests/Feature/Saas/CompanyProfileAndApiTest.php` | **6 passed / 0 failed / 126 assertions** |
| Full regression suite | `php artisan test --compact` | **581 passed / 0 failed / 3394 assertions** (durasi 476.741 ms) |

Cakupan baru:
- `ProductMediaIsolationTest`: folder `pt/{productTenantSlug}/products` per produk (bengkel ≠
  laundry), path tenant/produk lain tidak bisa diakses/dihapus/ditampilkan (`image_url` null),
  model `Product`/`ProductVariant` menolak simpan path asing, legacy POS Retail tetap
  `t/{company}`, command `saas:products:isolate-media` menyalin 2 media legacy ke scope dan
  menghitung 1 path asing `foreign`, idempoten (`migrated:0` di run kedua), file global lama
  tidak dihapus.
- `CompanyProfileAndApiTest`: profi legal/tax/alamat/billing/timezone via admin + workspace +
  audit; non-manager 403; tambah cabang dengan alamat/lokasi/timezone; laporan kasir hanya
  outlet assigned (100000 muncul, 200000 tidak muncul), outlet lain HTML/CSV 403; 6 laporan
  tambahan lulus; owner melihat keduanya + filter outlet 2; CSV/XLSX/PDF lulus; API Core
  subscription/branches/users/reports/financial summary; API key hash: valid 200 + last_used,
  tanpa key 401, tenant mismatch 403, revoked 401.

BLOCKED tetap: aplikasi POS eksternal (repo migration bundle belum di-mount), audit ulang
`posretail` (rate limit GitHub), `ciptacms` belum diverifikasi, `laundrypro` private, live
payment sandbox, restore MySQL produksi, load test, browser QA visual halaman baru.

## 4d. Hasil v2.33.0 (White-Label Runtime, Lokasi/Histori, RBAC Industri)

| Suite | Perintah | Hasil |
|---|---|---|
| Test baru lokasi/histori/RBAC + white-label runtime | `php artisan test --compact tests/Feature/Saas/LocationHistoryAndRbacTest.php tests/Feature/Saas/WhiteLabelPlatformTest.php` | **6 passed / 0 failed / 148 assertions** |
| Full regression suite v2.33.0 | `php artisan test --compact` | **585 passed / 0 failed / 3462 assertions** (durasi 543.839 ms) |

Cakupan:
- White-label runtime: host custom domain terverifikasi me-resolve tenant + DB; halaman
  `/login` menampilkan nama/logo/warna brand tenant; `BrandService` (chrome UI + API brand)
  memakai brand white-label; `toApiArray` menyertakan `white_label_source`.
- Lokasi/histori: gudang/area kerja per outlet via workspace + API `/warehouses`; order,
  purchase order, dan subscription invoice menyimpan snapshot alamat/identitas company dan
  tidak berubah setelah alamat cabang/company diubah.
- RBAC industri: 11 role tenant (total 16 dengan role dasar) dengan mapping permission
  teruji (pharmacist/cashier/mechanic dll), otomatis ada saat provisioning, command
  `saas:rbac:seed-industry` idempoten, admin `/saas/rbac`, API Core `/rbac/roles`.
- BLOCKED tetap: aplikasi POS eksternal (migration bundle belum di-mount), audit ulang
  `posretail`/verifikasi `ciptacms`/`laundrypro` private, browser QA visual halaman baru,
  load test/APM, export async, restore MySQL produksi/off-site, live payment sandbox,
  Flutter runtime/device test.

## 4e. Hasil v2.34.0 (Report Center Engine + Inventory Ledger)

| Suite | Perintah | Hasil |
|---|---|---|
| Report Engine + Inventory | `php artisan test --compact tests/Feature/Saas/ReportEngineTest.php tests/Feature/Saas/InventoryArchitectureTest.php` | **5 passed / 0 failed / 115 assertions** |
| Event/Reporting/Report Center regresi | `php artisan test --compact tests/Feature/Saas/EventReportingTest.php` | **6 passed / 0 failed / 132 assertions** |
| Full regression suite v2.34.0 | `php artisan test --compact` | **590 passed / 0 failed / 3589 assertions** |

Cakupan:
- Katalog laporan: API Core `GET /api/core/v1/reports/catalog` mengembalikan >60 definisi;
  scope platform/company/product, 12 inventory `available`, 30 produk POS `planned`, halaman
  `/saas/reports` & `/app/workspace/reports` menampilkan katalog per kategori.
- Report Engine: generate laporan mencatat `report_runs` + audit `report.generated`;
  scope outlet/filter server-side; export CSV/XLSX/PDF async (job queue sync di test)
  menyimpan file privat, progress 100%, row_count, BOM CSV, download berotorisasi;
  company B mendapat 404 untuk export company A; scheduler `saas:reports:run-scheduled`
  membuat export + next_run_at + audit `report.schedule_run`; export platform admin lulus.
- Inventory: ledger `stock_balances`/`stock_movements` + `InventoryService` (in/out FEFO,
  batch/expired, saldo gudang), transfer workflow lengkap + selisih; 12 laporan inventory
  dirender; rekonsiliasi qty 120 = saldo `StockBalance` = `companyStock`, nilai valuasi
  1.800.000 (120 × 15.000) pada 2 baris outlet; laporan stock_balance/movement/transfer/
  expired/batch menampilkan data sumber; report engine menolak produk `planned`.
- Perbaikan yang ditemukan saat full-run: katalog `report_definitions` unik `(scope,
  report_key)` (platform & company sama-sama punya key `reconciliation`), `ReportCatalogService
  ::definition($key, $scope)`; 500 `/saas/reports/reconciliation` hilang dan full suite hijau.

## 4f. Hasil v2.35.0 (Plan per Aplikasi/Cabang + MySQL 8.4)

| Suite | Perintah | Hasil |
|---|---|---|
| Plan per aplikasi/cabang | `php artisan test --compact tests/Feature/Saas/TenantPlanBillingTest.php` | **4 passed / 0 failed / 129 assertions** |
| Regresi existing (subscription/billing/usage/core) | `php artisan test --compact tests/Feature/Saas/AdvancedPlatformTest.php tests/Feature/Saas/CommercialOpsTest.php tests/Feature/Saas/UsageEntitlementTest.php tests/Feature/Saas/SubscriptionBillingTest.php tests/Feature/Saas/CorePlatformTest.php` | **54 passed / 0 failed / 409 assertions** |
| Full regression suite v2.35.0 | `php artisan test --compact` | **594 passed / 0 failed / 3718 assertions** |

Cakupan:
- Katalog 15 plan default (5 aplikasi × 3 paket; harga & outlet tambahan berbeda tiap
  aplikasi) + admin `/saas/product-plans` (create/update/toggle, duplicate slug ditolak per
  aplikasi) + API Core `/product-plans`.
- Quote: Retail Starter 2 outlet = Rp148.000 (99.000 + 49.000), RestO Starter 2 outlet =
  Rp208.000 (149.000 + 59.000); subscribe 2 aplikasi = 2 `product_subscriptions`; Retail
  aktif + invoice `product_subscription` dengan line item `app_base` + `branch_seat`;
  RestO trial tanpa invoice.
- Branch seat: outlet ke-2 di luar included berbayar (`unit_price` 59.000), tambah/lepas
  seat + rebalance; sync outlet idempoten; outlet tidak valid ditolak 422.
- Isolasi: `X-Product` + `X-Branch-Id` di luar seat → 403 `BRANCH_NOT_ENTITLED`; kasir
  ditolak 403 `FORBIDDEN`; tenant lain mendapat daftar langganan kosong.
- Web workspace `/app/workspace/plans` (render katalog, quote, subscribe, tambah/lepas
  cabang, sync, ganti plan) + downgrade guard 422 + upgrade pro dengan kredit prorasi +
  cancel menonaktifkan entitlement + lifecycle `saas:billing-cycle` (trial expired,
  recurring invoice `product_renewal` Rp139.000 + item app_base).
- MySQL 8.4.9 live: `saas:migrate-central` menerapkan 12 migration central pending;
  `saas:tenant-migrate` menerapkan 6 migration tenant baru per tenant (`toko_demo`,
  `asap_uji`) + pre-backup `.sql.gz.enc`; seed 15 `product_plans` + 76
  `report_definitions`; `saas:health` DB OK; `saas:launch-check` fail=0 warn=3 (mail log,
  webhook secret kosong, Midtrans kosong).

## 4g. Hasil v2.36.0 (Scheduled Change, Quota/Overage, Laporan Plan, MySQL)

| Suite | Perintah | Hasil |
|---|---|---|
| Plan per aplikasi/cabang + governance | `php artisan test --compact tests/Feature/Saas/TenantPlanBillingTest.php` | **5 passed / 0 failed / 178 assertions** |
| Full regression suite v2.36.0 | `php artisan test --compact` | **595 passed / 0 failed / 3770 assertions** |

Cakupan tambahan v2.36.0:
- Jadwal ganti plan aplikasi (API POST/DELETE schedule, web form + batal, `saas:billing-cycle`
  menerapkan setelah `scheduled_at` lewat → sub baru pro quarterly, audit; sebelum jatuh
  tempo belum diterapkan).
- Quota API `GET /subscription/products/{product}/usage`: 2.400/3.000 → `soft` 80%;
  3.200/3.000 → `hard`, `overage_units` 200, estimasi overage 140.000 (200×700); setelah
  upgrade ke Pro limit 15.000 → `ok`; ditampilkan di workspace.
- Laporan platform `plan_adoption`, `plan_quota_pressure` (status `hard` sebelum upgrade,
  data transaksi 3.200/15.000 setelah), `mrr_by_plan`; halaman `/saas/reports/{key}` 200;
  katalog API memuat scope platform.
- MySQL: `000013` applied (24 migration central); 15 plan + 79 report definitions; seed
  overage fields; `saas:launch-check` mengecek 24 migration central + 2 tenant DB (fail=0
  warn=3); backup `.sql.gz.enc` baru 2026-12-19 00:00 diverifikasi decrypt+gunzip: 107 tabel,
  ada `stock_balances` & `warehouses` (restore import nyata belum).

## 4h. Hasil v2.36.1 (Backfill Entitlement & Finalization Docs)

| Suite | Perintah | Hasil |
|---|---|---|
| Backfill entitlement + RBAC tenant | `php artisan test --compact tests/Feature/Saas/BackfillProductEntitlementTest.php tests/Feature/Saas/LocationHistoryAndRbacTest.php` | **4 passed / 0 failed / 66 assertions** |
| Full regression suite v2.36.1 | `php artisan test --compact` | **596 passed / 0 failed / 3777 assertions** (durasi 587.660 ms) |

Cakupan v2.36.1: `saas:product-tenants:backfill` kini juga memberi entitlement POS Retail
untuk tenant lama (gagal-before → `hasProduct` false, setelah command → `product_tenants`
active + `tenant_product_entitlements` enabled source trial); backfill MySQL live
`SaasSeeder` (13 produk, 12 role admin platform, 56 permission), 2 product tenant, 2
entitlement, `saas:rbac:seed-industry` (16 role & 238 mapping permission per tenant DB);
trial `toko_demo` diperpanjang ke 2027-01-02 sehingga 402 `SUBSCRIPTION_INACTIVE` hilang;
restore drill MySQL import nyata gagal 1044 akses `CREATE DATABASE` (BLOCKED root); dokumen
`MASTER_FINALIZATION_100.md` + 10 dokumen finalisasi ditambahkan.

## 4i. Hasil v2.37.0 (Admin Finalization Readiness + Audit DB)

| Suite | Perintah | Hasil |
|---|---|---|
| Readiness admin | `php artisan test --compact tests/Feature/Saas/FinalizationReadinessTest.php` | **2 passed / 0 failed / 19 assertions** |
| Full regression suite v2.37.0 | `php artisan test --compact` | **598 passed / 0 failed / 3796 assertions** (durasi 608.196 ms) |

Cakupan v2.37.0: `/saas/readiness` + JSON menampilkan checks live, status tenant, skor 28
fitur aktual (maks < 100) dan blocker B-01..B-10; permission `monitoring.view` (customer 403);
audit database MySQL lengkap + backfill 13 versi produk, 5 domain blueprint, 154 feature
blueprint, mapping `outlet_products` pos-retail untuk 2 outlet tenant lama.

## 5. Yang TIDAK diuji / BLOCKED (jujur)

- Provisioning end-to-end POS RestO/Bengkel/Laundry/Apotek dengan migrasi repo asli: BLOCKED
  (bundle migrasi produk belum tersedia di host).
- Webhook sandbox live Midtrans / payment gateway produksi: BLOCKED (tanpa kredensial).
- Restore MySQL produksi, load test konkuren, QA runtime Flutter/device: BLOCKED.
- Browser QA visual untuk halaman Product Tenant/Report Center baru belum dijalankan pada
  rilis ini (feature test render + aksi lulus; QA browser sebelumnya mencakup Product
  Management).



