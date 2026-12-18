# PRODUCT TENANT ARCHITECTURE — SAAS CORE v2.30.0

## 1. Konsep

- **Company (Tenant)** adalah identitas pusat (billing, user global, membership, subscription).
- **Product** adalah produk POS (POS Retail, POS RestO, POS Bengkel, POS Laundry, POS Apotek).
- **Product Tenant** = kombinasi unik `(tenant_id, product_id)` yang memiliki:
  - database terisolasi sendiri (`database_name`, kredensial DB terenkripsi `APP_KEY`),
  - riwayat provisioning + log per langkah,
  - status migrasi produk,
  - status & health check sendiri,
  - API base URL / app URL produk.
- Satu company dapat memiliki beberapa Product Tenant (multi-produk). Suspend satu Product
  Tenant tidak memengaruhi produk lain milik company yang sama.
- Data operasional POS (outlet, produk, transaksi) tetap berada di database produk;
  SAAS CORE tidak menyalin data operasional ke central.

## 2. Skema central (migrasi `2026_12_18_000006_create_product_tenants_tables.php`)

| Tabel | Fungsi |
|---|---|
| `product_tenants` | identitas Product Tenant, database, kredensial terenkripsi, status, health, metadata |
| `product_tenant_provisioning_jobs` | antrian/riwayat job provisioning (queued/running/succeeded/failed) |
| `product_tenant_provisioning_logs` | log per langkah (create_database, migrate, bootstrap, health_check, cleanup) |
| `product_tenant_migration_statuses` | migrasi produk yang sudah dijalankan per Product Tenant |

Kolom penting `product_tenants`: `tenant_id`, `product_id`, `slug`, `name`,
`database_server_id`, `database_name`, `database_username_enc`, `database_password_enc`,
`status` (`pending|provisioning|active|suspended|failed|archived`), `health_status`,
`provisioned_at`, `last_health_check_at`, `last_error`, `api_base_url`, `app_url`, `metadata`.

## 3. Alur provisioning

1. `ProductTenantProvisioner::create(Tenant, Product)`:
   - tolak produk platform / related repository / bukan tenant product;
   - idempoten: kembalikan Product Tenant yang sudah ada untuk pasangan company+product;
   - cek adapter produk tersedia (`ProductAdapterRegistry::available`); jika tidak → gagal
     aman (`ValidationException`) tanpa membuat record/skema palsu;
   - buat nama DB aman `pt_<slug-produk>_<hash16>`, kredensial acak terenkripsi, lalu buat
     `product_tenants` + job dan dispatch `ProvisionProductTenantJob` dalam transaksi central.
2. `ProductTenantProvisioner::provision()` dengan lock cache per Product Tenant:
   - `create_database` — SQLite mode membuat file terisolasi; MySQL mode memanggil stored
     procedure provisioning yang ada (`saas_provision_tenant`) dengan identifier divalidasi;
   - `migrate` — `Artisan::call('migrate', ['--database' => 'product_tenant', '--path' => ...])`
     memakai koneksi `product_tenant` yang di-switch oleh `ProductTenantDatabaseManager`;
     mencatat setiap migrasi ke `product_tenant_migration_statuses`;
   - `bootstrap` — membuat outlet pusat (`PUSAT`) dan akun owner dari `tenants.owner_email`
     bila tabel tersedia (kolom disaring dengan `getColumnListing`);
   - `health_check` — memastikan tabel wajib produk ada;
   - transaksi central menandai `active` + job `succeeded`;
   - kegagalan: job/Product Tenant `failed`, `last_error` dicatat, `cleanupPartial` menghapus
     file/DB parsial (tidak untuk legacy shared DB).
3. Retry: `retry()` membuat job baru dan dispatch ulang; halaman admin menyediakan tombol
   Retry, Suspend, Reactivate, Cek Health.
4. Legacy POS Retail: `registerLegacyRetail()` dipanggil saat provisioning company tenant dan
   oleh command `saas:product-tenants:backfill`. Product Tenant legacy memakai database
   company yang sudah ada dengan `metadata.legacy_shared_company_db=true` sehingga tidak ada
   migrasi data paksa dan tidak dihapus saat cleanup.

## 4. Adapter produk

`config/saas.php` → `product_adapters`:

```php
'pos-resto' => [
    'migrations_path' => env('POS_RESTO_MIGRATIONS_PATH'),
    'required_tables' => ['users', 'outlets'],
    'outlet_table' => 'outlets',
],
```

- Path migrasi produk eksternal harus benar-benar ada di host (mount/bundle repo produk).
- `ProductAdapterRegistry::configFor()` menormalkan path relatif ke `base_path()` dan
  mengembalikan `migrations_path = null` jika direktori tidak ada.
- Jika adapter tidak tersedia, provisioning ditolak dengan pesan jelas; tidak ada skema
  mock/palsu. Ini kondisi saat ini untuk POS RestO, POS Bengkel, POS Laundry, POS Apotek
  sampai bundle migrasi masing-masing repo dipasang.

## 5. Konteks & koneksi

- `ProductTenantDatabaseManager::use(ProductTenant)`:
  - menyimpan default connection sebelumnya, set `ProductTenantContext`,
  - mengisi koneksi `product_tenant` (SQLite file atau MySQL dari server + kredensial
    terdekripsi), purge, lalu set `database.default = product_tenant`;
  - `restore()` mengembalikan default, menghapus konteks, dan purge koneksi.
- `ProductTenantContext` menyimpan Product Tenant aktif untuk request/job.
- Semua identifier SQL divalidasi regex `^[A-Za-z0-9_]{1,64}$`.
- Kredensial DB tidak pernah ditampilkan di UI/API; API hanya mengembalikan nama database.

## 6. UI, API, RBAC

- Admin: `/saas/product-tenants` (list, filter company/produk/status, pencarian, kartu
  statistik), detail `/saas/product-tenants/{id}` (info, health, provisioning history +
  log, migration status, aksi retry/suspend/reactivate/health). Permission `tenants.manage`.
- Company workspace: `/app/workspace` bagian Product Tenant & Database Terisolasi, tombol
  Provision untuk produk entitled (owner/admin/manager).
- API Core v1:
  - `GET /api/core/v1/product-tenants` — daftar Product Tenant milik company dari token.
  - `POST /api/core/v1/product-tenants/{product}/provision` — owner/admin, produk harus
    entitled; 202 saat dijadwalkan.
- Audit log mencatat `product_tenant.provision_requested`, `.retry`, `.suspended`,
  `.reactivated`, `.health_check`.

## 7. Bukti test

`tests/Feature/Saas/ProductTenantTest.php` — 6 test / 48 assertion (lihat `TEST_EVIDENCE.md`):
legacy retail, isolasi database produk kedua, adapter tidak tersedia gagal aman, halaman &
aksi superadmin, workspace + API Core + 403 belum entitled, RBAC viewer 403.
