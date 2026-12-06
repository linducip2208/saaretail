# Deployment Guide — POS Retail

Panduan deployment production untuk POS Retail (Laravel backend + Flutter kasir app).

> **Dua mode operasi.** Panduan ini ditulis untuk **instalasi tunggal**
> (1 domain = 1 toko, lisensi file License v3, database `pos_retail`).
> Untuk **mode SaaS** (satu instalasi melayani banyak perusahaan, satu
> database + satu user MySQL per tenant) baca **§15 Mode SaaS** lebih dulu —
> langkah database, lisensi, dan update-nya berbeda.

---

## Prasyarat Server

- PHP 8.3+
- MySQL 8.0+ / MariaDB 10.6+
- Composer 2.x
- Node.js 18+ (untuk build asset)
- Nginx atau Apache
- Supervisor (untuk queue worker + scheduler)
- Flutter SDK 3.x (untuk build APK kasir)
- Git

---

## 1. Clone & Setup Project

```bash
cd /var/www
git clone <repo-url> pos-retail
cd pos-retail

composer install --no-dev --optimize-autoloader
npm install
npm run build
```

---

## 2. Environment Configuration

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` dan sesuaikan:

| Variable | Deskripsi | Contoh |
|---|---|---|
| `APP_NAME` | Nama aplikasi | `POS Retail` |
| `APP_ENV` | Environment | `production` |
| `APP_DEBUG` | Debug mode | `false` |
| `APP_URL` | Domain production | `https://posretail.test` |
| `DB_CONNECTION` | Database driver | `mysql` |
| `DB_HOST` | Host database | `127.0.0.1` |
| `DB_PORT` | Port database | `3306` |
| `DB_DATABASE` | Nama database | `pos_retail` |
| `DB_USERNAME` | User database | `root` |
| `DB_PASSWORD` | Password database | `***` |
| `SANCTUM_STATEFUL_DOMAINS` | Domain untuk SPA auth | `posretail.test` |
| `SANCTUM_TOKEN_EXPIRATION` | Umur token API (menit) | `43200` |
| `CORS_ALLOWED_ORIGINS` | Origins yang diizinkan (WAJIB eksplisit, jangan `*`) | `https://kasir.toko.id` |
| `SESSION_SECURE_COOKIE` | Cookie hanya via HTTPS (WAJIB `true` di produksi) | `true` |
| `SESSION_LIFETIME` | Umur sesi (menit) | `720` |
| `MARKETPLACE_WEBHOOK_TOKEN` | Token webhook marketplace (WAJIB diisi di produksi) | acak 32+ karakter |
| `LICENSE_HEARTBEAT_INTERVAL` / `LICENSE_HEARTBEAT_GRACE` | Interval/grace heartbeat lisensi (detik) | `86400` / `604800` |
| `QUEUE_CONNECTION` | Queue driver | `database` |
| `SESSION_DRIVER` | Session driver | `database` |
| `MAIL_MAILER` | Mail driver | `smtp` |
| `LICENSE_SERVER_URL` | License server | `https://whitelabel.co.id` |
| `LICENSE_DEV_BYPASS` | Bypass license dev | `false` |

---

## 3. Database Setup

```bash
mysql -u root -p -e "CREATE DATABASE pos_retail CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --force
php artisan db:seed --class=DatabaseSeeder
```

> **Mode SaaS:** jangan buat `pos_retail` — database itu tidak dipakai.
> Sebagai gantinya buat `saas_central` + user provisioner, lalu
> `php artisan saas:migrate-central --force` + seeder SaaS. Detail: §15.

Seeder akan menyiapkan:
- Role & permission seluruh user (RolePermissionSeeder)
- Data contoh lengkap (outlet, produk, metode bayar, akun demo `*@pos-retail.test`) — **hanya di local/testing atau bila `POS_ALLOW_DEMO_SEED=true`** (DemoDataSeeder)

