---
title: Roadmap Rilis & TODO Pengembangan
description: Status rilis terkini SAARetail v2.62.0, ringkasan fitur yang sudah selesai, dan daftar TODO/pekerjaan lanjutan yang masih berjalan atau menunggu lingkungan/kredensial eksternal.
order: 2
updated: 2026-12-27
---

Halaman ini merangkum status jujur pengembangan: apa yang sudah selesai dan teruji, serta apa yang masih menjadi TODO.

> Versi saat ini: **v2.60.0** — tagihan overage otomatis ke invoice perpanjangan, top-up kuota/add-on mandiri dari saldo wallet, provider kurs berlapis >2, plus CSP strict penuh, Web Push VAPID, event alert plan, dan seluruh fitur v2.52.0–v2.58.0.

## Baru-baru ini selesai (v2.62.0)

- [x] **Revamp visual**: landing publik (mockup/minimal/bold) dengan palet editorial forest/teal + font lokal Manrope/Plus Jakarta, halaman login dirapikan, token tema dashboard `/app` diperbarui (termasuk dark mode).

## Baru-baru ini selesai (v2.61.0)

- [x] **Verifikasi bukti pembayaran portal**: form upload bukti di portal pelanggan + halaman `/app/payment-proofs` untuk verifikasi/tolak (membuat Payment, update sisa/status order, anti dobel).
- [x] **Query laporan chunked**: konsolidasi keuangan & `tax_detail` memakai `lazyById` agar aman untuk dataset besar.
- [x] **Template fitur industri per paket**: fitur default paket per aplikasi (RestO/Bengkel/Laundry/Apotek/Retail) + tier Pro/Business.
- [x] **SSO OIDC generik**: login `/auth/oidc` + callback, discovery/endpoint eksplisit, `SAAS_OIDC_*`, auto-provision opsional.

## Baru-baru ini selesai (v2.60.0)

- [x] **Tagihan overage otomatis**: overage transaksi (dibatasi spend cap) ditagihkan sebagai line item `overage` pada invoice perpanjangan aplikasi secara idempoten.
- [x] **Top-up kuota/add-on mandiri**: tenant owner/admin bisa membeli add-on langsung dari `/app/workspace` memakai saldo prepaid wallet; add-on aktif + kuota bertambah otomatis + masa berlaku siklus.
- [x] **Provider kurs berlapis >2**: `SAAS_EXCHANGE_RATE_PROVIDERS` JSON array untuk provider cadangan tambahan.
- [x] **Kuota pool reseller**: `resellers.tenant_quota` + enforcement atribusi otomatis di `ResellerService`.
- [x] **Laporan pajak detail**: report `tax_detail` per event dengan konversi kurs.
- [x] **Nomor halaman PDF laporan**: footer `Halaman X dari Y` pada PDF laporan.

## Baru-baru ini selesai (v2.59.0)

- [x] **CSP strict penuh**: handler inline direfaktor ke delegasi `safe-ui.js` (`data-confirm/call/action/...`), POS memakai event delegation, header `script-src-attr 'none'`.
- [x] **Web Push VAPID + service worker**: `WebPushService` (aes128gcm + VAPID ES256), `php artisan push:vapid-keys`, pendaftaran otomatis dari halaman publik reservasi/booking, `sw.js` v9 `push`/`notificationclick`.
- [x] **Event alert plan**: notifikasi `plan.limit_approached`, `plan.limit_reached`, `plan.upgraded`, `plan.downgraded`, `plan.cancelled` (in_app + email, dedupe).
- [x] **Provider kurs fallback + metered spend cap**: fallback provider kurs otomatis (`SAAS_EXCHANGE_RATE_FALLBACK_*`); `product_plans.max_overage_amount` + overage diizinkan sampai spend cap lalu hard-block; kuota transaksi POS Retail mengikuti plan aplikasi.
- [x] **Sinkronisasi dokumen MD stale** dengan status implementasi v2.59.0.

## Baru-baru ini selesai (v2.52.0–v2.58.0)

- [x] **QR Bengkel/Laundry, push device token, sinkron kurs API, laporan lintas kurs (v2.58.0)**: `vertical-public/link-qr`, `saas_push_tokens` + `PushTokenService` + endpoint signed push-token, `ExchangeRateSyncService` + `finance:sync-rates` + tombol sinkron kurs, konversi kurs historis di `FinancialReportService` (`MultiCurrencyTest`, `EventReportingTest`, `VerticalWorkspaceUiTest`).

