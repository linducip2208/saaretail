# 09 — DATABASE ISOLATION STANDARD

## Prinsip

- 1 Company Tenant → banyak Product Tenant → **1 database operasional per Product Tenant**.
- Central DB (`central`) tidak pernah berisi data operasional POS sebagai sumber utama;
  hanya metadata platform, event/ledger konsolidasi, CMS/white-label, audit.
- Nama DB product tenant `pt_<slug-produk>_<hash16>` (dihitung dari company+product+APP_KEY);
  legacy POS Retail memakai DB company existing (`retail_tenant_*`) dengan flag metadata.
- Kredensial DB disimpan terenkripsi `APP_KEY`; tidak diekspos UI/API; identifier SQL
  divalidasi regex `^[A-Za-z0-9_]{1,64}$`.
- Koneksi di-switch lewat `ProductTenantDatabaseManager::use()` (set default `product_tenant`,
  set `ProductTenantContext`), `restore()` di `finally`. Company tenant memakai
  `TenantDatabaseManager::useTenant()`/`restoreCentral()`.
- `SaasModel` selalu koneksi `central` (metadata tidak pernah ikut switch DB tenant).
- Client tidak pernah dipercaya mengirim `tenant_id`/`product_tenant_id`/`branch_id`.

## Enforcement & bukti

- `ProductTenantProvisioner`: lock, step create_database → migrate → bootstrap → health →
  activate; gagal = cleanup file/DB parsial, status failed, tanpa skema palsu.
- `ProductAdapterRegistry`: path migrasi produk harus ada; jika tidak → `ValidationException`.
- Health check tabel wajib; `TenantFiles` memisahkan file `pt/{productTenantSlug}/` vs
  `t/{companySlug}/`; guard path model Product/ProductVariant.
- Bukti: `ProductTenantTest`, `ProductMediaIsolationTest`, `TenantFileIsolationTest`,
  `CorePlatformTest`, `EventReportingTest`.

## Larangan

- Tidak boleh membuat satu DB bersama untuk semua produk.
- Tidak boleh membuat DB baru per cabang secara default (cabang di dalam DB product tenant;
  pemisahan lanjutan dimungkinkan bila kebutuhan kapasitas menuntut).
- Tidak boleh query lintas tenant/produk tanpa otorisasi eksplisit & audit.
