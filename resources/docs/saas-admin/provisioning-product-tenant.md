---
title: Provisioning & Product Tenant
description: Kelola database terisolasi per produk/tenant di /saas/product-tenants: buat product tenant, health check, retry, suspend, reactivate, dan migrasi skema vertikal.
order: 6
updated: 2026-12-20
---

Setiap kombinasi tenant dan produk yang diaktifkan mendapat **database Product Tenant** sendiri. Halaman `/saas/product-tenants` memantau dan mengoperasikan database tersebut.

[shot:saas-product-tenants|Daftar Product Tenant: status provisioning, health check, dan aksi retry/suspend/reactivate|/saas/product-tenants]

## Konsep isolasi

| Lapisan | Isi |
|---|---|
| **Central DB** | Tenant, langganan, invoice, katalog produk, plan, CMS, audit platform |
| **Tenant DB** (`retail_tenant_*`) | Data operasional POS Retail per toko |
| **Product Tenant DB** | Data aplikasi vertikal (RestO, Bengkel, Laundry, Apotek) per tenant+produk |

`ProductTenantDatabaseManager` membuka koneksi ke database product tenant saat request, lalu mengembalikannya ke koneksi central setelah selesai. Skema tabel vertikal disediakan oleh migrasi di `database/product-migrations/{pos-resto,pos-bengkel,pos-laundry,pos-apotek}`.

## Operasi di panel

- **Buat Product Tenant** — pilih tenant dan produk; sistem menyiapkan database, menjalankan migrasi skema produk, dan mencatat status.
- **Health Check** — menguji koneksi dan status skema database product tenant.
- **Retry** — menjalankan ulang provisioning yang gagal.
- **Suspend / Reactivate** — menonaktifkan atau mengaktifkan kembali akses product tenant.
- **Detail** — melihat log langkah provisioning, status, dan riwayat.

Akses membutuhkan permission `tenants.manage`; semua aksi tercatat di audit log.

## Jenis kegagalan umum

- Kredensial database provisioning belum diatur (role kurang izin `CREATE DATABASE`/`GRANT`).
- Server database tidak terjangkau.
- Migrasi skema gagal karena versi database tidak kompatibel.

Perbaiki penyebabnya lalu klik **Retry**. Jika tetap gagal, periksa log di halaman detail dan `storage/logs/laravel.log`.

## Kaitan dengan ulangan otomatis saat registrasi

Saat pendaftaran `/daftar`, tenant mendapat `ProductSubscription` trial dan `ProductTenant` untuk aplikasi pertama. Jika adapter provisioning gagal, pendaftaran tidak dibatalkan; admin dapat menindaklanjuti dari [Tenant / Company](/docs/saas-admin/tenant-company) atau halaman ini.

## Akses operasional tenant

Setelah product tenant sehat, pengguna tenant membuka:

- `/app/workspace` — ringkasan langganan, cabang, produk, API key, webhook, branding.
- `/app/workspace/vertical/{produk}` — UI operasional RestO, Bengkel, Laundry, atau Apotek.
- API vertikal: `/api/v1/vertical/{produk}/...` (lihat [API & Integrasi](/docs/integration/api-v1)).