- [x] **Harga per outlet (v2.56.0)**: override harga jual/member/grosir per outlet dipakai checkout server-side & endpoint POS (`ProductOutletPriceTest`).
- [x] **Reservasi meja RestO online + reseller multi-tier & auto payout (v2.55.0)**: halaman reservasi bertanda tangan, validasi kapasitas/bentrok ±2 jam, komisi 2 level + payout batch.
- [x] **QR lokal, email/push pelanggan vertikal, CSP nonce, multi-currency (v2.57.0)**: `QrCodeService`, email/push di `VerticalCustomerNotifier`, header `Content-Security-Policy` nonce, `CurrencyService` + checkout mata uang asing & struk kurs (`MultiCurrencyTest`, `SecurityHardeningTest`).
- [x] **Gap internal v2.52.0–v2.53.0**: anti-spam registrasi, riwayat login, rotasi secret webhook, rate limit API Core, grace period lisensi, rekonsiliasi bank manual, SEO audit CMS, laporan harian HTML, monitoring antrian, import wizard, tautan publik vertikal, prepaid wallet.

## Baru-baru ini selesai (v2.50.0–v2.51.0)

- **Tema admin Metronic untuk `/saas`** — sidebar fixed, header sticky, dropdown akun, collapse sidebar, drawer mobile, tabel & form konsisten via bridge CSS, serta verifikasi 26 halaman/3 viewport tanpa overflow dan tanpa error console.
- **Dokumentasi publik `/docs`** — portal dokumentasi dengan pencarian, kategori, TOC, screenshot asli, lightbox, halaman kategori, navigasi prev/next, dan demo account dinamis saat mode demo.
- **Layout section landing drag-and-drop** — urutan & visibilitas 13 section bawaan landing di `/saas/cms/landing`.
- **UI operasional 4 vertikal + form builder kontak + QA aksesibilitas landing** — `/app/workspace/vertical/{produk}`, field kontak dinamis, `npm run qa:landing`.
- **API operasional 4 vertikal + governance aset CMS + revisi artikel + redirect manager + security headers**.
- **Analitik UTM/atribusi lead, white-label landing runtime, PWA manifest dinamis, dan sitemap**.
- **Provisioning tenant otomatis saat `/daftar`** — `ProductSubscription` trial + `ProductTenant` DB terisolasi + health check.
- **Domain service vertikal** (`RestoService`, `BengkelService`, `LaundryService`, `ApotekService`) di atas database Product Tenant hasil migrasi.

## Baru-baru ini selesai (v2.51.0)

- [x] **Event otomatis host POS Retail**: checkout, payment, cancel/retur, expense, dan PO diterima mengirim event `sale.completed`, `payment.received`, `sale.refunded`, `payment.refunded`, `expense.recorded`, `purchase.received` ke Event Bus → ledger konsolidasi → outbox webhook (idempoten, hanya konteks tenant). Test `ProductEventConnectivityTest`.
- [x] **Event otomatis 4 vertikal host**: `resto.order.completed`, `workshop.service.invoiced`, `laundry.order.completed`, `pharmacy.sale.dispensed` dikirim dari UI dan API.
- [x] **Audit aplikasi fresh 13 kategori**: SAAS CORE 90 PASS, SAARetail 89 PASS, POS Retail 66 WARNING, POS RestO 66 WARNING, POS Bengkel 69 WARNING, POS Laundry NOT AUDITED, POS Apotek 35 FAIL (tree repo GitHub 0 file).
- [x] **Smoke beban lokal**: `npm run qa:load` (80 request / 8 paralel, 0 error; bukan benchmark produksi).
- [x] **Full suite**: `tests/Feature` 636 test / 6.531 assertion lulus.
- [ ] **Repo aplikasi eksternal**: perbaiki repo `apotik`, verifikasi akses `laundrypro`, implementasi kontrak API Core v1 + TenantDatabaseManager di repo `posretail`/`posresto`/`bengkel`.

## Baru-baru ini selesai (v2.50.0)

