---
title: Laporan & Keuangan
description: Ringkasan laporan penjualan, keuangan, laba rugi, neraca, arus kas, piutang, pajak, stok, pelanggan, promo, forecast, serta ekspor CSV/PDF/Excel.
order: 4
updated: 2026-12-20
---

Grup menu **Laporan** menyediakan laporan operasional dan keuangan dengan filter outlet serta rentang tanggal.

[shot:/marketing/screens/laporan-penjualan.png|Laporan penjualan: chart pendapatan & transaksi, komposisi pembayaran, dan produk teratas|/app]

## Laporan penjualan

- Chart combo pendapatan + jumlah transaksi.
- Doughnut komposisi metode pembayaran.
- Top produk berdasarkan qty dan revenue.
- Rata-rata nilai transaksi dan perbandingan periode.
- Filter outlet, kasir, pelanggan, dan tanggal.

## Laporan keuangan

[shot:/marketing/screens/laporan-keuangan.png|Laporan keuangan dengan ringkasan pendapatan, biaya, dan laba|/app]

Tersedia laporan:

- **Keuangan**, **Laba Rugi**, **Neraca**, **Arus Kas**, dan **Kas**.
- **Komisi**, **Tutup Hari**, **Profit**, **Piutang**, dan **Pembatalan**.
- **Pajak**, **Hutang Supplier (AP)**, dan **Piutang Pelanggan**.
- **Forecast arus kas** untuk perencanaan keuangan.

## Laporan stok

[shot:/marketing/screens/laporan-stok.png|Laporan stok: stok menipis, overstock, mutasi, dan nilai inventori|/app]

- Produk di bawah stok minimum dan overstock.
- Akurasi stock opname.
- Mutasi stok per periode.
- Nilai inventori (cost × qty).
- Stok lambat bergerak (slow moving).

## Laporan pelanggan & promo

- Pelanggan teratas berdasarkan belanja/frekuensi.
- Efektivitas diskon, voucher, dan promo.
- Laporan penjualan per kategori/merek.

## Ekspor laporan

Banyak laporan mendukung ekspor **CSV, PDF, dan Excel (XLSX)** melalui route ekspor khusus, misalnya:

- `/export/laporan/penjualan`, `/export/laporan/penjualan-item`, `/export/laporan/keuangan`, `/export/laporan/stok`
- `/export/laporan/laba-rugi`, `/export/laporan/neraca`, `/export/laporan/arus-kas`
- `/export/laporan/pajak`, `/export/laporan/pelanggan`, `/export/laporan/promo`
- `/export/laporan/komprehensif/xlsx`

> **Tips:** Jadwalkan tutup hari dan backup rutin agar laporan periode hanya mencerminkan transaksi yang sah.
