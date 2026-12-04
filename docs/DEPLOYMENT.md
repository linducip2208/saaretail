# Deployment POS Retail

> Runbook server lengkap (Nginx, Supervisor, env, verifikasi):
> [`DEPLOYMENT.md`](../DEPLOYMENT.md). Panduan ini hanya untuk alur rilis versi.

Server referensi: `/var/www/pos-retail` — Nginx + PHP 8.3 FPM + Supervisor
(lihat `AGENTS.md`). Panduan ini melengkapi, bukan menggantikan, runbook server.

## Rilis versi baru (dari `main` yang sudah hijau)

```bash
cd /var/www/pos-retail
git fetch origin
git status -sb            # harus bersih
git pull --rebase --autostash
php artisan migrate --force
php artisan app:refresh-pwa-manifest   # sinkron nama/warna brand ke manifest.json
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo systemctl reload php8.3-fpm nginx
```

Catatan:

- **Jangan pernah** `git push --force` ke `main`.
- `public/build/*` ikut di-commit — jangan gabungkan manual bila konflik;
  ambil versi remote lalu `npm run build` ulang.
- Setiap mengubah `public/sw.js`, naikkan `CACHE_NAME`.
- `/sw.js` dan `/manifest.json` harus `Cache-Control: no-cache` di Nginx
  agar update brand/PWA langsung terbaca.
- `APP_KEY` tidak boleh di-generate ulang setelah pairing (lock lisensi
  dienkripsi dengan HKDF(APP_KEY + domain)).
- Seeder pertama kali: `php artisan db:seed --class=CmsPermissionSeeder --force`
  (permission website/brand/lisensi), lalu seed role standar.
- Lisensi: `php artisan license:status [--domain=] [--json]`; pindah domain =
  pairing ulang (`/__pair`); revoke via halaman Status Lisensi → nonaktifkan.

## Rollback

```bash
git log --oneline -3
git revert <commit-rilis>     # atau checkout tag sebelumnya
php artisan migrate --force   # migrasi baru bersifat aditif; down() tersedia
php artisan optimize:clear
```

Backup database sebelum rilis besar (`mysqldump`) — tidak ada snapshot
otomatis di level aplikasi.
