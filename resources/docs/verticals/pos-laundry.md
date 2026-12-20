---
title: POS Laundry — Layanan, Order & Pickup
description: Aplikasi laundry kiloan/satuan dengan layanan & harga, order timbang/express, deposit, tahap produksi, pickup, UI workspace, dan API vertikal.
order: 3
updated: 2026-12-20
---

**POS Laundry** melayani laundry kiloan maupun satuan: layanan, order, tahap pengerjaan, pembayaran/deposit, dan pickup pelanggan.

[shot:saas-blueprints|Blueprint fitur produk SAAS CORE termasuk POS Laundry|/saas/product-blueprints]

## Fitur inti

- **Layanan laundry** — nama layanan (Cuci Kering, Setrika, Bed Cover), satuan (kg/pcs), harga, estimasi durasi, dan opsi express.
- **Order laundry** — pelanggan, layanan, berat/jumlah item, subtotal, catatan, dan status order.
- **Deposit/pembayaran** — catat pembayaran atau saldo deposit pelanggan.
- **Tahap produksi** — ubah status order mengikuti proses (diterima → dicuci → disetrika → siap diambil).
- **Pickup** — catat pengambilan oleh pelanggan beserta penerima dan waktu.

## UI operasional workspace

Buka `/app/workspace/vertical/pos-laundry` setelah produk aktif untuk tenant. Halaman memakai service domain `LaundryService` dan database Product Tenant terisolasi.

## API vertikal

Base URL: `/api/v1/vertical/pos-laundry` — token API + `X-Tenant-Slug` + entitlement produk.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/summary` | Ringkasan pelanggan, layanan, order, pickup |
| GET/POST | `/services` | Daftar / tambah layanan laundry |
| GET/POST | `/orders` | Daftar / buat order laundry |
| POST | `/orders/{order}/transition` | Ubah tahap order (express/normal) |
| POST | `/orders/{order}/pickup` | Catat pickup pelanggan |

## Skema database

Migrasi di `database/product-migrations/pos-laundry` menyiapkan tabel `customers`, `laundry_services`, `laundry_orders`, `laundry_pickups`, dan tabel pendukung pembayaran/tahap. Setiap tenant+produk memiliki database sendiri.
