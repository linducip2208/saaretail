---
title: POS Bengkel — Work Order & Estimasi Servis
description: Aplikasi bengkel/service dengan work order, item jasa & sparepart, alur status servis, histori pelanggan/kendaraan, UI workspace, dan API vertikal.
order: 2
updated: 2026-12-20
---

**POS Bengkel** membantu bengkel motor/mobil mengelola antrean servis, estimasi biaya, pengerjaan, dan pengambilan kendaraan.

[shot:saas-products|Katalog produk SAAS CORE menampilkan POS Bengkel beserta status pengembangan & integrasinya|/saas/products]

## Fitur inti

- **Work Order** — buat order servis dengan pelanggan, kendaraan (plat, merek, tipe), keluhan, dan estimasi.
- **Item pekerjaan** — tambah jasa dan sparepart beserta qty, harga, dan subtotal.
- **Status servis** — alur kerja dari penerimaan → diagnosa/pengerjaan → selesai → diambil, dengan riwayat perubahan.
- **Pelanggan & kendaraan** — database pelanggan dan kendaraan untuk servis berulang.
- **Sparepart** — data stok sparepart yang dipakai pada work order.

## UI operasional workspace

Buka `/app/workspace/vertical/pos-bengkel` setelah produk aktif untuk tenant. Halaman memakai service domain `BengkelService` dan database Product Tenant terisolasi.

> **Prasyarat:** Produk `pos-bengkel` aktif dan Product Tenant sehat. Jika belum, aktifkan dari [Workspace Tenant](/docs/tenant/workspace-tenant) atau periksa [Product Tenant](/docs/saas-admin/provisioning-product-tenant).

## API vertikal

Base URL: `/api/v1/vertical/pos-bengkel` — token API + `X-Tenant-Slug` + entitlement produk.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/summary` | Ringkasan jumlah pelanggan, kendaraan, sparepart, work order |
| GET/POST | `/work-orders` | Daftar / buat work order |
| POST | `/work-orders/{workOrder}/items` | Tambah jasa/sparepart ke work order |
| POST | `/work-orders/{workOrder}/transition` | Ubah status work order |

## Skema database

Migrasi di `database/product-migrations/pos-bengkel` menyiapkan tabel `customers`, `vehicles`, `spare_parts`, `work_orders`, dan tabel pendukung item/transisi. Database dibuat terpisah per tenant+produk sehingga data bengkel tidak bercampur dengan tenant lain.
