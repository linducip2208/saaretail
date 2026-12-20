---
title: POS RestO — Meja, Menu, Order & Kitchen Display
description: Aplikasi restoran/cafe dengan database Product Tenant terisolasi: area & meja, kategori/menu, order, kitchen ticket, pembayaran, UI workspace, dan API vertikal.
order: 1
updated: 2026-12-20
---

**POS RestO** melayani cafe, restoran, dan rumah makan: manajemen meja, menu, order, dapur (kitchen display), dan pembayaran.

[shot:/marketing/screens/table-restos.png|Daftar meja restoran beserta status ketersediaan|/app]

## Fitur inti

- **Area & meja** — buat area (Indoor, Outdoor, Lantai 2) dan meja dengan kode, kapasitas, serta status (`available`, terisi, reservasi).
- **Kategori & menu** — kategori menu, nama item, SKU, harga, deskripsi, station dapur (bar/kitchen), status tersedia.
- **Order** — buat order per meja/outlet, tambah item, hitung total, ubah status order.
- **Kitchen Display** — tiket dapur otomatis dari item order; ubah status tiket (antri → diproses → siap → selesai).
- **Pembayaran** — tandai order dibayar dengan metode pembayaran dan nominal.

[shot:/marketing/screens/kitchen-tickets.png|Kitchen tickets untuk layar dapur restoran|/app]

## UI operasional workspace

Buka `/app/workspace/vertical/pos-resto` setelah produk aktif untuk tenant. Halaman ini memakai service domain `RestoService` di `packages/pos-core/src/Vertical` dan database Product Tenant terisolasi.

> **Prasyarat:** Produk `pos-resto` harus aktif untuk tenant dan Product Tenant harus berstatus sehat (lihat [Provisioning Product Tenant](/docs/saas-admin/provisioning-product-tenant)).

## API vertikal

Base URL: `/api/v1/vertical/pos-resto` — membutuhkan token API, header `X-Tenant-Slug`, dan entitlement produk.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/summary` | Ringkasan jumlah meja, menu, order, tiket dapur |
| GET | `/menu` | Daftar menu + kategori |
| POST | `/menu-items` | Tambah item menu |
| GET/POST | `/tables` | Daftar / tambah meja |
| GET/POST | `/orders` | Daftar / buat order |
| POST | `/orders/{order}/transition` | Ubah status order |
| POST | `/orders/{order}/pay` | Bayar order |
| POST | `/kitchen/{ticket}/transition` | Ubah status tiket dapur |

Semua operasi berjalan di database product tenant dan koneksi dikembalikan ke central di blok `finally`, sehingga isolasi data tetap terjaga.

## Skema database

Tabel utama (dari `database/product-migrations/pos-resto`): `resto_tables`, `menu_categories`, `menu_items`, `resto_orders`, `kitchen_tickets`, dan tabel pendukung outlet/transaksi.
