---
title: Pendaftaran & Trial 14 Hari
description: Alur pendaftaran tenant baru di /daftar, pemilihan plan dan aplikasi pertama, provisioning database terisolasi, serta verifikasi email.
order: 2
updated: 2026-12-20
---

Halaman `/daftar` membuat perusahaan (tenant) baru beserta langganan trial dan database operasional yang terisolasi.

[shot:landing-register|Formulir pendaftaran tenant baru beserta pilihan plan dan aplikasi pertama|/daftar]

## Yang perlu disiapkan

- **Nama perusahaan** dan **Alamat Toko / ID Toko** (huruf kecil, angka, garis bawah; 3-32 karakter). Alamat Toko menjadi identitas subdomain.
- **Nama & email pemilik** serta password akun SaaS (minimal 8 karakter).
- **Paket langganan** (`Starter`, `Growth`, `Business`, `Enterprise`) dan siklus billing (`bulanan`, `kuartalan`, `tahunan`).
- **Aplikasi pertama** yang ingin diaktifkan, misalnya `pos-retail` atau `pos-resto`.
- **Kode referral reseller** (opsional) untuk mengaitkan pendaftaran dengan mitra.

## Alur yang terjadi setelah submit

1. Tenant dibuat dengan status awal `pending`, lalu job provisioning dijalankan.
2. `ProductSubscription` trial otomatis dibuat sesuai plan dan siklus billing.
3. `ProductTenant` untuk aplikasi pertama dibuat di database terisolasi, lalu dijalankan health check dan audit.
4. Jika adapter provisioning gagal, pendaftaran tetap tersimpan dan admin dapat menjalankan ulang dari panel `/saas/tenants`.
5. Email verifikasi dikirim ke alamat pemilik. Status akun menjadi aktif setelah verifikasi.

> **Catatan:** Lama trial mengikuti konfigurasi plan (`trial_days`, default 14 hari). Setelah trial berakhir, tenant masuk masa tenggang/expired sesuai pengaturan billing.

## Memilih paket

Perbandingan kuota outlet, user, transaksi, storage, dan add-on tampil di halaman harga dan dibaca langsung dari katalog billing database:

- `/harga/pos-retail`
- `/harga/pos-resto`
- `/harga/pos-bengkel`
- `/harga/pos-laundry`
- `/harga/pos-apotek`

[shot:landing-pricing|Halaman harga membaca plan dan add-on langsung dari database SAAS CORE|/harga/pos-retail]

## Setelah mendaftar

Admin platform dapat memantau tenant di [Tenant / Company](/docs/saas-admin/tenant-company), mengelola tagihan di [Billing & Payment Gateway](/docs/saas-admin/billing-gateway), dan memeriksa kesiapan database di [Provisioning Product Tenant](/docs/saas-admin/provisioning-product-tenant).
