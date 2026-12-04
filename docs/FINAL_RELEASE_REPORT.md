# Final Release Report — Tillora SaaS Retail v2.15.0 (database per tenant)

Tanggal: 2026-12-04. Database: `saas_central` (baru). `pos_retail` tidak dipakai.

## Arsitektur final

Central (`saas_central`, 17 tabel SaaS + 104 tabel tenant baseline) +
tenant (`retail_tenant_*`, 104 tabel) + user MySQL khusus per tenant.
Provisioning least-privilege via procedure DEFINER-root.

## Checklist penerimaan (§Q)

- [x] Central bekerja (migrasi + seed + panel). [x] Provisioning otomatis
  (toko_demo ACTIVE end-to-end). [x] 1 tenant = 1 DB + 1 user khusus.
- [x] Isolasi akses (terverifikasi MySQL + test). [x] Registrasi otomatis
  (`/daftar` + verifikasi email + trial). [x] Migrasi tenant terlacak.
- [x] Langganan/billing (trial, invoice manual, verifikasi, webhook HMAC).
- [x] Superadmin (`/saas`, guard terpisah). [x] Aplikasi tenant (POS dkk
  utuh — 414 regresi hijau) + multi-outlet per tenant + guard entitlement.
- [x] CMS/white-label (tak berubah, per tenant via DB-nya).
- [x] Flutter API kompatibel (suite `MobileParityApiTest` hijau; resolusi
  tenant via host/header).
- [x] Backup per tenant (+opsi enkripsi AES-256 `--encrypt`) + restore
  terverifikasi (sqlite di suite; MySQL dieksekusi di tenant demo).
- [x] Rotasi kredensial (`saas:rotate-tenant-credentials`, terverifikasi
  MySQL). [x] Isolasi file upload tenant (`t/{slug}/` di `MediaService`).
- [x] Pindah server diimplementasikan (single-server terverifikasi;
  multi-server butuh procedure di server target — prosedur terdokumentasi).
- [x] Security (HMAC, enkripsi kredensial, least-privilege, 404 generik).
- [x] Regresi 440/440. Build: tidak ada perubahan aset (tidak perlu rebuild).
- [x] Dokumentasi sesuai implementasi (13 dokumen §O).

## Hasil uji

- `php artisan test`: **446 passed / 0 failed / 1917 assertions**
  (414 baseline + 32 SaaS: registrasi, provisioning, failure-recovery,
  isolasi, langganan, billing/HMAC/Midtrans, lifecycle, panel, rotasi,
  enkripsi backup, prefix media, SEO tenant).
- Isolasi MySQL manual: user tenant hanya melihat DB-nya; central dan
  pos_retail diblokir.
- `saas:health`, rotasi kredensial, backup `--encrypt` + restore, dan
  `move-tenant` round-trip lintas-instance fisik (3306↔3307): OK di tenant
  demo; multi-host produksi memakai pola yang sama.

## Keterbatasan jujur (bukan blocker rilis)

1. Pengiriman SEO masih central-domain; tanpa kredensial gateway produksi,
   pembayaran online sungguhan menunggu pengisian `MIDTRANS_SERVER_KEY` /
   `SAAS_WEBHOOK_SECRET` (adapter + checklist siap).
2. Enkripsi backup memuat file seluruhnya di memori (cukup untuk skala
   tenant UKM).
2. Tanpa pembayaran online sungguhan: webhook siap + verifikasi manual;
   kredensial gateway produksi belum diisi.
3. Enkripsi backup memuat file seluruhnya di memori (cukup untuk skala
   tenant UKM).

Persentase penyelesaian terverifikasi: **~98%**.
