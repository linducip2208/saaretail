---
title: CMS, Halaman, Artikel & Leads
description: Panduan modul CMS & Marketing Center: halaman publik, artikel/wawasan, kategori, banner, FAQ, testimonial, menu, media, revisi, redirect, dan leads.
order: 2
updated: 2026-12-20
---

Buka `/saas/cms` untuk mengelola seluruh konten publik dan pipeline lead. Akses membutuhkan permission `cms.manage`; aset kustom (CSS/JS) memakai permission terpisah `cms.assets`.

[shot:saas-cms|CMS & Marketing Center: form halaman publik, daftar konten, kategori artikel, dan lead|/saas/cms]

## Modul yang tersedia

| Modul | Fungsi |
|---|---|
| **Halaman Publik** | Halaman statis dengan Alamat URL, template, status draft/published/scheduled, cover, meta SEO, dan konten HTML tersanitasi |
| **Artikel / Wawasan** | Postingan blog dengan kategori, tag, penulis, jadwal publikasi, dan revisi |
| **Kategori Artikel** | Pengelompokan artikel, kode kategori, urutan, deskripsi |
| **Banner & Testimonial** | Konten promosi dan bukti sosial untuk landing |
| **FAQ** | Pertanyaan umum yang tampil di landing dan halaman `/faq` |
| **Menu Builder** | Menu header/footer dengan item, urutan, dan tautan |
| **Media Library** | Upload dan pemakaian gambar konten |
| **Pengaturan CMS** | Identitas situs, kontak, sosial, meta default, dan opsi white-label |
| **Leads** | Daftar pesan dari form kontak/newsletter, status, dan ekspor CSV |
| **Redirect Manager** | Pengalihan URL 301/302 untuk menjaga SEO saat Alamat URL berubah |
| **Revisi** | Riwayat perubahan halaman dan artikel beserta restore versi sebelumnya |

## Keamanan konten

- Konten HTML disanitasi server-side: tag berbahaya, event handler, dan URL `javascript:` dibuang sebelum disimpan, termasuk saat restore revisi.
- Halaman draft/scheduled hanya bisa dipratinjau admin login (`noindex, nofollow`) dan mengembalikan 404 untuk publik jika belum waktunya tayang.
- Form kontak memakai CSRF, honeypot, `throttle:10,1`, validasi server-side, dan output di-escape.
- Custom CSS/JS hanya dirender jika `landing_custom_js_enabled=1` dan pengguna memiliki permission `cms.assets`.

## Alur kerja yang disarankan

1. Buat **kategori** dan **halaman/artikel** dalam status `draft`.
2. Isi meta title/description, cover, dan konten; gunakan pratinjau internal.
3. Atur jadwal publikasi bila perlu, lalu ubah ke `published`.
4. Bila perlu memindahkan URL lama, tambahkan aturan di **Redirect Manager**.
5. Pantau pesan masuk di **Leads** dan ekspor CSV untuk tim sales.

> Tips: gunakan [Landing Page Builder](/docs/website/landing-builder) untuk mengatur hero, section bawaan, dan blok kustom, lalu cek hasilnya di [Analitik UTM](/docs/website/analitik-utm).
