# Deployment POS Retail

> Runbook server lengkap (Nginx, Supervisor, env, verifikasi):
> [`DEPLOYMENT.md`](../DEPLOYMENT.md). Panduan ini hanya untuk alur rilis versi.

Server referensi: `/var/www/pos-retail` — Nginx + PHP 8.3 FPM + Supervisor
(lihat `AGENTS.md`). Panduan ini melengkapi, bukan menggantikan, runbook server.

## Deploy SaaS database-per-tenant (v2.15.0+)

Database `pos_retail` tidak dipakai lagi. Yang dipakai: `saas_central`
+ `retail_tenant_*`.

```bash
# 0. Siapkan database + user (sekali, sebagai root MySQL)
mysql -u root <<'SQL'
CREATE DATABASE IF NOT EXISTS saas_central CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'saas_central'@'localhost' IDENTIFIED BY '<KUAT>';
GRANT ALL PRIVILEGES ON saas_central.* TO 'saas_central'@'localhost';
CREATE USER IF NOT EXISTS 'saas_provisioner'@'localhost' IDENTIFIED BY '<KUAT-LAIN>';
# provisioner HANYA boleh execute procedure (dibuat di bawah)
SQL

# 1. Deploy kode + env (CENTRAL_DB_*, PROVISION_DB_*, TENANT_DB_*, SAAS_* — lihat .env.example)
git pull --rebase --autostash
composer install --no-dev --optimize-autoloader
php artisan saas:migrate-central --force
php artisan db:seed --class=Database\\Seeders\\SaasSeeder --force
php artisan saas:create-superadmin ops@perusahaan.id --name Ops

# 2. Daftarkan procedure provisioning (SEBAGAI root, PER server MySQL —
#    termasuk setiap server baru SEBELUM dipakai menampung tenant).
#    File kanonis: docs/saas_procedures.sql
#    mysql -h HOST -u root < docs/saas_procedures.sql
#    PENTING: DROP+CREATE procedure menghapus GRANT — selalu re-grant:
#    GRANT EXECUTE ON PROCEDURE saas_central.saas_provision_tenant TO 'saas_provisioner'@'localhost';
#    GRANT EXECUTE ON PROCEDURE saas_central.saas_drop_tenant TO 'saas_provisioner'@'localhost';
#    GRANT EXECUTE ON PROCEDURE saas_central.saas_rotate_tenant_password TO 'saas_provisioner'@'localhost';

# 3. Worker antrean WAJIB jalan (provisioning + job tenant):
#    php artisan queue:work --tries=3
#    + scheduler: * * * * * php /var/www/pos-retail/artisan schedule:run
```

Wildcard DNS + TLS untuk subdomain tenant (`*.domain.id`) dan
`SAAS_CENTRAL_DOMAIN` menunjuk ke instalasi ini. `APP_KEY` tidak boleh
berubah setelah tenant dibuat (kredensial DB terenkripsi).

## Rilis versi baru (dari `main` yang sudah hijau)

```bash
cd /var/www/pos-retail
git fetch origin
git status -sb            # harus bersih
git pull --rebase --autostash
php artisan migrate --force
php artisan saas:migrate-central          # migrasi central SaaS (database/saas-migrations)
php artisan saas:tenant-migrate           # migrasi tenant aktif (pre-backup otomatis per tenant)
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
