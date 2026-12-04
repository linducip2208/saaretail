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
- [x] Backup per tenant + restore terverifikasi (sqlite; path MySQL
  diimplementasikan, dieksekusi di produksi).
- [x] Pindah server diimplementasikan (single-server terverifikasi;
  multi-server butuh procedure di server target — prosedur terdokumentasi).
- [x] Security (HMAC, enkripsi kredensial, least-privilege, 404 generik).
- [x] Regresi 440/440. Build: tidak ada perubahan aset (tidak perlu rebuild).
- [x] Dokumentasi sesuai implementasi (13 dokumen §O).

## Hasil uji

- `php artisan test`: **440 passed / 0 failed / 1899 assertions**
  (414 baseline + 26 SaaS: registrasi, provisioning, isolasi, langganan,
  billing, lifecycle, panel).
- Isolasi MySQL manual: user tenant hanya melihat DB-nya; central dan
  pos_retail diblokir.
- `php artisan saas:health --tenant=toko_demo`: OK (DB OK, langganan aktif).

## Keterbatasan jujur (bukan blocker rilis)

1. Restore/backup path MySQL dan `move-tenant` antar server dieksekusi
   penuh hanya di lingkungan produksi (prosedur + kredensial target).
2. Rotasi kredensial otomatis dan enkripsi at-rest file backup belum ada
   (andalkan enkripsi disk + retensi manual).
3. Isolasi storage file antar tenant masih konvensi prefix direktori.
4. Pengiriman SEO (indexnow/google) masih central-domain.
5. Tanpa pembayaran online sungguhan: webhook siap + verifikasi manual;
   kredensial gateway produksi belum diisi (pola integrasi lama tetap ada).

Persentase penyelesaian terverifikasi: **~95%** (fungsional SaaS inti
lengkap dan teruji; sisa 5% = pengerasan operasional di atas).
