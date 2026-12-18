# BACKUP & RECOVERY — SAAS CORE v2.36.1

## Implementasi
- **Backup central/manual**: command backup database existing + `deploy/` scripts; MySQL
  `saas_central` live.
- **Per-tenant**: `php artisan saas:backup-tenant {tenant} --encrypt` → `mysqldump
  --single-transaction --routines --events` (kredensial via option-file 0600, bukan argv) →
  gzip → enkripsi streaming `BackupCrypto` (sodium secretstream v2; fallback AES-256-CBC v1)
  → `storage/app/backups/{slug}/*.sql.gz.enc`; retensi `--keep`.
- **Pre-backup migrasi**: `php artisan saas:tenant-migrate` membuat backup terenkripsi sebelum
  `migrate` tenant; gagal backup = migrasi dibatalkan.
- **Restore per tenant**: `php artisan saas:restore-tenant {tenant} [--file=] --force`
  (dekripsi → gunzip streaming → `mysql` CLI via option-file → verifikasi tabel `users`,`orders`
  → audit `tenant.restored`).
- **Audit**: `saas_audit_logs` action `tenant.backup`, `tenant.restored`, `tenant.migrate`.

## Bukti eksekusi live 2026-12-18/19 (MySQL 8.4.9)
- `saas:tenant-migrate` untuk `toko_demo` & `asap_uji` sukses dengan pre-backup `.sql.gz.enc`.
- Backup baru 2026-12-19 00:00:14 (`asap_uji`) & 00:00:17 (`toko_demo`) diverifikasi:
  dekripsi `BackupCrypto::decryptToTemp` + gunzip sukses, **107 tabel**, ukuran SQL ~180 KB,
  berisi `stock_balances`, `warehouses`, `outlet_products`, `users`, `orders`.
- `log_bin=ON` di MySQL (potensi PITR), timezone sistem WIB; ukuran central ~6.86 MB.

## Gap / BLOCKED (jujur)
- **Restore drill import nyata BELUM**: percobaan `CREATE DATABASE retail_tenant_restore_drill_*`
  via koneksi provisioning ditolak `1044 Access denied for user 'saas_provisioner'` (butuh
  root/scratch DB). Import ke DB tenant aktif tidak dilakukan karena akan menimpa data.
- Off-site storage, retensi binlog/PITR terjadwal, jadwal backup otomatis, monitoring kegagalan
  backup, dan verifikasi RPO/RTO belum.
- Restore SQLite teruji di test suite (backup/restore roundtrip), bukan pengganti drill MySQL.
- Kredensial root MySQL/provisioning hardening belum (lihat `TODO.md` § MySQL).
