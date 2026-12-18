# INSTALLATION GUIDE — SAAS CORE

## Prasyarat
- PHP 8.3+ dengan ekstensi standar Laravel (pdo_mysql/sqlite, mbstring, openssl, gd, zip).
- Composer 2, Node.js 20+ & npm.
- MySQL 8 (produksi) atau SQLite (dev/test).

## Langkah
```bash
composer install
cp .env.example .env
php artisan key:generate
# isi kredensial DB & CENTRAL_DB_* di .env
npm install
npm run build
php artisan migrate --force
php artisan saas:migrate-central
php artisan db:seed --class=Database\\Seeders\\SaasSeeder --force
php artisan saas:launch-check
```

## Akun & akses awal
```bash
# buat superadmin panel /saas
php artisan saas:create-superadmin --name="Super Admin" --email=admin@example.com --password=RAHASIA
# opsional buat tenant manual
php artisan saas:create-tenant --company="PT Contoh" --slug=pt_contoh --email=owner@contoh.test --plan=starter
```
Login: `/login` (tenant owner/staff) atau `/saas/masuk` (superadmin).

## Verifikasi
```bash
php artisan test --compact
php artisan saas:health
```

Lihat `ENVIRONMENT.md` untuk daftar variabel tanpa nilai rahasia, dan
`docs/DEPLOYMENT.md` untuk setup Nginx/PHP-FPM/MySQL procedure provisioning.
