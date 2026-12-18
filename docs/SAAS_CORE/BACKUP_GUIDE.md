# BACKUP GUIDE

## Per tenant
```bash
php artisan saas:backup-tenant {slug} --encrypt
php artisan saas:restore-tenant {slug} --force
```
- Output: `storage/app/backups/{slug}/YYYYmmdd-HHMMSS.sql.gz[.enc]`.
- Status backup terlihat di `/saas/tenants/{id}`.
- Detail prosedur & verifikasi: `BACKUP_RESTORE_RUNBOOK.md`.

## Central
- Backup rutin database `saas_central` via infra (mysqldump/xtrabackup) + simpan off-site.
- Termasuk tabel: tenants, domains, connections, plans, subscriptions, invoices, payments,
  users/global identity, products, entitlements, licenses, audit, usage.

## File upload
- `storage/app/public/t/{slug}` per tenant; sinkronkan ke backup storage.
- `storage/app/backups/{slug}` untuk arsip backup tenant.

## Uji otomatis yang ada
- `tests/Feature/Saas/TenantLifecycleTest::test_backup_and_restore_sqlite`
- `tests/Feature/Saas/TenantLifecycleTest::test_encrypted_backup_and_restore_roundtrip`
- `tests/Feature/Saas/BackupStreamingTest`
- `tests/Unit/MysqlCnfTest` (kredensial tidak di argv, file cnf 0600)

## Batasan
- Restore MySQL produksi & verifikasi backup off-site belum dijalankan di environment ini.
- Pre-backup otomatis sebelum migrasi tenant belum ada (jadwalkan manual dulu).
