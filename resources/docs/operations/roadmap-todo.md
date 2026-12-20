---
title: Roadmap Rilis & TODO Pengembangan
description: Status rilis terkini SAARetail v2.49.0, ringkasan fitur yang sudah selesai, dan daftar TODO/pekerjaan lanjutan yang masih berjalan atau menunggu lingkungan/kredensial eksternal.
order: 2
updated: 2026-12-20
---

Halaman ini merangkum status jujur pengembangan: apa yang sudah selesai dan teruji, serta apa yang masih menjadi TODO.

> Versi saat ini: **v2.49.0** — scope user per cabang/outlet & aplikasi per user, istilah teknis "slug" di UI diganti dengan istilah ramah pengguna (ID Toko/Alamat Toko/Kode/Alamat URL), tema admin `/saas` memakai Metronic, dan dokumentasi publik `/docs` lengkap dengan screenshot asli.

## Baru-baru ini selesai

- **Tema admin Metronic untuk `/saas`** — sidebar fixed, header sticky, dropdown akun, collapse sidebar, drawer mobile, tabel & form konsisten via bridge CSS, serta verifikasi 26 halaman/3 viewport tanpa overflow dan tanpa error console.
- **Dokumentasi publik `/docs`** — portal dokumentasi dengan pencarian, kategori, TOC, screenshot asli, lightbox, halaman kategori, navigasi prev/next, dan demo account dinamis saat mode demo.
- **Layout section landing drag-and-drop** — urutan & visibilitas 13 section bawaan landing di `/saas/cms/landing`.
- **UI operasional 4 vertikal + form builder kontak + QA aksesibilitas landing** — `/app/workspace/vertical/{produk}`, field kontak dinamis, `npm run qa:landing`.
- **API operasional 4 vertikal + governance aset CMS + revisi artikel + redirect manager + security headers**.
- **Analitik UTM/atribusi lead, white-label landing runtime, PWA manifest dinamis, dan sitemap**.
- **Provisioning tenant otomatis saat `/daftar`** — `ProductSubscription` trial + `ProductTenant` DB terisolasi + health check.
- **Domain service vertikal** (`RestoService`, `BengkelService`, `LaundryService`, `ApotekService`) di atas database Product Tenant hasil migrasi.

## Baru-baru ini selesai (v2.49.0)

- [x] **Scope user per toko & aplikasi**: undangan tim (`/app/team/undangan`) dan form pengguna (`/app/team/users`) sekarang memilih cabang/outlet dan aplikasi/produk; undangan menerapkan `user_outlet` + scope aplikasi saat diterima; user yang dibatasi aplikasi mendapat 403 di POS Retail, UI/API vertikal aplikasi lain; owner selalu akses penuh. Test `TenantMemberScopeTest`.
- [x] **Istilah teknis identifier URL di UI diganti**: tenant menjadi **Alamat Toko (subdomain) / ID Toko**, produk/paket menjadi **Kode Produk / Kode Paket**, halaman/artikel menjadi **Alamat URL**, kategori/merek menjadi **Kode**. Nama field dan API internal dipertahankan agar kompatibel; label, placeholder, tabel, pesan validasi, dan dokumentasi pengguna diperbarui.

## TODO / pekerjaan yang masih terbuka

- [ ] **Uji live payment gateway** — Tripay sandbox/production (butuh `TRIPAY_API_KEY`, `TRIPAY_PRIVATE_KEY`, `TRIPAY_MERCHANT_CODE`, dan URL callback HTTPS publik). Saat ini diuji dengan fake HTTP.
- [ ] **SMTP live & email verifikasi nyata** — konfigurasi SMTP produksi dan uji pengiriman email transaksional.
- [ ] **Backup-restore drill MySQL nyata** — uji restore penuh di staging termasuk verifikasi data tenant dan hardening grant database.
- [ ] **Lighthouse & axe penuh + Core Web Vitals lapangan** — QA proxy Playwright landing sudah ada; pengukuran Lighthouse/axe penuh dan field data belum.
- [ ] **Pentest & load test** — pengujian beban dan keamanan menyeluruh.
- [ ] **CSP strict berbasis nonce** — security headers global sudah ada; CSP strict belum diaktifkan.
- [ ] **Verifikasi migrasi MySQL fresh + rollback** di lingkungan bersih/CI.
- [ ] **Isolasi MySQL fisik + async queue worker produksi** untuk provisioning produk vertikal.
- [ ] **Uji browser end-to-end UI vertikal pada MySQL nyata/HP fisik** — test HTTP feature saat ini memakai SQLite testing.
- [ ] **Pengayaan fitur vertikal lanjutan** — modul akuntansi/laporan khusus industri, fitur lanjutan RestO/Bengkel/Laundry/Apotek, dan aplikasi standalone di `apps/*`.
- [ ] **Uji perangkat fisik** — HP, printer thermal, scanner kamera/BLE, offline sync nyata.

## Prinsip pengembangan

1. **Bukti, bukan klaim** — setiap fitur diverifikasi dengan test otomatis dan/atau QA browser.
2. **Tidak ada kredensial hardcode** — payment gateway, SMTP, dan konfigurasi sensitif lewat DB/env terenkripsi.
3. **Isolasi tenant** — data operasional tenant di database terpisah; koneksi selalu dikembalikan ke central.
4. **Dokumentasi hidup** — setiap perubahan fitur memperbarui `/docs`, `CHANGELOG.md`, dan `docs/TODO.md`.
