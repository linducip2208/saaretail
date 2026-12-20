---
title: Roadmap Rilis & TODO Pengembangan
description: Status rilis terkini SAARetail v2.48.0, ringkasan fitur yang sudah selesai, dan daftar TODO/pekerjaan lanjutan yang masih berjalan atau menunggu lingkungan/kredensial eksternal.
order: 2
updated: 2026-12-20
---

Halaman ini merangkum status jujur pengembangan: apa yang sudah selesai dan teruji, serta apa yang masih menjadi TODO.

> Versi saat ini: **v2.48.0** — tema admin `/saas` memakai Metronic, dokumentasi publik `/docs` lengkap dengan screenshot asli, dan seluruh artikel mencakup panel `/saas`, POS Retail, aplikasi vertikal, API, serta operasional.

## Baru-baru ini selesai

- **Tema admin Metronic untuk `/saas`** — sidebar fixed, header sticky, dropdown akun, collapse sidebar, drawer mobile, tabel & form konsisten via bridge CSS, serta verifikasi 26 halaman/3 viewport tanpa overflow dan tanpa error console.
- **Dokumentasi publik `/docs`** — portal dokumentasi dengan pencarian, kategori, TOC, screenshot asli, lightbox, halaman kategori, navigasi prev/next, dan demo account dinamis saat mode demo.
- **Layout section landing drag-and-drop** — urutan & visibilitas 13 section bawaan landing di `/saas/cms/landing`.
- **UI operasional 4 vertikal + form builder kontak + QA aksesibilitas landing** — `/app/workspace/vertical/{produk}`, field kontak dinamis, `npm run qa:landing`.
- **API operasional 4 vertikal + governance aset CMS + revisi artikel + redirect manager + security headers**.
- **Analitik UTM/atribusi lead, white-label landing runtime, PWA manifest dinamis, dan sitemap**.
- **Provisioning tenant otomatis saat `/daftar`** — `ProductSubscription` trial + `ProductTenant` DB terisolasi + health check.
- **Domain service vertikal** (`RestoService`, `BengkelService`, `LaundryService`, `ApotekService`) di atas database Product Tenant hasil migrasi.

## TODO / pekerjaan yang masih terbuka

- [ ] **Scope user per toko & aplikasi**: form undangan tim (`/app/team/undangan`) belum bisa memilih cabang/outlet dan aplikasi/produk; user yang diterima belum otomatis mendapat `user_outlet`; pembatasan aplikasi per user (mis. Karyawan B hanya aplikasi B) belum di-enforce di UI/API vertikal. Rencana: checkbox outlet + aplikasi di undangan/form user, kolom scope di user/invitation, guard di `/app/workspace/vertical/{produk}`, `/api/v1/vertical/{produk}/...`, dan route POS, plus test E2E lintas toko/aplikasi.
- [ ] **Ganti istilah teknis "slug" di UI**: kata *slug* membingungkan pengguna non-teknis. Rencana pengganti: **ID Toko / Alamat Toko (subdomain)** untuk tenant, **Kode** atau **Nama Pendek** untuk produk/kategori/halaman/paket, dan **Alamat URL** untuk tautan artikel. Field/API internal tetap `slug`; hanya label, placeholder, pesan validasi, dan teks bantuan yang diganti.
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
