# Tenant Migrations — pengelolaan berjalan

- Migrasi tenant = 72 file `database/migrations` (tak diubah); migrasi
  central = `database/saas-migrations` (tidak ikut autoload agar suite
  sqlite tetap hijau; testing memuatnya via `loadMigrationsFrom`).
- `php artisan saas:migrate-central` — migrasi central saja.
- `php artisan saas:tenant-migrate [--tenant=] [--retry-failed]` —
  migrasi per tenant AKTIF dengan pencatatan per migrasi di
  `tenant_migration_statuses` (migrated/failed + error); tidak buta:
  kegagalan satu tenant tidak menghentikan yang lain (exit ≠ 0 bila ada
  gagal). Retry mengulang yang gagal.
- Tanpa migrasi destruktif; suspend/maintenance tidak menghapus data.
