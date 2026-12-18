# SAAS CORE ISOLATION STANDARD

Version: 2.32.0 · Date: 2026-12-18 · Status: implemented + tested pada cakupan host SAAS CORE.

Standar ini adalah aturan wajib isolasi seluruh aplikasi POS (Retail, RestO, Bengkel, Laundry,
Apotek) yang berjalan di atas SAAS CORE.

## 1. Hierarki isolasi

`Company → Product → Product Tenant → Application → Branch/Outlet → Location/Warehouse → User Access Scope → Transaction → Report`

- Company = `tenants` (UUID, central DB).
- Product = `saas_products` (registry).
- Product Tenant = `(tenant_id, product_id)` unik di `product_tenants`; database operasional sendiri.
- Branch/Outlet = `outlets.id` immutable di database product tenant; bukan alamat.
- Alamat/lokasi melekat pada identitas cabang (`address`, `province`, `city`, `district`,
  `postal_code`, `timezone`, `location_notes`) dan **bukan primary key keamanan**.
- Perubahan alamat tidak mengubah identitas cabang/transaksi. Dokumen historis wajib
  menyimpan snapshot alamat saat dokumen dibuat (untuk dokumen baru; lihat batasan di §8).

## 2. Isolasi database

- Central DB (`central`) hanya data platform: company, product registry, subscription,
  billing, lisensi, audit, CMS, konfigurasi integrasi, event inbox/outbox, financial entries
  (hasil konsolidasi event, bukan salinan database operasional).
- Setiap Company + Produk = database product tenant terpisah. Tidak ada database operasional
  bersama antar produk atau antar company.
- `ProductTenantProvisioner` membuat database `pt_<produk>_<hash>` (MySQL via stored procedure
  provisioning / SQLite file untuk test), menjalankan migrasi produk dari
  `config('saas.product_adapters')`, bootstrap outlet + owner, health check, dan cleanup partial.
- Adapter produk yang belum tersedia (migrasi belum di-mount) **gagal aman** dengan
  `ValidationException`, tanpa membuat skema palsu.
- Kredensial DB tersimpan terenkripsi `APP_KEY` di central; tidak pernah ditampilkan di UI/API.
- `ProductTenantDatabaseManager::use()` mengisi koneksi `product_tenant`, `ProductTenantContext`,
  dan mengembalikan koneksi lewat `restore()` (dipanggil di `finally`).
- `TenantDatabaseManager::useTenant()` mengisi koneksi `tenant` + `TenantContext`; `restoreCentral()`
  dipanggil di `finally` dan middleware `ResolveTenant`/`EnsureTenantSession`/`EnsureCoreTenant`.

## 3. Otorisasi server-side

Client tidak pernah dipercaya untuk `company_id`, `product_id`, `product_tenant_id`,
`application_id`, `branch_id`, `outlet_id`, `warehouse_id`, `location_id`, `user_id`.

- `ResolveTenant` hanya menerima host/domain terdaftar atau (khusus path API) header
  `X-Tenant-Slug`, lalu memvalidasi membership + token.
- `EnsureCoreTenant`: tenant aktif + user Sanctum + `tenant_memberships` aktif + tidak
  suspended + validasi `X-Branch-Id` terhadap outlet tenant dan pivot `user_outlet`.
- `EnsureProductEntitlement`: `X-Product` wajib + entitlement aktif/plan untuk tenant.
- `TenantReportController`: non-owner hanya membaca outlet yang accessible; parameter
  `outlet_id`/`branch_id` di luar scope → 403; query laporan difilter `whereIn outlet_id`
  di backend (bukan filter frontend).
- `CoreApiController::users/financialSummary`: hanya membership role owner/admin/manager.
- Workspace/provisioning/reseller/CMS/white-label: role/permission dicek di controller +
  middleware `saas.can:*`; resource milik tenant lain → 404; non-manager → 403.
- API key company (`X-Api-Key`): hash SHA-256 di `company_api_keys`, revoked check, tenant
  mismatch → 403, `last_used_at` dicatat; key hanya header, tidak query string/log.

## 4. Isolasi file / media

Implementasi: `App\Support\Saas\TenantFiles` + guard model `Product`/`ProductVariant`.

| Konteks | Folder upload |
|---|---|
| Product Tenant non-legacy (RestO/Bengkel/Laundry/Apotek) | `pt/{productTenantSlug}/...` |
| Product Tenant legacy POS Retail (shared company DB) | `t/{companySlug}/...` (kompatibel data lama) |
| Company tenant | `t/{companySlug}/...` |
| Tanpa konteks (single-tenant) | folder apa adanya |