- [x] **QA aksesibilitas axe-core (WCAG 2.1 A+AA)**: 24 halaman publik, dokumentasi, panel `/saas`, dan tenant lulus 0 pelanggaran serious/critical (`tests/Browser/axe-qa.mjs` / `npm run qa:axe`).
- [x] **Lighthouse lokal**: `tests/Browser/lighthouse-qa.mjs` (`npm run qa:lighthouse`) — mobile Performance 71-89, Accessibility/Best Practices/SEO 100; desktop Performance 98-100, Accessibility/Best Practices/SEO 100. `robots.txt` dinamis memakai Sitemap absolut, screenshot dokumentasi memakai dimensi eksplisit.
- [x] **Verifikasi migrasi MySQL fresh + rollback**: central fresh 87 tabel -> rollback 1 tabel; tenant fresh 107 tabel -> rollback 1 tabel; 4 bug rollback migration diperbaiki.
- [x] **Backup-restore drill MySQL lokal**: backup central diimpor ke database scratch (190 tabel/2 tenant identik); backup tenant `toko_demo` terenkripsi berhasil direstore dan terverifikasi (audit log tercatat). Perintah mysqldump memakai `--no-tablespaces`.
- [x] **Async queue worker + provisioning vertikal MySQL lokal**: `ProvisionProductTenantJob` diproses worker database; product tenant `toko_demo-pos-resto` aktif di DB terisolasi (10 tabel, health ok). E2E browser UI RestO di MySQL nyata berhasil membuat meja, menu, order, transisi sampai pembayaran lunas.
- [x] **Scope user per toko & aplikasi (v2.49.0)**: undangan tim dan form pengguna memilih cabang/outlet + aplikasi/produk; enforcement 403 di aplikasi yang tidak diizinkan; owner selalu akses penuh.
- [x] **Istilah teknis identifier URL di UI diganti (v2.49.0)**: tenant menjadi **Alamat Toko (subdomain) / ID Toko**, produk/paket menjadi **Kode Produk / Kode Paket**, halaman/artikel menjadi **Alamat URL**, kategori/merek menjadi **Kode**.

## Baru-baru ini selesai (v2.49.0)

- [x] **Scope user per toko & aplikasi**: undangan tim (`/app/team/undangan`) dan form pengguna (`/app/team/users`) sekarang memilih cabang/outlet dan aplikasi/produk; undangan menerapkan `user_outlet` + scope aplikasi saat diterima; user yang dibatasi aplikasi mendapat 403 di POS Retail, UI/API vertikal aplikasi lain; owner selalu akses penuh. Test `TenantMemberScopeTest`.
- [x] **Istilah teknis identifier URL di UI diganti**: tenant menjadi **Alamat Toko (subdomain) / ID Toko**, produk/paket menjadi **Kode Produk / Kode Paket**, halaman/artikel menjadi **Alamat URL**, kategori/merek menjadi **Kode**. Nama field dan API internal dipertahankan agar kompatibel; label, placeholder, tabel, pesan validasi, dan dokumentasi pengguna diperbarui.

## TODO / pekerjaan yang masih terbuka

- [ ] **Uji live payment gateway** — Tripay sandbox/production (butuh `TRIPAY_API_KEY`, `TRIPAY_PRIVATE_KEY`, `TRIPAY_MERCHANT_CODE`, dan URL callback HTTPS publik). Saat ini diuji dengan fake HTTP.
- [ ] **SMTP live & email verifikasi nyata** — konfigurasi SMTP produksi dan uji pengiriman email transaksional.
- [ ] **Isolasi server MySQL fisik terpisah** — backup-restore drill lokal dan database-per-tenant sudah terverifikasi; uji multi-host/HA butuh server MySQL kedua.
- [ ] **Supervisor queue worker produksi** — konfigurasi tersedia di `DEPLOYMENT.md`; belum dijalankan di staging/produksi.
- [ ] **Core Web Vitals lapangan** — Lighthouse lokal sudah ada; data lapangan (CrUX/RUM) butuh trafik produksi.
- [ ] **Pentest & load test menyeluruh** — pengujian beban dan keamanan independen di staging.
- [ ] **Kurs real-time/webhook** — sinkronisasi berlapis (primary/fallback/provider tambahan) sudah berjalan; webhook kurs real-time belum.
- [ ] **Metered billing lanjutan** — top-up kuota memakai wallet, kuota pool reseller & template fitur industri sudah berjalan; bundle/shared-branch discount, analitik MRR/churn, eksperimen pricing per region belum.
- [ ] **Fitur enterprise lanjutan** — SSO OIDC dasar sudah tersedia; SLA/monitoring eksternal, export/migrasi data, SCIM/user provisioning lanjutan belum.
- [ ] **Pengayaan fitur vertikal lanjutan** — modul akuntansi/laporan khusus industri, fitur lanjutan RestO/Bengkel/Laundry/Apotek, dan aplikasi standalone di `apps/*`.
- [ ] **Uji perangkat fisik** — HP, printer thermal, scanner kamera/BLE, offline sync nyata.

## Prinsip pengembangan

1. **Bukti, bukan klaim** — setiap fitur diverifikasi dengan test otomatis dan/atau QA browser.
2. **Tidak ada kredensial hardcode** — payment gateway, SMTP, dan konfigurasi sensitif lewat DB/env terenkripsi.
3. **Isolasi tenant** — data operasional tenant di database terpisah; koneksi selalu dikembalikan ke central.
4. **Dokumentasi hidup** — setiap perubahan fitur memperbarui `/docs`, `CHANGELOG.md`, dan `docs/TODO.md`.
