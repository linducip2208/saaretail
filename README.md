# POS Retail

**Sistem Point of Sale untuk Toko Ritel** — aplikasi kasir + admin Tillora terintegrasi untuk mengelola toko ritel modern.

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql)
![TailwindCSS](https://img.shields.io/badge/TailwindCSS-4.x-06B6D4?logo=tailwindcss)
![Flutter](https://img.shields.io/badge/Flutter-Android-02569B?logo=flutter)
![License](https://img.shields.io/badge/License-Proprietary-red)

---

## Overview

POS Retail adalah sistem manajemen toko ritel lengkap yang mencakup:

- **Admin Panel (Web)** — dashboard, manajemen produk, stok, customer, supplier, laporan
- **Kasir App (Android / Flutter)** — scan barcode, transaksi, cetak struk, hold order
- **Multi-Outlet** — kelola banyak cabang dari satu dashboard
- **CRM & Loyalty** — poin, membership tier, reward otomatis
- **Supplier & Purchasing** — purchase order, penerimaan barang, hutang supplier

> **Kasir App (Flutter):** source code aplikasi kasir Android berada di repo terpisah
> [`posretailflutter`](https://github.com/linducip2208/posretailflutter),
> terhubung ke backend ini lewat **API v1** (`/api/v1`).
> Kontrak endpoint didokumentasikan di [`docs/API.md`](docs/API.md).

---

## Tech Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 13, PHP 8.3+ |
| Admin Panel | Tillora (Blade + Bootstrap, satu UI) |
| Frontend | TailwindCSS 4, Vite 8 |
| Database | MySQL 8 / MariaDB 10.11+ |
| Cache & Queue | Redis (opsional) |
| Kasir App | Flutter (Android) |
| Fonts | Inter, Instrument Sans, JetBrains Mono |

---

## Quick Start

```bash
# 1. Clone repository
git clone <repo-url> pos-retail
cd pos-retail

# 2. Install dependencies
composer install
npm install
npm run build

# 3. Setup environment
cp .env.example .env
php artisan key:generate

# 4. Edit .env — set database credentials
# DB_CONNECTION=mysql
# DB_DATABASE=pos_retail
# DB_USERNAME=root
# DB_PASSWORD=

# 5. Migrate & seed (fresh DB: seluruh rantai migrasi terurut,
# tanpa snapshot — `php artisan migrate` harus hijau dari nol)
php artisan migrate --force
php artisan db:seed --force

> Catatan DB lama/drift: bila `migrate` gagal karena tabel yang sudah
> ada di luar migrasi (mis. `Table 'x' already exists`), migrasi
> `Schema::create` di project ini sudah idempoten (guard `hasTable`).
> Periksa `php artisan migrate:status`, lalu jalankan ulang `migrate`.
> Jangan `migrate:fresh` di database berisi data tanpa backup.

# 6. Create storage symlink
php artisan storage:link

# 7. Start dev server
php artisan serve --host=127.0.0.1 --port=8765
```

Akses aplikasi di **http://127.0.0.1:8765/app** (login → dashboard Tillora).
Seluruh `GET /admin/*` yang dikenal dialihkan otomatis ke padanan `/app/*` (kompatibilitas: login, struk, image-progress, + peta puluhan path lama; unknown path → `/app`) — panel admin lama dihapus penuh (provider, view, CSS, + paket composer Filament dibuang;
notifikasi memakai `App\Notifications\OperationalAlert`).

---

## Features

### Kasir / Point of Sale
- Barcode scanner (via kamera / Bluetooth barcode gun)
- Keranjang belanja dengan hold & recall transaksi
- Multiple payment methods (tunai, QRIS, kartu, split payment)
- Diskon per item & per transaksi (percentage / nominal)
- Cetak struk thermal (ESC/POS) via Bluetooth / Wi-Fi
- Refund & return transaksi

### Manajemen Produk & Inventori
- Master produk dengan variant (warna, ukuran, SKU)
- Barcode generation & print
- Kategori & brand management
- Unit of measure (pcs, box, kg, liter, dll.)
- Stok multi-outlet dengan transfer antar gudang/cabang
- Stock opname periodik dengan approval
- Low stock alert otomatis
- Stock movement log (in, out, transfer, adjustment)

### Customer & Loyalty
- Database customer dengan riwayat transaksi
- Customer grouping (member, reseller, wholesale)
- Poin otomatis per transaksi
- Membership tier (Silver, Gold, Platinum)
- Loyalty reward redemption
- Customer communication log

### Supplier & Purchasing
- Supplier database dengan kontak & terms
- Purchase order workflow
- Penerimaan barang (goods receipt)
- Hutang supplier tracking
- Supplier performance report

### Multi-Outlet
- Kelola banyak outlet / cabang dalam satu sistem
- Dashboard per outlet & konsolidasi
- Transfer stok antar outlet
- Perbandingan performa outlet

### Laporan
- Laporan penjualan harian / mingguan / bulanan
- Best seller & slow moving products
- Profit margin per produk / kategori
- Laporan kasir (shift summary)
- Laporan stok & stock opname
- Export PDF & Excel

### Role-Based Access Control
- Owner — full access + dashboard konsolidasi
- Manager — kelola stok, harga, supplier, laporan
- Admin — input data master, kelola customer
- Kasir — POS transaksi saja (terbatas)
- Setiap aksi tercatat di audit log

---

## Documentation

| Dokumen | Path |
|----------|------|
| Product Requirements | [docs/PRD.md](docs/PRD.md) |
| Entity Relationship Diagram | [docs/ERD.md](docs/ERD.md) |
| Architecture Guide | [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) |
| Deployment Guide | [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) |
| API Documentation | [`docs/API.md`](docs/API.md) + UI di `/docs/api` |

---

## Demo Accounts

| Role | Email | Password | Scope |
|------|-------|----------|-------|
| Owner | owner@pos-retail.test | password | Full access, semua outlet |
| Manager | manager@pos-retail.test | password | Stok, harga, supplier, laporan |
| Admin | admin@pos-retail.test | password | Master data, customer |
| Kasir | kasir@pos-retail.test | password | POS transaksi (outlet 1) |
| Gudang | gudang@pos-retail.test | password | Inventori, stok, transfer |

> **Login:** [http://127.0.0.1:8765/login](http://127.0.0.1:8765/login)

---

## Deployment

Lihat panduan deployment lengkap di [DEPLOYMENT.md](DEPLOYMENT.md) untuk:
- Server requirements & setup
- Nginx configuration
- Supervisor for queue workers & scheduler
- MySQL backup cron
- SSL via Certbot
- Post-deploy checklist

---

## Scheduler / Automation

Didefinisikan di `routes/console.php` (cron `* * * * * php artisan schedule:run` atau Supervisor `schedule:work` — lihat [DEPLOYMENT.md](DEPLOYMENT.md)):

| Command | Schedule | Deskripsi |
|---------|----------|-----------|
| `pos:send-notifications` | Setiap 5 menit | Kirim notifikasi pending dari queue |
| `pos:update-promos` | Setiap jam | Aktivasi/nonaktivasi promo & voucher sesuai periode |
| `pos:escalate-overdue` | Setiap jam | Eskalasi order lewat jatuh tempo (tandai batal) |
| `pos:backup-database` | Harian 02:00 | mysqldump ke `storage/backups` (file `.sql`, retensi 30 file) |
| `seo:indexnow` | Harian 02:45 | Submit URL ke IndexNow (Bing, Yandex, dll) |
| `pos:cloud-backup` | Harian 03:00 | Backup database + upload ke cloud storage (S3/DigitalOcean Spaces) |
| `seo:google-index` | Harian 03:00 | Notifikasi Google Indexing API untuk URL yang berubah |
| `pos:archive-data` | Harian 04:00 | Arsip/purge audit log & notifikasi lama |
| `pos:check-expiry` | Harian 06:00 | Cek tanggal kedaluwarsa produk + kirim alert |
| `pos:auto-po` | Harian 07:00 | Auto-generate purchase order untuk produk di bawah stok minimum |
| `pos:send-daily-report` | Harian 07:00 | Ringkasan laporan harian + file XLSX |
| `pos:send-reminders` | Harian 08:00 | Reminder stok menipis & order pending |
| `pos:birthday-rewards` | Harian 08:30 | Poin loyalty untuk pelanggan yang ulang tahun |
| `sanctum:prune-expired` | Harian 01:30 | Hapus token API kedaluwarsa (>24 jam) |

---

## License

Proprietary. Source code dilindungi License v3 (whitelabel.co.id).

Dilarang mendistribusikan ulang, memodifikasi, atau menggunakan source code ini tanpa izin tertulis.