> **Keamanan — wajib dibaca sebelum produksi:**
> 1. Di `APP_ENV=production`, `DemoDataSeeder` otomatis dilewati — akun demo berkata sandi lemah tidak dibuat.
> 2. Bila database pernah di-seed dengan data demo (staging/kloning, atau `POS_ALLOW_DEMO_SEED=true`), nonaktifkan semua akun demo:
>    ```bash
>    php artisan pos:disable-demo-accounts --force
>    ```
> 3. Buat akun owner/admin asli dengan kata sandi kuat, lalu sinkronkan rolenya:
>    ```bash
>    php artisan tinker --execute="App\Models\User::create(['name' => 'Owner', 'email' => 'owner@domainanda.com', 'password' => bcrypt('KataSandiKuat!'), 'role' => 'owner', 'active' => true]);"
>    php artisan db:seed --class=RolePermissionSeeder --force
>    ```
> 4. **Mode jualan (demo wajib ada di produksi):** aktifkan 5 akun demo
>    tanpa menghapus data bisnis (idempoten, aman diulang):
>    ```bash
>    php artisan pos:enable-demo --force
>    ```
>    Untuk menampilkan kotak/tombol demo di halaman publik saat presentasi:
>    ```env
>    POS_DEMO_MODE=true
>    ```
>    lalu `php artisan config:cache`. Selesai presentasi, matikan lagi:
>    `php artisan pos:disable-demo-accounts --force` + `POS_DEMO_MODE=false`.
> 5. Tanpa mode jualan, login akun demo (`*@pos-retail.test`) harus **gagal** di produksi.

---

## 4. Storage & Permissions

```bash
php artisan storage:link
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

---

## 5. Nginx Configuration

Buat file `/etc/nginx/sites-available/posretail`:

```nginx
server {
    listen 80;
    server_name posretail.test;
    root /var/www/pos-retail/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    # PWA — service worker & manifest WAJIB tidak di-cache.
    location = /sw.js {
        add_header Cache-Control "no-cache, no-store, must-revalidate";
        add_header X-Content-Type-Options "nosniff" always;
        try_files $uri =404;
    }

    location = /manifest.json {
        add_header Cache-Control "no-cache";
        add_header X-Content-Type-Options "nosniff" always;
        try_files $uri =404;
    }

    location ^~ /build/ {
        add_header Cache-Control "public, max-age=31536000, immutable";
        add_header X-Content-Type-Options "nosniff" always;
        try_files $uri =404;
    }

    location ^~ /pwa/ {
        add_header Cache-Control "public, max-age=2592000";
        add_header X-Content-Type-Options "nosniff" always;
        try_files $uri =404;
    }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_buffers 16 16k;
        fastcgi_buffer_size 32k;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Security — block sensitive paths
    location ~ ^/(\.env|composer\.(json|lock)|package\.json|artisan)$ {
        deny all;
        return 404;
    }

    # API rate limiting
    location /api/ {
        try_files $uri $uri/ /index.php?$query_string;
        limit_req zone=api burst=30 nodelay;
    }
}

