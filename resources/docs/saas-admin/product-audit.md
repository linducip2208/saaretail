---
title: Produk, Repositori & Audit Aplikasi
description: Pusat pengelolaan katalog produk, repository, versi, status integrasi, audit kesiapan 13 kategori, dan blueprint fitur di panel /saas.
order: 3
updated: 2026-12-20
---

Menu **Product & Audit** mencakup dashboard produk, daftar produk, detail produk, audit aplikasi, dan product blueprints.

[shot:saas-products|Dashboard Product Management & Application Audit: skor kesiapan, perbandingan produk, dan aktivitas audit|/saas/products]

## Dashboard Produk (`/saas/products`)

- Total produk, produk aktif, siap produksi, belum diaudit.
- Jumlah produk dengan temuan kritis (FAIL) dan rata-rata skor kesiapan.
- Grafik batang **skor kesiapan per produk** dan **rata-rata skor per kategori audit**.
- Tabel **perbandingan seluruh produk**: repository, versi/framework, status pengembangan, status produksi, status integrasi SAAS CORE, skor kesiapan, audit terakhir.
- Aktivitas audit terbaru dengan tautan detail.

## Daftar & detail produk

[shot:saas-product-list|Daftar produk dengan pencarian, filter status, dan akses cepat ke detail|/saas/products/list]

Halaman detail produk memiliki tab:

1. **Ringkasan** — informasi produk, status, dan ringkasan audit.
2. **Repository Management** — URL repository, visibilitas, status akses/sinkronisasi, dan tombol sync repository.
3. **Product Version** — daftar versi dan framework, tambah versi baru.
4. **Integration Status** — status integrasi dengan SAAS CORE.
5. **Audit History** — riwayat audit produk dan tombol jalankan audit repository.

[shot:saas-product-show|Detail produk dengan tab Ringkasan, Repository, Version, Integration, dan Audit History|/saas/products]

Aksi tersedia sesuai permission: `products.view`, `products.manage`, dan `products.audit`.

## Audit aplikasi (`/saas/audits`)

[shot:saas-audits|Daftar audit aplikasi dengan skor, status, sumber, dan auditor|/saas/audits]

Audit menilai kesiapan produk ke dalam **13 kategori** (arsitektur & kualitas kode, keamanan, database, API, UI/UX, performa, testing, dokumentasi, deployment, integrasi SAAS CORE, dan lainnya).

- **Audit Baru** (`/saas/audits/create`) memungkinkan input skor, status per kategori, temuan, dan bukti secara manual.
- **Jalankan Audit Repository** memeriksa repository produk secara otomatis untuk menghasilkan temuan awal.
- Status kategori: PASS, WARNING, FAIL, NOT AUDITED. Skor hanya dihitung dari kategori yang memiliki bukti.

[shot:saas-audit-create|Form audit manual dengan 13 kategori penilaian kesiapan aplikasi|/saas/audits/create]

## Product Blueprints

[shot:saas-blueprints|Daftar blueprint fitur per produk beserta status implementasi|/saas/product-blueprints]

Blueprint menyimpan daftar fitur yang diharapkan untuk setiap produk (platform induk maupun repository terkait), status implementasi, dan snapshot perkembangannya. Fitur unggulan dari blueprint juga dipakai sebagai sumber konten landing page `/fitur`.

[shot:saas-blueprint-show|Detail blueprint produk: status fitur per kategori dan riwayat snapshot|/saas/product-blueprints]

Dari halaman blueprint, admin dengan permission `products.manage` dapat mengubah status fitur, menjalankan seed blueprint, dan membuat snapshot baru.
