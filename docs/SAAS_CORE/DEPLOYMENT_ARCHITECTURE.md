# DEPLOYMENT ARCHITECTURE — SAAS CORE

## 1. Topologi produksi

- 1 aplikasi Laravel (PHP 8.3 FPM) + Nginx + Supervisor queue worker (`queue:work`).
- 1 database MySQL untuk **central** (`saas_central`, koneksi `central`).
- N database MySQL untuk tenant (`retail_tenant_{slug}_{hash}`), dapat tersebar di
  beberapa server MySQL yang terdaftar di `tenant_database_servers`.
- Akun provisioning MySQL terbatas: hanya `EXECUTE` prosedur `saas_provision_tenant` dan
  `saas_drop_tenant` (lihat `docs/DEPLOYMENT.md`, `docs/DATABASE_PER_TENANT.md`).

## 2. Environment variable penting (tanpa nilai rahasia)

| Variabel | Fungsi |
|---|---|
| `APP_KEY` | enkripsi kredensial tenant & signature token; **jangan diubah setelah provisioning** |
| `APP_URL` | URL dasar aplikasi |
| `DB_CONNECTION`, `DB_*` | koneksi default (di produksi diarahkan ke central) |
| `CENTRAL_DB_*` | koneksi central |
| `TENANT_DB_*` | fallback koneksi tenant (bila server tidak terdaftar) |
| `PROVISION_DB_*` | akun provisioning terbatas |
| `SAAS_CENTRAL_DOMAIN` | domain utama platform |
| `SAAS_WEBHOOK_SECRET` | HMAC webhook billing generik |
| `MIDTRANS_SERVER_KEY` | verifikasi webhook Midtrans (kosong = nonaktif) |
| `SAAS_TRIAL_PLAN`, `SAAS_TRIAL_DAYS` | default trial |
| `SAAS_CORE_API_VERSION`, `SAAS_APP_VERSION` | versi kontrak Core & aplikasi |
| `QUEUE_CONNECTION` | `database`/`redis` + pastikan worker jalan |
| `MAIL_*` | verifikasi email, password owner, notifikasi |
| `LICENSE_DEV_BYPASS` | hanya dev/test; produksi harus `false` |

## 3. Urutan deploy

1. `composer install --no-dev --optimize-autoloader`
2. `npm ci && npm run build` (aset Vite; hasil di `public/build`)
3. `php artisan migrate --force` untuk database default/tenant legacy single-DB
4. `php artisan saas:migrate-central` untuk central DB
5. `php artisan saas:tenant-migrate` (semua tenant aktif) — backup dulu untuk perubahan berisiko
6. `php artisan db:seed --class=Database\\Seeders\\SaasSeeder --force` (idempoten: role, server, plan, produk default)
7. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
8. Restart PHP-FPM & Supervisor worker; pastikan scheduler cron `* * * * * php artisan schedule:run`.
9. Verifikasi: `php artisan saas:launch-check`, `php artisan saas:health`, cek `/up`.

## 4. Health & monitoring

- `/up` (Laravel health) + `php artisan saas:health` per tenant + `saas:launch-check`.
- Log Laravel + request_id (`RequestId` middleware).
- Status backup per tenant di halaman detail tenant `/saas/tenants/{id}`.

## 5. Catatan keamanan deploy

- HTTPS wajib; cookie sesi `secure` di produksi.
- `/sw.js` & `/manifest.json` `Cache-Control: no-cache`.
- Jangan pernah `APP_KEY` di-generate ulang setelah ada tenant (kredensial tenant tidak
  bisa didekripsi).
- Worker queue harus di-restart setiap deploy agar kode baru dipakai.
