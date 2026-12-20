---
title: Kasir POS (/pos) & Transaksi Penjualan
description: Panduan kasir POS Retail: multi-outlet, tipe order dinamis, barcode/kamera, tahan keranjang, voucher & gift card, DP/cicilan, pembayaran multi-metode, struk thermal, dan customer display.
order: 1
updated: 2026-12-20
---

Halaman `/pos` adalah antarmuka kasir cepat berbasis browser untuk POS Retail. Kasir memilih outlet aktif, menambahkan item, lalu menyelesaikan pembayaran.

[shot:/marketing/screens/pos-web.png|Antarmuka kasir POS Retail (/pos) dengan pencarian produk, keranjang, dan aksi cepat|/pos]

## Alur transaksi

1. Pilih **outlet aktif** (multi-outlet).
2. Pilih **tipe order** dinamis dari Pengaturan Sistem (Walk-in, Member, Takeaway, Delivery, Online, dsb).
3. Tambah item dengan **scan barcode** (USB scanner/kamera HP) atau pilih dari katalog produk.
4. Sesuaikan qty, diskon, pajak; kalkulasi subtotal → diskon → pajak → total otomatis.
5. Pilih pelanggan (opsional) untuk poin loyalitas/member tier.
6. Selesaikan pembayaran multi-metode dengan kembalian otomatis.
7. Cetak struk thermal dan tampilkan total di **customer display** (`/pos/display`).

## Fitur kasir lanjutan

- **Tahan keranjang (Hold)** — simpan transaksi belum selesai dengan label, lanjutkan kapan saja.
- **Voucher & Gift Card** — verifikasi voucher pelanggan, jual/isi saldo, dan tukarkan gift card.
- **DP & Cicilan** — terima uang muka, ubah transaksi menjadi cicilan mingguan/2-mingguan/bulanan dengan jadwal bayar otomatis.

[shot:/marketing/screens/installments.png|Manajemen cicilan pelanggan beserta jadwal pembayaran|/app]

- **Multi-metode pembayaran** — Tunai, Debit, QRIS/kanal digital sesuai konfigurasi metode pembayaran.

[shot:/marketing/screens/payment-methods.png|Master metode pembayaran yang dapat dikonfigurasi|/app]

## Daftar penjualan & approval

- Semua transaksi muncul di **Daftar Penjualan** dengan filter outlet, pelanggan, status, dan tanggal.
- Order di atas **threshold approval** otomatis berstatus `pending_approval` dan harus disetujui di dashboard.
- Setiap keputusan approval dan pembatalan tercatat di audit log.
- Struk/nota dapat dicetak ulang dari detail order.

## Shortcut & keyboard

- `F1` Cari produk, `F2` Bayar, `F3` Scan, `F4` Bersihkan, `F5` Hold, `Esc` Tutup panel (mengikuti tampilan POS).
- Memindai barcode langsung menambahkan produk ke keranjang bila SKU/barcode unik.

> **Tips:** Siapkan produk dengan harga, stok, dan barcode EAN-13 dari menu Produk agar alur scan berjalan cepat.
