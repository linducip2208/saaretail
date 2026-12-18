# TEST EVIDENCE — SAAS CORE v2.30.0

Tanggal: 2026-12-18
Environment: Windows, PHP 8.3, Laravel 13, SQLite `:memory:` central + file sqlite per tenant
(`SaasTestCase`), DomPDF, SimpleXlsxService. Semua angka di bawah adalah hasil eksekusi nyata.

## 1. Ringkasan eksekusi

| Suite | Perintah | Hasil |
|---|---|---|
| Product Tenant | `php artisan test --compact tests/Feature/Saas/ProductTenantTest.php` | **6 passed / 0 failed / 48 assertions** |
| Event, Reporting, Payment, Webhook | `php artisan test --compact tests/Feature/Saas/EventReportingTest.php` | **6 passed / 0 failed / 114 assertions** |
| Full regression suite | `php artisan test --compact` | **566 passed / 0 failed / 2882 assertions** (265.661 ms) |

Tidak ada test yang dinonaktifkan, dilewati, atau dihapus untuk memperoleh hasil hijau.
Baseline sebelumnya 554 passed / 2719 assertions; total penambahan 12 test / 163 assertions
(durasi full suite bervariasi tergantung mesin).

## 2. Cakupan `ProductTenantTest`

1. `test_company_provisioning_registers_legacy_retail_product_tenant` — company provisioning
   mendaftarkan Product Tenant POS Retail legacy (database sama, flag
   `legacy_shared_company_db`, status active, health ok, idempoten).
2. `test_second_product_gets_its_own_isolated_database` — produk kedua (POS RestO dengan
   adapter migrasi uji) mendapat database terisolasi `pt_*`, tabel produk dibuat di DB
   product tenant, DB retail company tetap utuh/terpisah, health check ulang OK, create ulang
   idempoten (tidak membuat duplikat).
3. `test_unavailable_product_adapter_fails_safely_without_fake_schema` — adapter produk yang
   belum tersedia ditolak `ValidationException`, tidak ada Product Tenant/skema palsu.
4. `test_superadmin_product_tenant_pages_and_actions` — halaman `/saas/product-tenants`,
   detail (provisioning history, migration status), suspend/reactivate/health/retry + audit.
5. `test_company_workspace_and_core_api_expose_product_tenants` — workspace company
   menampilkan Product Tenant; API Core `GET /api/core/v1/product-tenants`; provisioning
   produk belum entitled ditolak 403 `PRODUCT_NOT_ENTITLED`.
6. `test_product_tenant_rbac_requires_tenants_manage` — role viewer tanpa permission
   `tenants.manage` mendapat 403.

## 3. Cakupan `EventReportingTest`

1. `test_event_ingest_idempotent_signed_and_consolidated_report` — signature salah 401;
   event sale/expense/payment masuk 202; duplikat `event_id` idempoten (1 inbox, 1 entry per
   tipe); event USD tidak dijumlah ke IDR; laporan konsolidasi IDR menghitung gross, discount,
   net sales, COGS, gross profit, opex, net profit, cash, status complete + reconciled.
2. `test_consolidated_report_marks_missing_product_as_incomplete_not_zero` — Product Tenant
   kedua tanpa event membuat laporan `partial`, total `null` (bukan nol), baris produk
   `missing: [no_events]`.
3. `test_company_webhook_delivery_signature_retry_dead_letter_and_replay` — pengiriman
   webhook company dengan `X-Core-Signature` HMAC-SHA256 raw body terverifikasi; gagal 3x →
   `dead_letter`; replay → `pending` → sukses `delivered`.
4. `test_company_workspace_webhook_and_api_key_management` — tambah webhook (secret
   terenkripsi, event filter), buat API key (`sk_live_...`, disimpan hash SHA-256, plaintext
   hanya sekali), revoke key; cross-company key/webhook lain 404 dan tidak berubah.
5. `test_platform_and_company_report_center_exports` — 18 laporan platform + 10 laporan
   company merender; CSV melindungi formula injection (`'=HYPERLINK`), XLSX valid, PDF
   diawali `%PDF`; angka laporan (gross/net/COGS/opex/net profit) tampil konsisten;
   isolasi company B tidak melihat entry company A (`no_data`).
6. `test_payment_webhook_currency_and_replay_protection` — webhook HMAC valid tetapi currency
   berbeda dari invoice ditolak 422 dan invoice tetap pending; pembayaran IDR valid menandai
   paid; replay callback identik mengembalikan `duplicate: true` tanpa menambah payment/event.

## 4. Pemeriksaan statis & smoke

- `php -l` untuk seluruh file baru/berubah (controller, service, model, job, command,
  migration, test): tidak ada syntax error.
- `php artisan view:cache` dijalankan pada audit akhir.
- `node --check public/sw.js` tidak berubah pada rilis ini (tidak ada perubahan SW).
- Full suite dijalankan ulang setelah perbaikan terakhir sebelum commit.

## 5. Yang TIDAK diuji / BLOCKED (jujur)

- Provisioning end-to-end POS RestO/Bengkel/Laundry/Apotek dengan migrasi repo asli: BLOCKED
  (bundle migrasi produk belum tersedia di host).
- Webhook sandbox live Midtrans / payment gateway produksi: BLOCKED (tanpa kredensial).
- Restore MySQL produksi, load test konkuren, QA runtime Flutter/device: BLOCKED.
- Browser QA visual untuk halaman Product Tenant/Report Center baru belum dijalankan pada
  rilis ini (feature test render + aksi lulus; QA browser sebelumnya mencakup Product
  Management).
