# SAAS CORE WEBSITE DESIGN SYSTEM

## Arah visual
- Implementasi mengikuti mockup `SAAS CORE — Satu Platform. Enam Solusi.`: latar putih/very light blue, navy `#0b2559`, primary blue `#1668e8`, aksen biru `#2f7cf6`, border `#dce8f7`, muted `#5b6b82`, success `#12a56a`.
- Tipografi: `Inter, system-ui, -apple-system, Segoe UI, Roboto, sans-serif`.
- Layout: max-width 1200px, radius kartu 14–24px, tombol pill, shadow lembut, gradient biru terbatas pada hero/CTA/arsitektur.
- Ikon: Bootstrap Icons dari asset lokal `public/app-assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css`.
- Responsif: breakpoint 980px (grid 2 kolom / menu mobile) dan 620px (stack 1 kolom, padding 16px). Tabel perbandingan memakai wrapper overflow-x.

## Komponen
- Header sticky mengikuti mockup: logo cloud SAAS CORE + tagline, nav Beranda aktif pill biru, dropdown Produk/Fitur/Solusi/Dokumentasi/Tentang, tombol search (buka form `/wawasan`), Login, CTA Mulai Gratis; menu mobile dengan `aria-expanded`.
- Hero dua kolom: judul dua baris (baris kedua biru), paragraf, 6 checklist, CTA "Mulai Uji Coba Gratis 14 Hari" + "Lihat Demo"; visual laptop dashboard CSS (sidebar SAAS CORE, KPI, grafik, status sistem), ponsel POS, tulisan tangan "Grow Your Business With SAAS CORE" dan label "Ilustrasi dashboard · data contoh".
- Strip "6 Aplikasi Bisnis dalam Satu Ekosistem": 6 tile pastel (POS Retail, POS RestO, POS Bengkel, POS Laundry, POS Apotek, Aplikasi Lainnya) dengan ikon dan panah.
- Kartu Arsitektur SaaS Modern (diagram SAAS CORE + 6 node aplikasi + database) dan kartu Fitur Unggulan (8 fitur + ilustrasi grafik + link fitur).
- Trust strip: industri, teaser Paket Berlangganan Fleksibel (metrik aktual dari DB), testimoni CMS / komitmen keamanan.
- Pricing cards + toggle bulanan/tahunan, tabel perbandingan, add-on, artikel CMS, testimonial, FAQ, form kontak, CTA akhir.
- Footer navy mengikuti mockup: brand, Produk Kami, Perusahaan, Dukungan, Ikuti Kami, form newsletter fungsional, legal links; tombol chat mengambang.

## Template landing (dipilih dari CMS)
- `mockup` — default sesuai mockup SAAS CORE (hero laptop + ponsel, strip 6 aplikasi, kartu arsitektur & fitur, trust strip, footer navy).
- `minimal` — Minimal Clean (hero terang ringan, kartu produk putih, fitur grid).
- `bold` — Bold Enterprise (hero biru gelap kontras tinggi, aksen cyan, penekanan enterprise).
- Semua teks konten berasal dari `/saas/cms/landing` (`LandingContentService`), dipakai bersama semua template; view: `saas-landing.blade.php` (mockup) dan `saas-landing-alt.blade.php` (minimal/bold) dengan atribut `<html data-template="...">`.

## Bukti browser QA (2026-12-19)
- Playwright headless (Chromium) terhadap `/` live lokal: `mockup`, `minimal`, dan `bold` pada 1536×1024 (desktop) dan 390×844 (mobile) → HTTP 200, tidak ada overflow horizontal (`scrollWidth == clientWidth` 1536/390), 0 console error / page error.
- Screenshot hasil: `%TEMP%/opencode/landing-desktop.png`, `landing-mobile.png`, `landing-minimal-desktop.png`, `landing-minimal-mobile.png`, `landing-bold-desktop.png`, `landing-bold-mobile.png`.

## Aksesibilitas & keamanan tampilan
- Label form eksplisit, teks tombol deskriptif, `aria-label` pada navigasi/toggle/ilustrasi.
- Konten CMS ditampilkan `{!! !!}` hanya setelah disanitasi `CmsService::sanitize` saat disimpan admin; meta/title di-escape.
- JSON-LD dibentuk di controller dengan flag `JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT` agar tidak dapat memutus tag script.
- Honeypot kontak tersembunyi; pesan error/success ditampilkan di form.

## Belum diverifikasi
- Screenshot/browser QA desktop/tablet/mobile nyata (belum ada browser runner di environment ini).
- Lighthouse/Core Web Vitals, uji kontras otomatis, dan pengecekan console browser.
- Asset illustration/logo produk dari CMS belum dipakai di landing (kartu produk memakai ikon registry yang sudah ada).
