# SaaS Final Audit — Tillora POS Retail (v2.14.0 baseline)

Tanggal: 2026-12-04. Database aktif: `saas_central` (fresh, 104 tabel tenant baseline).
`pos_retail` tidak dipakai (disentuh pun tidak) per instruksi.

## 1. Arsitektur berjalan (terverifikasi)

- Laravel 13.8, PHP 8.3, Sanctum 4, MySQL 8.4. Tanpa paket tenancy
  (`stancl/tenancy`, `spatie/laravel-multitenancy` tidak ada; grep 0 hit).
- 89 model di `app/Models`, 52 controller (23 web + 26 `Api/V1` + base),
  72 migrasi tenant di `database/migrations`, 19 console command,
  216 file PHP di `app/`. Tidak ada `app/Jobs/`.
- Auth: guard `web`/`api` (Sanctum, model `User`) + `customer` (portal,
  model `Customer`). Login web via closure + `throttle:10,1`.
- Isolasi = **row-level per outlet** (`OutletScope`, `MultiOutletScope`,
  `user_outlet` pivot, `OrderPolicy`), bukan per tenant/database.
- Lisensi v3 whitelabel (1 domain = 1 instalasi, lock AES-256-GCM +
  HKDF(APP_KEY+domain), heartbeat 24 jam / grace 7 hari). Bukan langganan SaaS.
- Queue default `database`, schedule 14 tugas, cache/session `database`/`file`.
- Baseline hijau: **414 passed / 0 failed / 1835 assertions** (sqlite `:memory:`).

## 2. Temuan per area

| Area | Status | Catatan |
|---|---|---|
| POS/kasir, split-bill, idempotency | OK | `CheckoutService`, `OrderIdempotencyTest`, `SplitBillTest` hijau |
| Inventory/purchasing/transfer/opname | OK | guard status API+web selaras (v2.14.0) |
| CRM/loyalty/promo | OK | `PromoVariantLoyaltyTest` hijau |
| Multi-outlet | OK (satu DB) | `ApiOutletIsolationTest`, `ExportOutletIsolationTest` hijau |
| Keuangan/jurnal | OK | `JournalService` + filter order_split/return/payment |
| CMS/white-label | OK (satu brand) | 1 brand global (`system_settings` outlet NULL) |
| Flutter API v1 (~80 endpoint) | OK | `MobileParityApiTest` hijau; `GET /brand` publik |
| SaaS/tenant/central DB | **BELUM ADA** | 0 tabel, 0 model, 0 middleware, 0 job |
| Provisioning otomatis | **BELUM ADA** | tidak ada `tenants:create`, job, atau server registry |
| Subscription/billing | **BELUM ADA** | tidak ada plan/subscription/invoice |
| Superadmin SaaS | **BELUM ADA** | hanya admin toko (`/app`) |
| Backup/restore per tenant | **BELUM ADA** | `BackupDatabase`/`CloudBackup` single-DB |
| Migrasi per tenant | **BELUM ADA** | `migrate` buta terhadap banyak DB |

## 3. Keputusan arsitektur SaaS (mengikat)

1. Satu perusahaan = satu tenant = satu database MySQL
   (`retail_tenant_{id}`) + satu user MySQL khusus (`rt_{id}_user`).
2. Central DB (`saas_central`) hanya metadata SaaS; tidak menyimpan
   transaksi tenant. Nama tabel central yang tabrakan dengan tenant
   (`payments`, `audit_logs`) diberi prefix `subscription_`/`saas_`
   agar mode single-DB (dev/test) tetap jalan.
3. Migrasi central di `database/saas-migrations` (di luar autoload
   `database/migrations` agar suite 414 tetap hijau); migrasi tenant =
   72 file eksisting, dijalankan per tenant oleh `saas:tenant-migrate`.
4. Resolusi tenant: subdomain → `tenant_domains` → tenant aktif;
   fallback header `X-Tenant-Slug` untuk klien tepercaya; konteks
   terautentikasi untuk API. `tenant_id` dari client tidak dipercaya.
5. Kredensial tenant dienkripsi (`Crypt`, envelope `APP_KEY+domain`),
   tidak pernah ke log/response/browser; akun provisioning terpisah.
6. Lisensi v3 dipertahankan untuk instalasi tunggal legacy; request
   bertenant memakai langganan (bukan file lock).
