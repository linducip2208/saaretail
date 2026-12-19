# SAAS CORE WEBSITE TEST PLAN & EVIDENCE

## Cakupan otomatis baru
| File test | Test | Assertions | Fokus |
|---|---:|---:|---|
| `tests/Feature/Saas/SaasLandingPricingTest.php` | 8 | 114 | Landing CMS + struktur mockup, harga DB, produk/blueprint, menu/static page, scoped add-on, kontak/honeypot, newsletter, wawasan, preselect register + cycle, admin add-on |
| `tests/Feature/Saas/CmsPageRevisionTest.php` | 3 | 34 | Snapshot revisi, sanitasi, pratinjau admin/noindex/auth, restore + audit, lintas halaman 404, hapus cascade, kontrol UI CMS |
| `tests/Feature/Saas/CmsPlatformTest.php` (regresi) | 3 | (existing) | CRUD CMS, API publik, leads, RBAC |
| `tests/Feature/LandingCmsTest.php` + `CmsFinalizeTest.php` + `WebRoutesTest.php` + `PwaFontTest.php` + `SecurityHardeningTest.php` (regresi) | tergabung 41 test/369 assertion | 369 total | Fallback landing lama, auth redirect, PWA font, hardening |

## Skenario yang diuji
- CMS: create/update/publish/draft halaman, revisi, restore, pratinjau, sanitasi, menu, FAQ, testimonial, banner, setting, lead.
- Produk: `/produk`, `/produk/{slug}` valid, slug invalid 404, fitur blueprint per produk (`pos-resto`).
- Pricing: harga dari DB berubah mengikuti update `ProductPlan`; produk invalid 404; add-on global/produk; admin scope validasi.
- Subscription entry: query CTA memilih produk/plan/cycle; submit `/daftar` menyimpan billing cycle & entitlement produk.
- Website: halaman CMS tentang, artikel published, draft/future tersembunyi, views naik, form kontak valid/honeypot/invalid email.
- Keamanan dasar: honeypot, throttle, CSRF, RBAC, IDOR revisi, sanitasi script, header noindex pratinjau.

## Perintah & hasil
- `php artisan view:cache` → Blade cached successfully.
- Feature tests terkait (`SaasLandingPricingTest`, `CmsPageRevisionTest`, `CmsPlatformTest`, `LandingCmsTest`, `WebRoutesTest`, `CmsFinalizeTest`) → **41 passed / 0 failed / 369 assertions**.
- Browser QA lokal Playwright (Chromium headless, server `php artisan serve` + MySQL lokal):
  - Desktop 1536×1024: HTTP 200, title `SAAS CORE — Satu Platform. Enam Solusi. Bisnis Tanpa Batas.`, scrollWidth 1536 == clientWidth 1536, 0 console error/page error.
  - Mobile 390×844: HTTP 200, scrollWidth 390 == clientWidth 390, 0 console error/page error.
  - Screenshot: `%TEMP%/opencode/landing-desktop.png`, `landing-desktop-full.png`, `landing-mobile.png`.
- Sebelum redesign mockup, full suite terakhir: **641 passed / 0 failed / 4145 assertions** (553 s). Setelah perubahan view/CSS/route newsletter, targeted suite di atas lulus; full suite dijadwalkan ulang di CI/next run.
- Unit monorepo existing: **56 passed / 280 assertions** (tidak diubah sesi ini).

## Belum diuji / tidak tersedia
- Browser QA 3 viewport (desktop/tablet/mobile), screenshot, Lighthouse, console error, broken-link crawler.
- Pengujian password/upload file nyata untuk revisi, load test, pentest, MySQL fresh migration + rollback drill untuk dua migrasi baru.
- Pembayaran live & email nyata (butuh kredensial).
- Sitemap coverage route baru dan UTM/conversion tracking (fitur belum ada).
