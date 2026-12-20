---
title: FAQ, Bantuan & Kanal Lain
description: Tautan bantuan SAARetail: FAQ, formulir kontak, pusat bantuan di panel SaaS, API live, sitemap, llms.txt, dan catatan akun demo.
order: 3
updated: 2026-12-20
---

Butuh bantuan lebih lanjut? Berikut kanal dan halaman yang tersedia.

## Halaman bantuan publik

- **FAQ** — `/faq` — pertanyaan umum tentang produk, harga, trial, pembayaran, dan teknis.
- **Kontak** — `/kontak` — kirim pertanyaan/pesan ke tim; formulir memakai validasi server dan tersimpan sebagai lead di CMS.
- **Pusat bantuan di panel SaaS** — menu **Support Center** di `/saas/support` untuk tiket tenant dan knowledge base internal.
- **Blog & wawasan** — `/wawasan` — artikel tips bisnis, panduan fitur, dan berita produk.
- **Peta situs** — `/sitemap` (HTML), `/sitemap.xml`, `/robots.txt`, dan `/llms.txt` / `/llms-full.txt` untuk mesin/AI.

## Bantuan teknis

- **Referensi API live** — [`/docs/api`](/docs/api) berisi daftar route API `api/*`, method, URI, dan middleware.
- **Koleksi OpenAPI & Postman** — [`/docs/pos-retail-openapi.yaml`](/docs/pos-retail-openapi.yaml) dan [`/docs/pos-retail-postman.json`](/docs/pos-retail-postman.json).
- **API & Integrasi** — [panduan lengkap](/docs/integration/api-v1).
- **Operasional & deploy** — [panduan deployment & backup](/docs/operations/deploy-dan-backup).

## Akun demo

Instance **demo/local/testing** menampilkan daftar akun demo 5 role (Owner, Manager, Admin, Kasir, Gudang) di [halaman utama dokumentasi](/docs#demo-accounts-title) dengan password `password`. Daftar akun tersebut **tidak ditampilkan** di instance production yang bukan mode demo.

Untuk panel admin platform (`/saas`), akun superadmin dibuat melalui seeder/CLI dan sebaiknya dilindungi MFA.

## Melaporkan masalah

Saat melapor, sertakan:

1. URL halaman dan waktu kejadian.
2. Langkah reproduksi singkat.
3. Pesan error (bila ada) tanpa data sensitif seperti password/token.
4. Perangkat & browser yang digunakan.

Tim dapat memeriksa jejak di **Audit Log** (`/saas/audit`) dan log aplikasi `storage/logs/laravel.log`.

## Status & roadmap

Lihat [Roadmap & TODO](/docs/operations/roadmap-todo) untuk fitur yang sudah selesai dan pekerjaan lanjutan yang sedang berjalan.
