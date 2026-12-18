## MASTER EXECUTION — progres (2026-12-06, v2.22.3)

- [x] Fase 1 Identitas pusat: `global_users` + `tenant_memberships` +
      `tenant_invitations` + `global_password_resets` (migrasi 000011);
      guard `central` + broker password terpisah; TOTP tanpa dependensi.
- [x] Login satu domain PRG: email+password → `/lanjut` → auto-masuk/picker;
      migrasi-malas akun lama; lockout; suspend; verifikasi email;
      sesi tenant + cookie; otoritas sesi+membership (`EnsureTenantSession`
      + cek suspend).
- [x] Registrasi `/daftar` → identitas + membership owner + verifikasi.
- [x] Undangan anggota (buat/batal/terima) + sinkron direktori.
- [x] Lupa password + reset (broker central); MFA kelola/verifikasi;
      keluar dari semua perangkat; audit auth.
- [x] API login kompatibel: 1 tenant → token; multi → 409 + daftar;
      header asing → 403. Flutter: pemilih toko + header opsional.
- [x] Isolasi file upload per tenant (`TenantFiles::dir('t/{slug}/...')`).
- [x] Kanonis URL: `/register` → `/daftar`; `/platform/*` → `/saas/*`.
- [x] Fase 2: browser QA 9/9 hijau di 3 viewport (desktop/tablet/mobile,
      `tests/Browser/tillora-qa.js` + `qa-{tablet,mobile}.log`); suite penuh
      504/504 hijau v2.24.0 (isolasi sqlite per-proses + audit keamanan + PRD).
- [ ] Fase 2 sisa: audit modul retail menyeluruh per PRD → v2.23.0 tutup
      2 gap (catatan item, foto varian); v2.24.0 tutup 2 lagi (email struk,
      aging hutang). Sisa jujur di `docs/audit/PRD_GAP_ANALYSIS.md`:
      harga/outlet, batch-FEFO, label barcode, segmentasi — butuh
      Flutter/keputusan produk.
- [x] Fase 3: audit keamanan (IDOR diaudit-bersih; secrets MySQL keluar dari
      argv via `MysqlCnf`; upload diperketat: ekstensi-dari-MIME, verifikasi
      base64, deteksi SVG dari konten + prefix tenant). v2.22.3.
- [ ] Fase 4: gateway produksi (butuh kredensial), keystore, uji HP fisik.

## P0 — User & password ga bisa masuk (SELESAI 2026-12-05, v2.19.0–v2.20.0)

Login web kini SATU DOMAIN, cukup email + password (tanpa kode toko,
tanpa subdomain): backend mencari toko via direktori pusat
(`tenant_user_index`, migrasi `000010`, sinkron harian
`saas:collect-usage` + oportunistik saat login), pindai bila basi, lalu
fallback database tunggal. Cookie `tenant_slug` mengingat pilihan toko.
Terbukti live: apex → `/app` + cookie terset.

Akun demo dev (tenant `asap_uji` + `toko_demo`, password `password`):
owner/manager/admin/kasir/gudang `@pos-retail.test`; owner asli
`owner@asap.local` (Rahasia123!) & `owner@tokodemo.test` (reset bila perlu);
superadmin `/saas/masuk`: `superadmin@pos-retail.test` / `password`.

Rincian perbaikan sebelumnya:

Gejala awal: login kasir (Flutter) ke tenant gagal.

Penyebab yang teridentifikasi (SEBAGIAN DIPERBAIKI 2026-12-05):
1. **Password owner tenant acak & tidak diketahui** — ✅ diperbaiki:
   `saas:reset-tenant-owner-password {tenant} [--password=]` (+ tes).
   Terbukti: reset → `POST /api/v1/login` + header `X-Tenant-Slug`
   → 200 + token (asap_uji, diuji live via `artisan serve`).
2. **Subdomain tenant tidak resolve di dev** — Windows tanpa wildcard.
   → Solusi dev: tambah baris per tenant di `hosts` ATAU pakai URL kustom
   + header `X-Tenant-Slug` (backend + Flutter sudah dukung).
3. **Skema Flutter hardcoded https** — ✅ diperbaiki: field "URL kustom
   (opsional)" di layar Pilih Toko (mendukung
   `http://10.0.2.2:8000/api/v1` untuk emulator). Login di HP fisik tetap
   butuh domain publik + TLS yang valid.
4. **Brand-check selalu gagal** — ✅ diperbaiki: `/api/v1/brand` kini
   mengirim `data.name` (alias), Flutter fallback ke `business_name`.
   Terbukti live: `GET /api/v1/brand` → `data.name` terisi.

Verifikasi login (acuan):
```bash
php artisan saas:reset-tenant-owner-password asap_uji --password=Rahasia123!
php artisan serve --host=127.0.0.1 --port=8765
curl -X POST http://127.0.0.1:8765/api/v1/login -H "X-Tenant-Slug: asap_uji" \
  -H "Content-Type: application/json" \
  -d '{"email":"owner@asap.local","password":"Rahasia123!"}'
# → 200 + token
```

## P1 — Fungsional

- [ ] Flutter: layar khusus untuk code kuota (`TRANSACTION_LIMIT_REACHED` /
      `STORAGE_LIMIT_REACHED`) — saat ini hanya pesan generik.
- [x] Panel plan: form tambah + ubah bisa edit batas transaksi/storage (v2.22.1).
- [ ] Uji HP fisik (lihat `docs/PHYSICAL_TEST_CHECKLIST.md` di repo Flutter).
- [ ] Keystore rilis Android untuk `com.saaposretail.saapos`.

## P2 — Operasional produksi

- [ ] Isi `SAAS_WEBHOOK_SECRET` + `MIDTRANS_SERVER_KEY` (auto-billing).
- [ ] Wildcard DNS `*.domain.id` + TLS; worker + scheduler prod.
- [ ] Procedure `saas_procedures.sql` per server MySQL baru.

## REPOSITORY CORRECTION — POS RETAIL

Koreksi referensi repository POS Retail (2026-12-18):
- [x] Tetapkan **POS Retail** di Product Registry menggunakan repository utama
      `https://github.com/linducip2208/posretail` (slug `pos-retail`, kode `POSRETAIL`).
      Jangan menetapkan SAARetail sebagai POS Retail utama.
- [x] Simpan **SAARetail** (`https://github.com/linducip2208/saaretail`) sebagai
      produk/repository terkait (`is_related_repository=true`,
      `related_to_product_id=pos-retail`, `relation_type=saas_evolution_candidate`,
      `is_tenant_product=false`) sampai keputusan final dibuat.
- [x] Audit perbandingan POS Retail vs SAARetail berbasis bukti (clone/inspeksi read-only):
      lihat `docs/REPOSITORY_CORRECTION_POS_RETAIL_AUDIT.md`.
- [ ] Keputusan final hubungan SAARetail ↔ POS Retail (evolusi SaaS POS Retail / fork /
      dipisah) — menunggu keputusan pemilik produk. Jangan gabung/hapus/ganti sebelum itu.
- [ ] Implementasi kontrak integrasi API Core v1 SAAS CORE di repository `posretail`
      (setelah keputusan arsitektur).
- [ ] Audit runtime/test suite & browser QA di repository `posretail` dan companion Flutter
      (`posretailflutter`).
- [ ] Evaluasi pemisahan repository SAAS CORE dari SAARetail bila diputuskan.
- [ ] Pastikan tidak ada duplikasi source code jangka panjang antara POS Retail dan
      SAARetail (saat ini 1.066 file identik dari 1.189 file bersama).