# Rate limit zone (in http block):
# limit_req_zone $binary_remote_addr zone=api:10m rate=10r/s;
```

Aktifkan site:

```bash
ln -s /etc/nginx/sites-available/posretail /etc/nginx/sites-enabled/
nginx -t
systemctl reload nginx
```

---

## 6. SSL (Let's Encrypt)

```bash
apt install certbot python3-certbot-nginx
certbot --nginx -d posretail.test
```

---

## 7. Supervisor — Queue Worker + Scheduler

Install Supervisor:

```bash
apt install supervisor
```

Buat file `/etc/supervisor/conf.d/posretail-worker.conf`:

```ini
[program:posretail-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/pos-retail/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/pos-retail/storage/logs/worker.log
stopwaitsecs=3600
```

Buat file `/etc/supervisor/conf.d/posretail-scheduler.conf`:

```ini
[program:posretail-scheduler]
process_name=%(program_name)s
command=php /var/www/pos-retail/artisan schedule:work
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/pos-retail/storage/logs/scheduler.log
```

Reload Supervisor:

```bash
supervisorctl reread
supervisorctl update
supervisorctl start posretail-worker:*
supervisorctl start posretail-scheduler
```

---

## 8. Post-Deployment Check

```bash
# Clear all caches
php artisan optimize:clear

# Rebuild cache for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Keamanan: pastikan akun demo nonaktif (idempotent, aman diulang)
php artisan pos:disable-demo-accounts --force

# Verify
php artisan route:list --except-vendor
php artisan about
```

Verifikasi endpoint:
- `GET /` → Landing page (200)
- `GET /admin/login` → redirect 302 ke `/login` (panel dihapus)
- `GET /docs` → Dokumentasi (200)
- `GET /docs/api` → Dokumentasi API (200)
- `GET /sitemap.xml` → Sitemap XML (200)
- `GET /robots.txt` → Robots (200)
- `GET /manifest.json` → Manifest PWA valid (200, `Cache-Control: no-cache`)
- `GET /sw.js` → Service worker (200, `Cache-Control: no-cache`)
- `GET /pwa/icon-512.png` → Ikon PWA (200)
- `POST /api/v1/login` → API login endpoint
- `GET /pos` → POS Kasir (302 ke login bila belum auth)
- Login akun demo (`*@pos-retail.test`) → **gagal** (kredensial tidak valid)

---

## 9. Flutter APK Build (Kasir App)

### Prasyarat build machine:
```bash
flutter doctor
flutter clean
flutter pub get
```

### Konfigurasi base URL API

Edit `D:\\projekflutter\\pos_kasir\lib\config\api_config.dart` (atau file config API) — pastikan `baseUrl` mengarah ke server production:

```dart
static const String baseUrl = 'https://posretail.test/api/v1';
```

### Build APK Release

```bash
flutter build apk --release
```

Output: `build/app/outputs/flutter-apk/app-release.apk`

### Build App Bundle (Google Play Store)

```bash
flutter build appbundle --release
```

Output: `build/app/outputs/bundle/release/app-release.aab`

### Build untuk iOS (opsional)

```bash
flutter build ios --release
```

Perlu Xcode + Apple Developer account untuk signing.

---

## 10. License v3 Activation

POS Retail menggunakan License v3 pairing (whitelabel.co.id) untuk proteksi source code.

### Aktivasi via browser wizard:
1. Buka `https://posretail.test/__pair`
2. Masukkan license key dari pembelian
3. Ikuti wizard pairing — sistem akan generate license payload
4. Setelah pairing sukses, `.license.lock` tersimpan di `storage/app/` (di luar web root)

> **PENTING — urutan wajib saat instalasi baru:**
> `php artisan key:generate` **harus** dijalankan **sebelum** pairing.
> Lock lisensi dienkripsi dengan `HKDF(APP_KEY + domain)`. Kalau `APP_KEY`
> diganti setelah pairing, lock tidak bisa dibuka dan semua halaman
> (termasuk API) akan ditolak sampai pairing ulang.
>
> Jangan pernah menjalankan `key:generate` di server yang sudah berlisensi
> kecuali memang berencana pairing ulang.

### Environment variables license:

```env
LICENSE_SERVER_URL=https://whitelabel.co.id
LICENSE_DEV_BYPASS=false
LICENSE_HEARTBEAT_INTERVAL=86400
LICENSE_HEARTBEAT_GRACE=604800
```

`LICENSE_DEV_BYPASS=true` hanya berlaku bila `APP_ENV=local/testing` **dan**
host `localhost` / `*.test`; di produksi nilainya diabaikan.

### Cek status license:
```bash
php artisan license:status                 # domain dari APP_URL
php artisan license:status --domain=pos.contoh.com
php artisan license:status --json          # untuk monitoring/CI

# exit code 0 = aktif, 1 = belum pairing / kedaluwarsa / domain salah
```

Contoh keluaran:

```
Status              AKTIF
Domain              pos.contoh.com
Installation ID     9f2c...
Berakhir            2027-11-29
Sisa hari           365
Heartbeat terakhir  2026-11-29 06:10:02
Sisa grace          —
```

### Cakupan penjagaan lisensi
- **Web** (`RequirePair`): semua route kecuali `/__pair`, `/` (marketing),
  `/docs`, `/blog`, `/portal`, dan aset publik.
- **API v1** (`RequirePairApi`): semua endpoint butuh lisensi valid.
  Hanya `/api/v1/webhooks/*` yang dikecualikan agar callback pembayaran
  tidak menggantung saat lisensi sedang bermasalah. Klien menerima
  `403 {"code":"LICENSE_REQUIRED"}`.


---

## 11. Backup Strategy

### Database backup (daily, via scheduler di `routes/console.php` + cron sistem):

```bash
0 2 * * * mysqldump -u root -p'password' pos_retail | gzip > /var/backups/posretail-$(date +\%Y\%m\%d).sql.gz
```

### File backup:
- `storage/app/` — uploads, logo, lock.json
- `.env` — environment config

---

## 12. Monitoring

- **Queue**: `php artisan queue:monitor`
- **Failed jobs**: `php artisan queue:failed`
- **Logs**: `tail -f storage/logs/laravel.log`
- **Supervisor**: `supervisorctl status`

---

## 13. Update / Rilis Baru di Server

Alur update rutin setelah `git push` dari lokal. **Urutannya penting**: clear cache → (opsional) migrate → rebuild cache.

### 13.1 Update standar (VPS + SSH)

```bash
cd /var/www/pos-retail

# 0. (Opsional) mode maintenance saat jam sepi
php artisan down --retry=60

# 1. Ambil kode terbaru
git pull origin main

# 2. Hanya jika composer.lock berubah
composer install --no-dev --optimize-autoloader

# 3. Hanya jika package-lock.json / resources/ berubah
npm ci && npm run build

# 4. Hanya jika ada migration baru
php artisan migrate --force

# 5. Bersihkan lalu bangun ulang cache
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Muat ulang worker (agar kode lama tidak nyangkut di memori)
php artisan queue:restart

# 7. Selesai
php artisan up
```

Catatan:
- **Rilis PWA (manifest/sw/Blade/CSS public) tidak butuh** `composer install`, `npm run build`, atau `migrate` — cukup langkah 1, 5, 6.
- Jika OPcache diset `opcache.validate_timestamps=0`, reload PHP-FPM setelah deploy:
  `systemctl reload php8.3-fpm`
- Jangan pernah `git pull` sebagai `root`; pakai user deploy, lalu rapikan permission:
  `chown -R www-data:www-data storage bootstrap/cache`

### 13.2 Update tanpa SSH (cPanel / File Manager)

1. Buka **Terminal** cPanel (kalau tersedia) dan jalankan blok 13.1.
2. Kalau tidak ada Terminal, unggah ZIP rilis via File Manager lalu timpa folder, **kecuali**:
   `.env`, `storage/`, `public/storage`, `database/*.sqlite`.
3. Hapus isi cache secara manual:
   - `storage/framework/views/*.php`
   - `bootstrap/cache/*.php` (kecuali `packages.php`/`services.php` bila diminta)
4. Jalankan artisan lewat cron sekali-jalan (lalu hapus cron-nya):
   ```bash
   /usr/local/bin/php /home/USER/pos-retail/artisan optimize:clear
   /usr/local/bin/php /home/USER/pos-retail/artisan view:cache
   ```

### 13.3 Khusus PWA

- Setiap mengubah `public/sw.js`, **naikkan** `CACHE_NAME` (sekarang `pos-retail-v7`). Tanpa itu, HP user bisa tetap memakai service worker lama.
- Pastikan Nginx mengirim `Cache-Control: no-cache` untuk `/sw.js` dan `/manifest.json` (lihat blok Nginx di bagian 5).
- Kalau pakai **Cloudflare**, buat Page Rule / Cache Rule: *bypass cache* untuk `/sw.js` dan `/manifest.json`, lalu **Purge Everything** setelah deploy.
- Aplikasi hanya installable di **HTTPS** (atau `localhost`). Cek di DevTools → **Application → Manifest** (harus tanpa error) dan **Service Workers** (status *activated*).
- Setelah deploy, user menerima versi baru saat reload; toast "Versi baru tersedia · Muat ulang" muncul di dashboard.

### 13.4 Rollback cepat

```bash
cd /var/www/pos-retail
git log --oneline -5              # cari commit terakhir yang stabil
git checkout <commit-sha> -- .    # atau: git reset --hard <commit-sha>
php artisan optimize:clear && php artisan view:cache
php artisan queue:restart
```

Jika rilis berisi migration, rollback kode **tidak** membatalkan skema DB. Ambil backup dulu:
`mysqldump -u root -p pos_retail | gzip > /var/backups/posretail-$(date +%F-%H%M).sql.gz`

### 13.5 CMS & permission baru (instalasi lama)

Rilis CMS White Label menambah tabel `cms_*` (via `migrate --force` biasa)
dan permission `website`/`brand-manage`/`license-manage`. Untuk instalasi
yang sudah berjalan (seeder utama me-truncate, jadi jangan di-rerun),
jalankan seeder non-destruktif:

```bash
php artisan db:seed --class=CmsPermissionSeeder --force
```

Lalu isi brand pertama via admin: **Website & Brand → Identitas Brand**.

---

## 14. CMS & Brand (White Label) — operasional buyer

- Brand global diisi di admin (**Website & Brand → Identitas Brand**),
  bukan via `.env` — satu-satunya sumber kebenaran adalah tabel
  `system_settings` (`outlet_id IS NULL`). Override per-outlet untuk
  kunci brand diabaikan oleh desain.
- Konten publik: `/halaman/{slug}`, `/artikel/{slug}` (butuh
  `cms_enabled=1` di Pengaturan Website; mati = 404, POS tetap jalan).
- Media: unggah di **Unggah Media** (maks 5 MB, gambar besar diperkecil
  otomatis). File yang dirujuk konten published/brand tidak bisa dihapus.
- Flutter membaca brand dari `GET /api/v1/brand` (publik, license-gated).
  Ganti ikon/package-name/splash = build-time per brand
  (lihat `docs/FLUTTER_BRANDING.md`).
- Lisensi: `docs/LICENSE_BUSINESS_RULES.md`. Status di admin
  (**Website & Brand → Status Lisensi**) atau `php artisan license:status`.

---

## 15. Mode SaaS (database-per-tenant) — jualan multi-toko

Satu instalasi melayani banyak perusahaan: tiap tenant = 1 database MySQL +
1 user MySQL khusus (least-privilege via procedure DEFINER-root).
Detail arsitektur: `docs/DATABASE_PER_TENANT.md`, `docs/CENTRAL_IDENTITY.md`;
runbook jualan: `docs/SAAS_LAUNCH_CHECKLIST.md`.

### 15.1 Environment (tambahan di atas §2)

```env
APP_URL=https://domain.id
SAAS_CENTRAL_DOMAIN=domain.id
CENTRAL_DB_HOST=127.0.0.1
CENTRAL_DB_PORT=3306
CENTRAL_DB_DATABASE=saas_central
CENTRAL_DB_USERNAME=saas_central
CENTRAL_DB_PASSWORD=***
# Akun provisioning (hanya EXECUTE 2 procedure, tanpa GRANT/CREATE USER)
PROVISION_DB_HOST=127.0.0.1
PROVISION_DB_PORT=3306
PROVISION_DB_USERNAME=saas_provisioner
PROVISION_DB_PASSWORD=***
# Billing (kosong = invoice manual; terisi = auto-billing)
SAAS_WEBHOOK_SECRET=
MIDTRANS_SERVER_KEY=
```

### 15.2 Setup sekali saja

```bash
# 1. Database central + procedure (sebagai root, per server MySQL;
#    DROP+CREATE menghapus GRANT -> re-grant EXECUTE ke saas_provisioner)
mysql -u root -p < docs/saas_procedures.sql

# 2. Skema central + data acuan (plans starter/pro/business, roles)
php artisan saas:migrate-central --force
php artisan db:seed --class='Database\Seeders\SaasSeeder' --force

# 3. Superadmin panel /saas (guard terpisah dari admin toko)
php artisan saas:create-superadmin ops@domain.id --name Ops

# 4. Pre-flight (FAIL=0 wajib sebelum jualan)
php artisan saas:launch-check
```

> **APP_KEY final sebelum tenant pertama.** Kredensial DB tiap tenant
> dienkripsi `Crypt` (`APP_KEY` + domain). Ganti APP_KEY setelah tenant ada
> = semua koneksi tenant rusak. Sama seperti larangan `key:generate`
> pasca-pairing di §10.

### 15.3 Infra produksi

- Wildcard DNS `*.domain.id` → server ini + TLS (tenant = subdomain).
- Queue worker wajib (`queue:work --tries=3`) — provisioning + job tenant
  bersifat async; tanpa worker, tenant stuck `pending`.
- Scheduler: `* * * * * php artisan schedule:run` (backup mingguan per
  tenant, `saas:collect-usage` harian 01:15 untuk snapshot kuota).
- Lisensi file (§10) **tidak dipakai** di request bertenant — otoritasnya
  langganan (`CheckSubscription`: trial/grace habis → 402, data utuh).

### 15.4 Update (§13 + langkah tenant)

Setelah langkah 13.1 biasa, migrasi central lalu tenant:

```bash
php artisan saas:migrate-central --force
php artisan saas:tenant-migrate            # default: semua tenant active
# atau: php artisan saas:for-each-tenant <command>   # command per tenant
php artisan optimize:clear && php artisan config:cache && php artisan view:cache
php artisan queue:restart && php artisan up
```

Backup per tenant: `php artisan saas:backup-tenant {slug} --encrypt --keep=14`
(lihat `docs/BACKUP_RESTORE.md`); pindah server: `saas:move-tenant`.

---

## Environment Variables Reference

| Variable | Default | Deskripsi |
|---|---|---|
| `APP_NAME` | `POS Retail` | Nama aplikasi |
| `APP_ENV` | `production` | Environment |
| `APP_DEBUG` | `false` | Debug mode |
| `APP_URL` | — | URL production (wajib diisi) |
| `DB_CONNECTION` | `mysql` | Database driver |
| `DB_HOST` | `127.0.0.1` | Host database |
| `DB_PORT` | `3306` | Port database |
| `DB_DATABASE` | `pos_retail` | Nama database |
| `DB_USERNAME` | — | User database |
| `DB_PASSWORD` | — | Password database |
| `QUEUE_CONNECTION` | `database` | Queue driver |
| `SESSION_DRIVER` | `database` | Session storage |
| `SANCTUM_STATEFUL_DOMAINS` | — | Domain SPA auth |
| `SANCTUM_TOKEN_EXPIRATION` | `43200` | Umur token API (menit) |
| `CORS_ALLOWED_ORIGINS` | `https://kasir.toko.id` (WAJIB eksplisit) | CORS origins |
| `SESSION_SECURE_COOKIE` | `true` (WAJIB di produksi HTTPS) | Cookie Secure |
| `SESSION_LIFETIME` | `720` | Umur sesi (menit) |
| `MARKETPLACE_WEBHOOK_TOKEN` | wajib diisi | Token webhook marketplace |
| `MAIL_MAILER` | `log` | Mail driver |
| `MAIL_HOST` | — | SMTP host |
| `MAIL_PORT` | — | SMTP port |
| `MAIL_USERNAME` | — | SMTP username |
| `MAIL_PASSWORD` | — | SMTP password |
| `MAIL_FROM_ADDRESS` | — | From email |
| `LICENSE_SERVER_URL` | `https://whitelabel.co.id` | License server |
| `LICENSE_DEV_BYPASS` | `false` | Bypass license (prod: false) |
