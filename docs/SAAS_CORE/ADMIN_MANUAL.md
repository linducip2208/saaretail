# ADMIN MANUAL — Admin Platform `/saas`

Akses: `GET /saas/masuk` dengan akun `saas_users` role `superadmin`.
Alias URL: `/platform` dan `/admin/platform/*` → `/saas/*`.

## 1. Dashboard (`/saas`)
- Total/aktif/pending tenant, job provisioning gagal, pendapatan lunas, invoice pending.
- Status TCP server database (reachable/tidak).
- Daftar tenant terbaru.

## 2. Tenant (`/saas/tenants`)
- Daftar + pencarian halaman detail tenant: domain, koneksi DB (tanpa password), langganan,
  pemakaian vs batas plan, status backup, log provisioning, status migrasi, riwayat status.
- Aksi superadmin:
  - **Ulangi provisioning** (job baru).
  - **Suspend** (tenant 404 untuk request, data tidak dihapus) / **Aktifkan kembali**.
  - **Arsipkan** → status `archived`; **Ajukan penghapusan** → `deletion_pending`.
    Penghapusan fisik database tidak otomatis (perlu prosedur terpisah).
  - **Ganti langganan** (plan + siklus monthly/quarterly/yearly).
  - **Produk & Entitlement**: aktifkan/nonaktifkan produk untuk tenant.
  - **Lisensi**: terbitkan lisensi produk + batas perangkat + masa berlaku.

## 3. Produk (`/saas/products`)
- Daftar produk registry: slug, kategori, versi, status, jumlah tenant.
- Tambah produk baru (slug, nama, kategori, versi, api_base_path, app_route, status, docs).
- Ubah status lewat transisi valid:
  `draft → development/published/archived`;
  `published → active/maintenance/deprecated/archived`;
  `active ↔ maintenance/deprecated`; `archived` final (tidak bisa kembali).
- Produk `published/active` dapat diaktifkan untuk tenant (maks sesuai `plans.max_products`).

## 4. Lisensi (`/saas/licenses`)
- Daftar lisensi + jumlah perangkat aktif/batas + tanggal kedaluwarsa.
- Aksi: perpanjang (1 tahun), suspend, cabut; cabut perangkat via endpoint
  `POST /saas/licenses/{license}/devices/{device}/revoke`.

## 5. Server DB (`/saas/servers`)
- Tambah/ubah server MySQL tenant: host, port, kapasitas, default, aktif.

## 6. Plan (`/saas/plans`)
- Buat/ubah plan: harga bulanan/tahunan, trial, batas outlet/user/produk/storage/transaksi,
  entitlement fitur (`pos`, `inventory`, `crm`, dll).

## 7. Billing (`/saas/billing`)
- Buat invoice manual untuk subscription + catat payment pending.
- Verifikasi pembayaran manual → invoice `paid`, langganan aktif, periode diperpanjang.
- Webhook provider: `POST /api/v1/webhooks/saas/{provider}` (HMAC/Midtrans).

## 8. Audit (`/saas/audit`)
- Log `saas_audit_logs`: aksi admin, auth, billing, perubahan status/produk/lisensi.

## 5. Tambahan v1.1 (Admin Platform)

- **Staf & RBAC**: `/saas/staff` (kelola user admin + role + permission); role
  administrator/finance/support/sales/technical_ops/auditor/reseller dengan permission
  granular (`saas.can:*`). Lihat `ADMIN_RBAC_MFA_GUIDE.md`.
- **MFA admin**: `/saas/keamanan` (TOTP + recovery code + riwayat login admin) dan
  challenge `/saas/mfa`.
- **Notifikasi**: `/saas/notifications` (filter status/event).
- **Support Center**: `/saas/support` (tiket, balasan publik/internal, lampiran, assignee,
  status/prioritas, knowledge base). Lihat `SUPPORT_GUIDE.md`.
- **Reseller**: `/saas/resellers` (profil, komisi approve/pay, payout, branding
  white-label). Lihat `RESELLER_GUIDE.md`.
- **Dashboard**: metrik tenant per status, total user/cabang, MRR/ARR, churn, adopsi produk,
  pertumbuhan 6 bulan, monitoring queue/failed jobs/event keamanan/maintenance/backup.
- **Billing**: kupon, pajak, PDF, export CSV, refund/credit note, approve permintaan langganan,
  recurring/dunning (v1.2).
- **Plan & Add-on**: `/saas/plans` mengelola add-on (`feature_key`, `limit_value`, harga);
  `/saas/tenants/{id}` mengaktifkan add-on + menjadwalkan ganti plan.
- **Backup & Restore**: `/saas/backups` (permission `servers.manage`). Lihat `MONITORING_GUIDE.md`.
- **CMS & Leads**: `/saas/cms` (permission `cms.manage`). Lihat `CMS_GUIDE.md`.

## Keamanan admin
- Akses panel mengikuti permission role (`saas.can`); superadmin tetap `*`.
- Semua aksi POST memakai CSRF; jangan bagikan kredensial superadmin.
- Aktifkan MFA untuk semua staf admin.
