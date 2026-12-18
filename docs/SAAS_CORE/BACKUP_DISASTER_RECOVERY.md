# BACKUP & DISASTER RECOVERY — SAAS CORE v2.32.0

## Implementasi

- Backup tenant: `saas:backup-tenant {tenant}` (SQLite file / mysqldump `.gz`), enkripsi
  opsional, disimpan `storage/app/backups/{tenant}/`; admin panel `/saas/backups` dengan
  restore berkonfirmasi slug tenant + audit.
- Pre-backup terenkripsi otomatis sebelum `saas:tenant-migrate` (opsional `--no-backup`).
- Restore tenant: `saas:restore-tenant` (SQLite roundtrip diuji; MySQL butuh prosedur restore
  yang belum dijalankan di produksi).
- Central DB backup mengikuti prosedur deployment MySQL standar (`DEPLOYMENT_GUIDE.md`,
  `BACKUP_RESTORE_RUNBOOK.md`, `DISASTER_RECOVERY.md`).
- Isolasi restore: target berdasarkan tenant slug/database; restore tidak menimpa tenant lain.

## Bukti test

`AdvancedPlatformTest::test_admin_backup_panel_run_and_restore_confirm`,
`AdvancedPlatformTest::test_tenant_migrate_creates_pre_backup_by_default`,
suite backup existing.

## Gap / BLOCKED

- Restore MySQL produksi & off-site backup (S3/remote) belum diuji/dikonfigurasi.
- RPO/RTO berbasis pengujian nyata belum tersedia.
- Backup central otomatis berkala belum diimplementasikan (cron/host).