Aturan:
- `TenantFiles::dir()` menolak `..`/path traversal.
- `ownsPath()` hanya mengizinkan path di cakupan aktif; `pathAllowed()` mengizinkan aset public
  legacy (`products/...`) hanya untuk single-tenant/legacy retail, **bukan** untuk product
  tenant baru.
- `Product`/`ProductVariant` `saving` menolak path lokal di luar cakupan (InvalidArgumentException).
- Accessor `image_url` mengembalikan `null` untuk path tenant/produk lain.
- `deleteOwned()` hanya menghapus file di cakupan sendiri; path tenant lain tidak bisa dihapus.
- Command `php artisan saas:products:isolate-media --tenant=<slug|id>` menyalin foto legacy
  `products/...` yang direferensikan produk/varian ke folder terisolasi tenant dan update DB;
  path milik tenant lain dihitung `foreign` dan tidak pernah disalin.
- CMS/media memakai `TenantFiles::dir('cms/{folder}')` sehingga ikut scope product tenant.
- Bukti: `ProductMediaIsolationTest`, `TenantFileIsolationTest`, `ProductImageApiTest`.

## 5. Isolasi laporan, export, cache, job

- Laporan company memfilter `company_tenant_id = company aktif` + `allowedOutletIds` user;
  laporan platform memakai data platform (bukan omzet POS). PDF/XLSX/CSV/print memakai array
  laporan yang sama (`ReportCenterService`), sehingga scope identik.
- CSV menetralkan formula injection (`= + - @` → prefix `'`).
- Cache kuota API memakai key `api-quota:{tenantId}:{YYYYMM}`; rate limit notifikasi per
  event/channel/recipient.
- Job provisioning/outbox memakai context tenant/product tenant tersimpan dan lock cache
  per Product Tenant; event inbox/outbox membawa `company_tenant_id`/`product_tenant_id`.
- Event bus memverifikasi signature HMAC raw body, inbox unik `(consumer,event_id)`, entry
  finansial unik `entry_key`, webhook company HMAC per-webhook, retry/backoff/DLQ/replay.
- Batasan tersisa: job queue product tenant eksternal belum ada di host ini; background report
  async belum diimplementasikan.

## 6. Skema kunci

Central (`database/saas-migrations`): `tenants` (profil company + legal/address/billing),
`saas_products`, `tenant_product_entitlements`, `product_tenants`,
`product_tenant_provisioning_*`, `product_tenant_migration_statuses`, `event_inbox`,
`event_outbox`, `financial_entries`, `financial_source_status`, `company_webhooks`,
`company_api_keys`, `payment_webhook_events`, `company_*`, `reseller*`,
`tenant_branding_profiles`, `saas_cms_*`, audit tables.
Tenant DB: `outlets` (alamat/lokasi lengkap), `users`, `user_outlet`, tabel operasional produk.

## 7. Bukti pengujian isolasi (v2.32.0)

- `ProductTenantTest` (6) — DB product tenant terpisah, adapter gagal aman, RBAC, API Core.
- `ProductMediaIsolationTest` (3) — folder `pt/{slug}`, tolak path/hapus/tampilkan milik
  product tenant lain, isolasi migrasi media legacy, per-tenant company.
- `TenantFileIsolationTest` (3) — prefix `t/{slug}` upload API.
- `CompanyProfileAndApiTest` (3) — scope outlet laporan kasir, 403 outlet lain, PDF/CSV/XLSX,
  API key hash/revoke/tenant mismatch, API Core subscription/branches/users/reports.
- `EventReportingTest` (6) — event idempoten, laporan multi-currency/completeness, webhook
  signature/retry/replay, payment currency/replay, isolasi company.
- `CorePlatformTest`, `ApiOutletIsolationTest`, `ExportOutletIsolationTest`, `TenantIsolationTest`.
- Full suite: **581 passed / 0 failed / 3394 assertions**.

## 8. Keterbatasan jujur (belum 100)

- Implementasi aplikasi POS RestO/Bengkel/Laundry/Apotek berada di repo eksternal dan
  migration bundle belum di-mount; provisioning end-to-end mereka **BLOCKED**.
- Snapshot alamat historis pada dokumen transaksi lama belum dibuat untuk seluruh modul
  aplikasi produk; field alamat cabang & company sudah tersedia untuk laporan/dokumen baru.
- Background job product tenant eksternal, cache lintas-request di Redis, dan load test
  konkuren belum diverifikasi di host ini.
- Custom domain routing runtime ke halaman aplikasi produk belum di-wire; verifikasi domain +
  API branding publik sudah tersedia.
