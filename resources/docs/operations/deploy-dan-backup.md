---
title: Deployment, Update & Backup
description: Panduan operasional SAARetail di server produksi: kebutuhan server, langkah update, queue worker & scheduler, konfigurasi Nginx/PWA, backup-restore, dan lisensi.
order: 1
updated: 2026-12-20
---

Ringkasan operasional untuk menjalankan dan memperbarui SAARetail (Laravel 13 + Vite/Tailwind + MySQL).

## Kebutuhan server

- PHP 8.3 FPM dengan ekstensi standar Laravel (pdo_mysql, mbstring, openssl, xml, curl, gd/imagick, zip).
- MySQL 8 / MariaDB untuk database central dan database tenant.
- Node.js + npm untuk build aset Vite (`npm run build`).
- Nginx (atau web server lain) yang mengarah ke folder `public/`.
- Supervisor untuk queue worker dan cron untuk scheduler.
- HTTPS dengan sertifikat valid (wajib untuk callback webhook dan PWA).

## Langkah update rilis

```bash
cd /var/www/pos-retail
git fetch origin
git pull --rebase --autostash origin main

composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan saas:migrate-central   # migrasi database central (database/saas-migrations)
php artisan saas:tenant-migrate    # migrasi database semua tenant aktif (backup otomatis per tenant)
npm ci && npm run build   # hanya bila aset resources/css atau resources/js berubah

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Setelah update:

```bash
php artisan view:cache         # cek kompilasi Blade
node --check public/sw.js     # cek sintaks service worker
php artisan license:status    # cek status lisensi (opsional --json)
```

> **Penting:** Jangan pernah menjalankan `git push --force` ke `main` dan jangan meng-commit `.env` atau kredensial. Naikkan `CACHE_NAME` di `public/sw.js` setiap kali service worker diubah agar cache lama dibersihkan.

## Queue worker & scheduler

- Jalankan `php artisan queue:work --tries=3` melalui Supervisor untuk job provisioning, notifikasi, dan laporan asinkron.
- Tambahkan cron: `* * * * * cd /var/www/pos-retail && php artisan schedule:run >> /dev/null 2>&1`.
- Setelah deploy yang mengubah kode job, jalankan `php artisan queue:restart`.

## Nginx & PWA

- Root ke `public/`, `try_files $uri $uri/ /index.php?$query_string`.
- Header `Cache-Control: no-cache` untuk `/sw.js` dan `/manifest.json`.
- Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis oleh user PHP-FPM.

## Backup & restore

- Backup rutin database central (`php artisan pos:backup-database`), database tenant (`php artisan saas:backup-tenant <id-toko> --encrypt`), dan folder `storage/`. Perintah mysqldump memakai `--no-tablespaces` agar tidak membutuhkan privilege `PROCESS`.
- Restore tenant: `php artisan saas:restore-tenant <id-toko> --force` (default memakai backup terenkripsi terbaru; verifikasi tabel inti `users`/`orders`).
- Untuk migrasi tenant tertentu saja: `php artisan saas:tenant-migrate --tenant=<id-toko>`; jika pre-backup gagal, perbaiki lalu jalankan `--retry-failed`. Opsi `--no-backup` hanya untuk staging.
- Panel admin menyediakan halaman `/saas/backups` untuk melihat tenant dengan folder backup dan menjalankan restore dengan konfirmasi ID Toko.
- Uji restore di staging secara berkala (backup yang belum diuji restore belum bisa diandalkan).
- Simpan backup di lokasi terpisah dari server aplikasi.

## Lisensi & APP_KEY

- Versi aplikasi tercatat di `VERSION` dan `CHANGELOG.md`.
- Lisensi mengikat domain dan `APP_KEY` (lock dienkripsi HKDF `APP_KEY + domain`). **Jangan generate ulang `APP_KEY` setelah pairing.**
- Gate lisensi berjalan di `RequirePair` (web) dan `RequirePairApi` (API); webhook `/api/v1/webhooks/*` dikecualikan.
- Perintah cek: `php artisan license:status [--domain=] [--json]`.

## Checklist rilis

1. Tes otomatis lulus (`php artisan test`).
2. `VERSION` dan `CHANGELOG.md` diperbarui.
3. Aset Vite dibuild bila ada perubahan css/js.
4. `CACHE_NAME` sw.js dinaikkan bila sw.js berubah.
5. Migrasi diuji di staging + backup sebelum migrasi produksi.
6. Cek halaman `/`, `/docs`, `/saas`, `/docs/api` setelah deploy.
