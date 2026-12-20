---
title: Landing Page Publik & Template
description: Halaman publik SAAS CORE dikelola penuh dari CMS: tiga template, katalog produk, harga dari database, white-label custom domain, SEO, dan PWA.
order: 1
updated: 2026-12-20
---

Landing page tidak di-hardcode. Seluruh teks, urutan section, gambar, dan pilihan template dikelola dari CMS di `/saas/cms/landing`.

[shot:landing-home|Template mockup — hero dengan mockup perangkat, katalog enam produk, dan fitur unggulan|/]

## Tiga pilihan template

| Template | Karakter | Cocok untuk |
|---|---|---|
| `mockup` | Hero dengan mockup perangkat & kartu fitur | Tampilan demo produk modern |
| `minimal` | Bersih, fokus tipografi, banyak ruang kosong | Brand yang tenang/editorial |
| `bold` | Kontras tinggi, tipografi besar, blok warna kuat | Kampanye peluncuran |

Template dipilih di **Landing Page Builder** dan berlaku untuk `/`, `/produk`, `/harga`, `/fitur`, `/solusi`, `/tentang`, `/kontak`, serta halaman artikel.

## Konten yang diambil live dari database

- **Produk** dari katalog `products` dan blueprint fitur.
- **Harga, add-on, kuota** dari `product_plans` dan `plan_addons` — halaman harga tidak pernah menentukan harga sendiri.
- **FAQ, testimonial, banner, artikel/wawasan** dari modul CMS.
- **Menu navigasi header/footer** dari menu builder CMS.

[shot:landing-products|Halaman /produk menampilkan seluruh solusi beserta ringkasan fitur dari katalog produk|/produk]

[shot:landing-pricing|Halaman harga dengan tab produk, siklus bulanan/tahunan, dan tabel perbandingan paket|/harga/pos-retail]

## Halaman publik lain

- `/fitur` — fitur unggulan lintas produk dari blueprint.
- `/tentang` — profil dan cerita brand.
- `/kontak` — formulir kontak dengan validasi server, anti-spam, dan field kustom dari form builder.
- `/wawasan` — artikel, kategori, dan halaman detail artikel.
- `/sitemap.xml`, `/sitemap-static.xml`, `/robots.txt`, `/llms.txt` — SEO teknis otomatis.

[shot:landing-contact|Halaman kontak dengan form yang kompatibel dengan form builder & field kustom CMS|/kontak]

## White-label & custom domain

Reseller yang mengaktifkan white-label dapat memakai custom domain terverifikasi. Runtime landing membaca brand reseller (logo, nama, warna, kontak) dan manifest PWA menyesuaikan identitas white-label.

## PWA & performa

- `manifest.webmanifest` dinamis (nama, ikon, theme color, `start_url`) dan service worker di `/sw.js`.
- Gambar lazy-loading, font lokal, dan manifest `Cache-Control: no-cache` di Nginx.
- Pengujian aksesibilitas/responsif landing tersedia lewat `npm run qa:landing` untuk 3 template × 3 viewport.

## Mengubah konten

Buka [Landing Page Builder](/docs/website/landing-builder) dan [CMS & Konten](/docs/website/cms-konten). Statistik kunjungan dan konversi ada di [Analitik UTM](/docs/website/analitik-utm).
