# 29 — DATABASE MIGRATION STRATEGY

## Prinsip

- **Aditif & kompatibel mundur**: kolom/tabel baru nullable/default; tidak rename/drop
  kolom production tanpa periode transisi; `down()` hanya untuk dev/test.
- Dua jalur migrasi:
  1. Central `database/saas-migrations` (dijalankan `php artisan migrate --database=central` /
     `saas:migrate-central`).
  2. Tenant/Product Tenant `database/migrations` (POS Retail) atau `migrations_path` adapter
     produk eksternal.
- Tenant migration: `saas:tenant-migrate` membuat pre-backup terenkripsi otomatis sebelum
  migrate (opsional `--no-backup`), mencatat status di `tenant_migration_statuses`, rollback
  file backup bila gagal (sesuai implementasi existing).
- Product Tenant: `ProductTenantProvisioner::migrateProduct` menjalankan migrasi via koneksi
  `product_tenant` + `--path` adapter, mencatat setiap migrasi ke
  `product_tenant_migration_statuses`; gagal → cleanup parsial (file/DB).
- Urutan rilis: backup → migrate central (aditif) → deploy kode → migrate tenant per tenant
  / product tenant → health check (`saas:health`, `saas:monitor`) → verifikasi test.
- Seed: `RolePermissionSeeder` tenant terbatas pada provisioning/dev; jangan jalankan
  `DemoDataSeeder` di production. Data acuan plan/product menggunakan `firstOrCreate`
  idempoten.

## Larangan

- Jangan `migrate:fresh` / drop database production; jangan hapus kolom/data existing;
  jangan mengubah APP_KEY setelah pairing (lock terenkripsi HKDF); jangan hardcode credential.

## Bukti

`TenantLifecycleTest`/`AdvancedPlatformTest` pre-backup tenant, `ProductTenantTest`
migrasi adapter + cleanup, `CorePlatformTest` migrasi central idempoten.
