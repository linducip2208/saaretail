# 27 — BACKUP & DISASTER RECOVERY

## Implementasi aktual

- Backup tenant: `php artisan saas:backup-tenant {tenant}` — SQLite file copy /
  mysqldump `.sql.gz`, opsi enkripsi, disimpan `storage/app/backups/{tenant}/`.
- Restore tenant: `php artisan saas:restore-tenant` + admin panel `/saas/backups` dengan
  konfirmasi slug tenant + audit. Restore SQLite roundtrip teruji; tidak menimpa tenant lain.
- Pre-backup otomatis sebelum `saas:tenant-migrate` (opsional `--no-backup`).
- Central DB: prosedur backup/restore MySQL standar (runbook `BACKUP_RESTORE_RUNBOOK.md`,
  `DISASTER_RECOVERY.md`, `DEPLOYMENT_GUIDE.md`); jangan jalankan migration destructive.
- Tenant provisioning cleanup parsial (file/DB) saat gagal; restore/rotate credential command
  `saas:rotate-tenant-credentials` tersedia.

## Bukti test

`AdvancedPlatformTest::test_admin_backup_panel_run_and_restore_confirm`,
`AdvancedPlatformTest::test_tenant_migrate_creates_pre_backup_by_default`, suite backup
existing.

## Target RPO/RTO & gap

- RPO/RTO belum diukur dari pengujian nyata; target disarankan RPO ≤ 24 jam (backup harian +
  WAL/log MySQL), RTO ≤ 4 jam untuk restore staging.
- BLOCKED: restore MySQL produksi, off-site backup (S3/remote), backup central otomatis
  berkala, uji DR penuh. Tidak ada klaim DR siap sebelum restore benar-benar diuji.
