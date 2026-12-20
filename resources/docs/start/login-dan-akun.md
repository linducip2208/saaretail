---
title: Login Admin SaaS & Aplikasi Toko
description: Cara masuk ke panel superadmin /saas dengan MFA, login multi-toko di /login, perbedaan peran admin dan tenant, serta keamanan akun.
order: 3
updated: 2026-12-20
---

Ada dua pintu masuk yang berbeda: **panel platform** untuk superadmin, dan **aplikasi toko** untuk pemilik/staf tenant.

[shot:login-saas|Halaman login admin platform di /saas/masuk dengan tampilan Metronic|/saas/masuk]

## 1. Admin platform (`/saas/masuk`)

Dipakai oleh superadmin dan staf platform untuk mengontrol seluruh tenant, produk, billing, CMS, dan keamanan.

- URL: `/saas/masuk`
- Setelah login berhasil, Anda diarahkan ke dashboard `/saas`.
- Jika akun mengaktifkan MFA, sistem meminta kode 6 digit dari aplikasi authenticator di `/saas/mfa`.
- Percobaan login dibatasi (`throttle:10,1`) untuk mencegah brute force.

> **Keamanan:** Aktifkan MFA dan periksa riwayat login di menu [Keamanan & MFA](/docs/saas-admin/staff-rbac-keamanan). Jangan bagikan kredensial superadmin.

## 2. Aplikasi toko (`/login`)

Dipakai oleh owner, manager, admin, kasir, dan gudang tenant.

[shot:login-tenant|Halaman login terpadu POS Retail dengan panel brand di sisi kiri|/login]

Alur login terpadu:

1. Masukkan email dan password akun global.
2. Jika email belum terverifikasi, sistem mengarahkan ke halaman verifikasi.
3. Jika akun terdaftar di lebih dari satu toko, Anda memilih toko di `/pilih-toko`.
4. Setelah toko dipilih, sesi tenant aktif dan Anda masuk ke `/app` (POS Retail) atau `/app/workspace`.

## Peran & cakupan akses

| Peran | Area utama |
|---|---|
| **Superadmin** | `/saas` — semua modul platform dan semua tenant |
| **Staf platform** | `/saas` sesuai permission role (`tenants.manage`, `billing.view`, `cms.manage`, dll) |
| **Owner toko** | `/app` dan `/app/workspace` — semua outlet, laporan, pengaturan |
| **Manager / Admin** | Operasional toko sesuai outlet dan permission |
| **Kasir** | `/pos` — transaksi penjualan, barcode, struk |
| **Gudang** | Stok, stock opname, purchase order, transfer stok |

## Lupa password & sesi

- Reset password tersedia melalui tautan lupa password di halaman login; respons selalu generik untuk mencegah enumerasi email.
- Logout admin: tombol **Keluar** di menu profil kanan atas, atau `POST /saas/keluar`.
- Logout toko: `POST /logout`; cookie `tenant_slug` dibersihkan.

Detail konfigurasi role dan matriks izin ada di [Staf, RBAC & Keamanan](/docs/saas-admin/staff-rbac-keamanan).
