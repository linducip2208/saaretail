---
title: Landing Page Builder & Form Builder
description: Kelola template, konten hero, urutan dan visibilitas 13 section bawaan, blok section kustom, serta field form kontak dari satu halaman /saas/cms/landing.
order: 3
updated: 2026-12-20
---

Halaman `/saas/cms/landing` adalah pusat kendali landing page. Semua perubahan tersimpan di tabel pengaturan CMS (`saas_cms_settings`) dan langsung dipakai saat landing dirender.

[shot:saas-cms-landing|Landing Page Builder: pilih template, edit konten, atur section, dan blok kustom|/saas/cms/landing]

## 1. Pilih template

Tersedia tiga template: **mockup**, **minimal**, dan **bold**. Template aktif berlaku untuk seluruh halaman publik landing (`/`, `/produk`, `/harga`, dan lainnya). Konten tetap sama antar template sehingga Anda bisa berganti tampilan tanpa menulis ulang teks.

## 2. Konten utama

- Label badge hero, judul, subjudul, deskripsi, CTA primer/sekunder beserta URL-nya.
- Teks section fitur, solusi, langkah mulai, testimonial, FAQ, dan CTA akhir.
- Field yang dikosongkan akan menghapus override dan memakai default atau data live dari database.
- Pengaturan analytics opsional (Google Analytics/GTM) dan custom head script bila diizinkan.

## 3. Urutan & visibilitas 13 section bawaan

Panel **Layout Section** menampilkan daftar section bawaan landing:

1. Hero
2. Katalog produk
3. Fitur unggulan
4. Solusi industri
5. Keunggulan / arsitektur
6. Statistik
7. Testimonial
8. Harga
9. FAQ
10. Artikel/wawasan
11. Newsletter
12. Kontak
13. CTA akhir

Anda dapat mengubah urutan lewat drag-and-drop atau tombol naik-turun, serta menyembunyikan section tertentu. Layout disimpan di `landing_section_layout`; tombol **Reset** menghapus kustomisasi dan kembali ke urutan default. Setiap perubahan dicatat di audit log.

Section dirender di semua template dengan atribut `data-landing-section` sehingga urutan dapat diterapkan konsisten.

## 4. Blok section kustom

Di bagian **Section Kustom Bebas** Anda bisa menambah, menduplikat, mengurutkan, menonaktifkan, atau menghapus blok baru:

- Judul blok dan konten HTML (disanitasi otomatis).
- Pilihan style (default, highlight, dark), perataan teks, dan status aktif.
- Blok aktif dirender sebelum CTA akhir di semua template.

## 5. Form builder kontak

Form kontak dapat disusun dari field dinamis: label, tipe (text, email, tel, textarea, select, checkbox), wajib/opsional, placeholder, dan opsi untuk select.

- Validasi dilakukan server-side; key reserved dinormalisasi menjadi `custom_*`.
- Jawaban tersimpan bersama pesan lead di blok `Data form:`.
- Form tetap dilindungi CSRF, honeypot, dan rate limit.

[shot:saas-cms-analytics|Pantau performa traffic dan konversi landing langsung dari panel admin|/saas/cms/landing/analytics]

## Publikasi & pratinjau

Setelah menyimpan, buka landing di tab baru untuk memeriksa hasil. Untuk konten halaman/artikel gunakan modul [CMS & Konten](/docs/website/cms-konten); untuk analitik kunjungan lihat [Analitik UTM](/docs/website/analitik-utm).
