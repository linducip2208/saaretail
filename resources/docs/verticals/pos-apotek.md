---
title: POS Apotek — Batch, Expiry, Resep & Dispensing FEFO
description: Aplikasi apotek dengan master obat, batch & kedaluwarsa, resep dokter, validasi farmasis, dispensing FEFO dengan rollback, UI workspace, dan API vertikal.
order: 4
updated: 2026-12-20
---

**POS Apotek** mengelola obat, batch kedaluwarsa, resep, dan dispensing dengan kontrol keselamatan farmasi.

[shot:saas-product-tenants|Product Tenant terisolasi untuk setiap produk termasuk POS Apotek|/saas/product-tenants]

## Fitur inti

- **Master obat** — nama, kode/SKU, kategori, satuan, harga, dan status aktif.
- **Batch & kedaluwarsa** — nomor batch, tanggal kedaluwarsa, stok per batch, dan peringatan obat mendekati kedaluwarsa (`expiring`).
- **Resep (prescription)** — pasien, dokter, daftar obat, dosis/aturan pakai, dan status resep.
- **Validasi farmasis** — resep harus divalidasi oleh farmasis sebelum dapat di-dispense (guard peran).
- **Dispensing FEFO** — pengambilan stok berdasarkan First Expired First Out; bila stok kurang atau gagal, transaksi di-rollback sehingga stok dan log tetap konsisten.
- **Dispensing log** — jejak setiap pengeluaran obat beserta batch yang dipakai.

## UI operasional workspace

Buka `/app/workspace/vertical/pos-apotek` setelah produk aktif untuk tenant. Halaman memakai service domain `ApotekService` di `packages/pos-core/src/Vertical` dan database Product Tenant terisolasi.

> **Keselamatan:** Validasi resep dan aturan FEFO harus selalu dijalankan di server (API/UI), bukan hanya di tampilan. Data batch/expiry tidak boleh diedit langsung tanpa jejak audit.

## API vertikal

Base URL: `/api/v1/vertical/pos-apotek` — token API + `X-Tenant-Slug` + entitlement produk.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/summary` | Ringkasan obat, batch, resep, log dispensing |
| GET/POST | `/medicines` | Daftar / tambah master obat |
| GET/POST | `/batches` | Daftar / tambah batch & kedaluwarsa |
| GET/POST | `/prescriptions` | Daftar / buat resep |
| POST | `/prescriptions/{prescription}/validate` | Validasi resep oleh farmasis |
| POST | `/prescriptions/{prescription}/dispense` | Dispensing FEFO + rollback otomatis bila gagal |
| GET | `/expiring` | Daftar batch mendekati kedaluwarsa |

## Skema database

Migrasi di `database/product-migrations/pos-apotek` menyiapkan tabel `medicines`, `medicine_batches`, `prescriptions`, `dispensing_logs`, dan tabel pendukung item resep. Database terisolasi per tenant+produk.
