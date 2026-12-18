# MONITORING & BACKUP ADMIN GUIDE

## Monitoring
- `php artisan saas:monitor [--json]`: cek koneksi central DB, jumlah failed queue job,
  provisioning gagal, status maintenance; bila ada alert mengirim notifikasi `system.alert`
  (in-app, tampil di `/saas/notifications`).
- Terjadwal tiap 15 menit di `routes/console.php` (`saas:monitor`).
- Dashboard `/saas` menampilkan: failed queue jobs, job provisioning menunggu/gagal,
  event keamanan 24 jam, tenant dengan backup, maintenance mode, queue driver.
- `/up` (health Laravel) + `/api/core/v1/health` (health tenant) tetap tersedia.

## Backup & restore admin (`/saas/backups`, permission `servers.manage`)
- Daftar seluruh tenant + jumlah file backup, file terbaru, ukuran, waktu.
- **Backup sekarang** → `saas:backup-tenant {slug} --encrypt` (AES-256-GCM streaming).
- **Restore terbaru** → wajib mengetik slug tenant sebagai konfirmasi; menjalankan
  `saas:restore-tenant {slug} --force`. Audit `backup.run` / `backup.restore` tercatat.
- Restore menimpa data tenant saat ini — lakukan saat tenant tidak menerima traffic menulis,
  lalu verifikasi `php artisan saas:health --tenant={slug}`.

## Test
`AdvancedPlatformTest::test_admin_backup_panel_run_and_restore_confirm`,
`test_monitor_command_reports_checks`.
