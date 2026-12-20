# DEPLOYMENT GUIDE

Ringkasan; prosedur lengkap ada di `DEPLOYMENT.md` (root repo) bagian 13/15.

## Checklist deploy
1. `git fetch origin && git status -sb` → sinkronkan `main` (jangan force push).
2. `composer install --no-dev --optimize-autoloader`
3. `npm ci && npm run build` (wajib bila `resources/css|js` berubah; `public/build` ikut commit).
4. `php artisan migrate --force` (DB default/single-DB).
5. `php artisan saas:migrate-central` (central DB).
6. Backup tenant berisiko, lalu `php artisan saas:tenant-migrate` (semua tenant aktif; pre-backup otomatis per tenant; opsi `--tenant=ID-TOKO` untuk satu tenant, `--retry-failed` untuk ulang yang gagal).
7. `php artisan db:seed --class=Database\\Seeders\\SaasSeeder --force` (idempoten; produk default + plan).
8. `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
9. Restart PHP-FPM + Supervisor worker; pastikan scheduler jalan.
10. Verifikasi `php artisan saas:launch-check`, `saas:health`, `/up`, login `/saas`, `/app/workspace`.

## Nginx/PHP
- Satu vhost domain utama; TLS.
- `/sw.js`, `/manifest.json` → `Cache-Control: no-cache`.
- Batasi akses direktori `storage`, `database`, `.env`.

## Rollback
- Kode: deploy commit sebelumnya; migrasi baru bersifat aditif (tidak ada drop).
- Bila migrasi tenant gagal: `saas:tenant-migrate --retry-failed` setelah perbaikan;
  restore dari backup tenant bila data terdampak.

## Catatan sesi ini
- Perubahan kode belum di-commit/push ke GitHub (menunggu otorisasi).
- Deploy ke server produksi tidak dijalankan dari environment ini.
