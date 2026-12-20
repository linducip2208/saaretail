---
title: Plan, Harga & Add-on
description: Kelola katalog paket langganan, harga bulanan/tahunan, kuota, dan add-on dari /saas/plans serta plan per aplikasi & cabang di /saas/product-plans.
order: 4
updated: 2026-12-20
---

Semua harga yang tampil di landing dan ditagihkan ke tenant berasal dari katalog database yang dikelola di panel admin.

[shot:saas-plans|Halaman Plan & Add-on: daftar paket, harga, kuota, dan pengaturan add-on|/saas/plans]

## Plan & Add-on (`/saas/plans`)

- Membuat dan mengubah plan langganan: nama, **kode paket**, harga bulanan, harga tahunan/kuartalan, masa trial (`trial_days`), kuota outlet, user, transaksi bulanan, storage, dan fitur.
- Mengatur **add-on** (fitur tambahan) yang dapat diaktifkan per tenant: nama, **kode add-on**, harga, dan produk terkait.
- Perubahan harga langsung dipakai oleh kalkulasi invoice baru dan halaman harga publik.
- Akses membutuhkan `plans.view` untuk melihat dan `plans.manage` untuk mengubah.

## Plan Aplikasi & Cabang (`/saas/product-plans`)

[shot:saas-product-plans|Plan per aplikasi dan cabang: harga bulanan, kuartalan, tahunan, serta batas kuota|/saas/product-plans]

Halaman ini mengelola paket spesifik per produk (POS Retail, POS RestO, POS Bengkel, POS Laundry, POS Apotek) termasuk batas jumlah cabang/outlet, user, dan harga per siklus billing.

- Setiap produk dapat memiliki beberapa plan dengan kuota berbeda.
- Landing page `/harga/{product}` menampilkan tab per produk dan tabel perbandingan paket dari data ini.
- Perubahan plan tercatat di audit log.

## Relasi dengan billing

1. Tenant mendaftar trial dan otomatis mendapat `ProductSubscription` sesuai plan.
2. Saat trial berakhir, invoice dibuat berdasarkan harga plan dan siklus billing aktif.
3. Pembayaran dapat dilakukan melalui payment gateway yang dikonfigurasi di [Payment Gateway](/docs/saas-admin/billing-gateway).
4. Admin dapat mengganti atau menjadwalkan perubahan plan tenant di [detail tenant](/docs/saas-admin/tenant-company).

> **Tips:** Isi kode paket dan add-on secara konsisten karena dipakai oleh sistem billing, laporan, dan integrasi API.
