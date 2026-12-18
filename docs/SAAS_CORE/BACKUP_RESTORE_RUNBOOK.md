# BACKUP & RESTORE RUNBOOK

## 1. Backup per tenant

```bash
# Backup terenkripsi (disarankan)
php artisan saas:backup-tenant {slug} --encrypt

# Backup tanpa enkripsi (kompatibilitas)
php artisan saas:backup-tenant {slug}

# Semua tenant aktif (loop)
php artisan saas:for-each-tenant "saas:backup-tenant {tenant} --encrypt"
```

- Lokasi: `storage/app/backups/{slug}/{timestamp}.sql.gz[.enc]`.
- Format `.enc`: streaming AES-256-GCM dengan kunci turunan `APP_KEY` (`BackupCrypto`).
- Dump MySQL memakai `mysqldump` dengan file opsi sementara 0600 (kredensial tidak di argv)
  dan dihapus di `finally` (`MysqlCnf`).
- Status backup terbaru tampil di `/saas/tenants/{id}`.

## 2. Restore per tenant

```bash
php artisan saas:restore-tenant {slug} --force
```

- Otomatis mendeteksi file terbaru; mendukung `.sql.gz` dan `.sql.gz.enc`.
- `--force` wajib (mencegah restore tak sengaja menimpa data produksi).
- Sebelum restore: suspend tenant / pastikan tidak ada traffic menulis.
- Sesudah restore: `php artisan saas:health --tenant={slug}`, uji login, cek data kunci,
  lalu reactivate.

## 3. Verifikasi

1. Cek ukuran file > 0 dan timestamp terbaru.
2. Untuk `.enc`, uji dekripsi streaming (test `BackupStreamingTest`).
3. Restore ke tenant uji/staging dan bandingkan jumlah baris tabel kunci
   (`users`, `outlets`, `orders`, `products`).
4. Catat tanggal verifikasi & hasil di log operasional.

## 4. Backup central & file

- Central (`saas_central`): backup harian mysqldump oleh infra + simpan off-site terenkripsi.
- File upload tenant: `storage/app/public/t/{slug}` disinkronkan ke backup storage.
- `.env` / `APP_KEY`: simpan di secret manager terpisah; tanpa APP_KEY backup `.enc`
  tidak dapat dipulihkan.

## 5. Retensi & jadwal (rekomendasi)

- Harian 7 hari, mingguan 4 minggu, bulanan 6 bulan; salinan off-site terenkripsi.
- Jadwalkan backup via cron/scheduler dan monitor kegagalan.
- Uji restore sampling minimal 1x/bulan; dokumentasikan hasil.

## 6. Yang belum otomatis

- Pre-backup otomatis sebelum migrasi tenant (TD-13).
- Verifikasi restore MySQL produksi otomatis (butuh server MySQL nyata).
