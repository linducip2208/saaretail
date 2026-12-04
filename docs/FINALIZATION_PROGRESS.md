# Finalisasi CMS + White-label + Tillora — Progres

> Dokumen hidup (instruction #9): audit → implementasi → tes → langkah berikut.
> Diperbarui: 2026-12-04. Branch: `main`. Repo: `linducip2208/posretail`.

## 1. Arsitektur

- **Sebelum**: dua UI admin — Filament (`/admin`, 67+ resources, sidebar,
  login sendiri) + Tillora (`/app`, baca + CRUD parsial). CMS ganda
  (Filament Website & Brand vs Tillora `/app/website/*`).
- **Sesudah**: satu UI — Tillora. `App\Providers\Filament\AdminPanelProvider`
  di-unregister dari `bootstrap/providers.php` (paket tetap terinstal
  sebagai library, tidak menyajikan route). `GET /admin/*` dialihkan ke
  `/app/*` oleh `RedirectAdminToTillora` (global, setelah `RequirePair`;
  hanya GET/HEAD; aksi POST seperti logout tetap lolos). Rute kompatibel
  `/admin/login`, `/admin/image-progress`, `/admin/orders/{id}/receipt`
  = redirect 302. Catch-all `/app/{page}` dipindah ke bawah semua grup
  `/app/*` agar tidak menelan rute satu-segmen (`/app/website`).

## 2. File utama yang diubah/dibuat (batch finalisasi)

- `bootstrap/providers.php` — panel Filament dinonaktifkan.
- `app/Http/Controllers/RetailStoreController.php` — upload foto produk
  (buat + ubah, file lama dihapus, paritas aturan Filament); form
  product-create/edit (+enctype + input file + pratinjau).
- `routes/web.php` — catch-all dipindah; grup `/app/website` + rute
  dashboard, pratinjau, alt media; kompat `/admin/*` = redirect.
- `app/Http/Controllers/WebsiteController.php` — dashboard, pratinjau
  draf (noindex), media multi-upload + filter tipe + ubah alt,
  homepage builder (hero image, CTA primer/sekunder), PWA refresh hook.
- `app/Models/CmsBanner.php` + migrasi `2026_12_04_000002_*` — kolom
  `cta_text`.
- `app/Services/LicenseClient.php` — `normalizeDomain()` (www ≡ apex,
  buang port); dipakai `verify()`, `payload()`, `activate()`.
- `app/Console/Commands/RefreshPwaManifest.php` — tulis ulang
  `public/manifest.json` dari brand (nama + theme color); dipanggil
  setiap brand disimpan + manual saat deploy.
- `app/Console/Commands/SendDailyReport.php` — subjek email pakai brand.
- Views: `website-dashboard`, RTE (`partials/rte`, dipakai page/artikel/
  blog), banner (thumbnail + picker + preview + cta), media (multi +
  filter + dimensi + alt), site (hero/CTA), marketing (CTA + hero image
  dari CMS), license (tanpa key — hanya domain/status).
- Tests: `CmsFinalizeTest` (5), `+test_normalisasi_domain_*` di
  `LicenseWhiteLabelTest`; `AdminSidebarSmokeTest` +4 redirect baru.
- Docs: `README.md` (Tillora, /app, /login), `CHANGELOG.md`,
  `VERSION`, `TILLORA_MIGRATION.md`, file ini.

## 3. Status CMS (Phase 2/3/6)

- DONE: dashboard website, halaman (slug auto+unik, RTE, featured image?
  — form page: excerpt/konten/SEO/OG; featured image via konten/media),
  artikel + kategori, banner (upload picker via media, CTA, jadwal,
  urutan, aktif, preview thumbnail), menu + item (parent-child, urutan,
  target, aktif; render dinamis publik — verifikasi di bawah),
  media (multi, search, filter tipe, dimensi, alt, guard hapus),
  SEO (title/desc/OG per konten + site description/OG default),
  homepage builder (hero badge/judul/sub/tagline/gambar, 2 CTA,
  5 section toggle, 4 statistik, footer, socials via brand),
  pratinjau draf (gate view-website, X-Robots noindex),
  publik hanya published (scope `published()` + `cms_enabled` gate + 404),
  sitemap/robots/RSS (ada), sanitasi HTML (HtmlSanitizer), konfirmasi hapus.
- Menu dinamis publik: dipakai di layout website? — CMS menu locations
  header/footer/sidebar; verifikasi render di Bagian 6 saat suite hijau.

## 4. Status White-label (Phase 4/5)

- Satu sumber: `BrandService` → `system_settings` global (outlet_id NULL),
  fallback app_name/legacy. Tidak ada setting brand per outlet
  (form outlet: nama/kode/alamat/telepon saja).
- Cakupan: website publik, homepage, halaman/artikel/blog, login,
  dashboard/header/sidebar Tillora, POS (nama app + outlet di struk),
  struk (nama outlet + receipt footer), email laporan (subjek brand),
  PWA (manifest dari brand), SEO meta + API Flutter (`/api/v1/brand`).
- Aturan: 1 lisensi = 1 domain (www ≡ apex) = 1 brand; multi-outlet =
  1 brand; usaha beda = instalasi + lisensi beda. Staging/dev subdomain
  = domain berbeda (butuh lisensi sendiri; localhost bypass dev).
- Kunci tidak pernah tampil penuh (wizard: input sekali; sukses: domain
  saja; license page: domain/status/heartbeat).

## 5. Migrasi Filament (Phase 8) — SELESAI TOTAL

- Provider tidak diregistrasi; `route:list --path=admin` hanya 3 redirect kompat.
- `app/Providers/Filament/` DIHAPUS, `resources/views/vendor/filament-*` DIHAPUS,
  `resources/css/filament/` DIHAPUS (input vite dibuang + rebuild).
- 2 test yang mem-pin permission Filament dimigrasi ke gate HTTP Tillora.
- v2.13.0: paket composer `filament/*` DIHAPUS PENUH (perintah
  `composer remove filament/filament`; notifikasi console beralih ke
  `App\Notifications\OperationalAlert` database-native;
  `TablerFilamentIcons` + helper ikon mati dihapus). Nol referensi
  `Filament\` di `app/` (hanya komentar historis di docs).
- Tersisa & SENGAJA dipertahankan: direktori `updatephp/` (staging tak
  dikenal — bukan bagian autoload, tidak disentuh; diabaikan git untuk
  *.zip) dan dokumen historis (ditandai di §11).

## 6. Verifikasi final (batch hardening v2.7.0)

- [x] Render menu dinamis di website publik (komponen + fallback, test).
- [x] `php artisan test` penuh — 371/371 (batch menu bisnis).
- [x] `npm run build` (sukses).
- [x] Browser QA: 9/9 desktop + 9/9 mobile, 0 JS error (`npm run qa:browser`).
- [x] Audit UI sistematis: `TilloraPageAuditTest` — semua rute GET /app
      merender (200/302), tanpa sisa Filament, tanpa dead link.
      Menemukan & memperbaiki: 3 form `@json` inline 500 (finance-journal,
      supplier-return, supply-pr) + kolom ambigu `sales-overview`.
- [x] Audit keamanan (mass assignment, SQLi, upload, XSS, IDOR, lisensi,
      log): bersih; 2 residual terdokumentasi (rate-limit login,
      tanpa alur lupa-password mandiri).
- [x] White-label global: `BrandService::name()/color()/logoUrl()` dipakai
      di title, theme-color, header, mobile nav, footer, struk,
      halaman publik/blog/PDF, error pages, login, manifest PWA.
- [x] Penghapusan sumber `app/Filament/*`: SELESAI (provider + views +
      css + paket composer + helper ikon; nol referensi runtime).

## 7. Langkah berikut (siap dieksekusi)

1. Cek render menu publik.
2. Full suite → perbaiki bila merah.
3. npm run build → pastikan sukses.
4. Commit + push `main` (v2.5.0).
5. Laporan final (13 poin, tanpa klaim 100% bila ada yang gagal).

## 8. Master audit & hardening v2.11.0 (2026-12-04)

Empat agen audit paralel (API Flutter, isolasi outlet, dead-code, security)
+ audit langsung (lisensi, brand, CheckoutService, JournalService).

### Diperbaiki
- P0 kritis: `pos:archive-data` (model Notification tak ada → DB::table),
  split-bill double-count + jurnal (`parent_order_id`, `postOrderSplit`,
  validasi ownership), SVG upload, license fail-closed, throttle login,
  enumerasi reset-password.
- Isolasi outlet: 8 endpoint API + 20 write-path web + 8 model scope +
  export/report scoping + dashboard/utilitas scoping (detail: CHANGELOG).
- API kompatibel mundur: meta.per_page, cap 100, 403 eksplisit,
  2 rute aditif, N+1 eager.
- UI: dedup users-roles, hapus stub schedule-report, brand propagation
  (PDF/portal/blog/PWA/privacy/charts), copy Filament → Tillora UI.

### Sengaja tidak diubah (terdokumentasi)
- `$fillable` User/Customer dipertahankan karena semua call-site memakai
  whitelist validasi (menghapus `role` merusak TeamController yang sah).
- `API_CONTRACT_MOBILE_PARITY.md` adalah spesifikasi historis probe;
  perilaku berjalan didokumentasikan di `API.md` § Konvensi.
- Analitik lintas outlet tetap terlihat oleh pemegang permission
  view-laporan/view-finance sesuai desain peran (owner bypass intentional).

### Verifikasi
- Suite + build + browser QA: lihat seksi 9 (diisi setelah final run).

## 9. Verifikasi final v2.11.0 (2026-12-04)

- `php artisan test`: **391 passed / 0 failed / 1750 assertions**
  (377 baseline + 4 SplitBillTest + 1 anti-enumerasi + 9 ApiOutletIsolationTest).
- `npm run build`: sukses (5.14s).
- Browser QA (`tests/Browser/tillora-qa.js`, Chrome asli):
  desktop 1366px **9/9** + mobile 390px **9/9**, **0 JS errors**;
  residu QA dibersihkan (0 halaman + 0 media).
- `php -l` semua file yang diubah dalam 3 jam terakhir: bersih.
- QA linken internal: `TilloraPageAuditTest` hijau (bagian dari 391).

## 10. Lanjutan v2.12.0 (2026-12-04)

- `User::notifyTargets()` + 6 call-site notifikasi operasional; hapus
  `TablerFilamentIcons` + helper ikon mati; komentar Filament dibersihkan.
- Suite: **393 passed / 0 failed / 1757 assertions** (+2 NotificationRecipientsTest).
- Browser QA tablet 768×1024: **9/9, 0 JS errors** (desktop + mobile tetap 9/9).

## 11. Filament dihapus penuh v2.13.0 (2026-12-04)

- `composer.json`: `filament/filament` + hook `filament:upgrade` dibuang;
  `composer update` + `composer install` bersih (lock 0 referensi filament,
  `vendor/filament` kosong). `composer.json is valid`.
- 6 console command beralih ke `App\Notifications\OperationalAlert`
  (database-native, payload `title/body/level`); terverifikasi end-to-end
  di DB dev (`pos:check-expiry` → 5 baris format benar, residu dibersihkan).
- `pos:archive-data` (sebelumnya fatal tiap malam) boot & jalan normal.
- Pelajaran: setelah hapus paket Blade-hook (Livewire), wajib
  `php artisan view:clear` (compiled view basi memanggil kelas yang
  sudah tiada) — 2 tes sempat merah, hijau kembali setelah clear.
- Suite: **394 passed / 0 failed / 1764 assertions** (+1 tes payload
  OperationalAlert; 5 risky `SchedulerTest` diperbaiki → 0 risky).
- Dokumen era-Filament ditandai historis (§13); user guide + scorecard
  diperbarui.

## 12. Finalisasi v2.14.0 (2026-12-04)

- 7 endpoint API aditif (PO order/cancel, returns show/reject, stock show,
  supplier delete ber-guard) + guard status receive/approve (API+web).
- Hardening: authorizeOutlet fail-closed, export view-laporan, filter jurnal
  order_split/return/payment, split lock+guard+cek outlet, daily report
  owner/star, level whitelist, skema URL sosial, logo tulis-dulu-baru-hapus.
- Sanitizer SVG anti-XXE; hapus aset filament publik + dead code;
  banner historis 9 dokumen; docs API/parity/DEPLOYMENT/TESTING/README sinkron.
- Suite **414 passed / 0 failed / 0 risky**; QA desktop/tablet/mobile 9/9,
  0 JS errors. Laporan: `docs/FINALIZATION_REPORT.md`.
- Status: FINALIZED WITH LIMITATIONS (verifikasi eksternal di §18 laporan).

## 13. Dokumen historis (jangan dipakai sebagai referensi berjalan)

Dokumen di bawah ini adalah snapshot masa lalu (era panel Filament masih
aktif) dan SENGAJA tidak ditulis ulang agar riwayat keputusan terjaga.
Perilaku berjalan didokumentasikan di `README.md`, `docs/API.md`,
`docs/DEPLOYMENT.md`, `docs/TESTING.md`, dan `CHANGELOG.md`:
- `docs/ARCHITECTURE.md`, `docs/PRD.md` (arsitektur Filament 5.6/Livewire)
- `docs/TILLORA_MIGRATION.md` (peta migrasi, status per 2026-12-04)
- `docs/ui-ux-redesign-audit.md`, `docs/ui-ux-redesign-implementation.md`
- `docs/CMS_WHITE_LABEL_ARCHITECTURE.md`, `docs/CMS_WHITE_LABEL_AUDIT.md`
  (rencana pra-implementasi; hasil akhir di Tillora `/app/website/*`)
- `docs/FINAL_AUDIT_REPORT.md`, `docs/FEATURE_SCORECARD.md` (skor pra-final)
