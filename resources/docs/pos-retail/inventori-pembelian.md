---
title: Produk, Inventori & Pembelian
description: Kelola katalog produk, varian, barcode, stock opname mobile, transfer & mutasi stok, batch/FEFO, nomor seri, purchase order, supplier, dan hutang pemasok.
order: 2
updated: 2026-12-20
---

Modul inventori dan pembelian menjaga ketersediaan barang serta akurasi stok antar cabang.

[shot:/marketing/screens/products.png|Daftar produk dengan stok, harga, dan aksi cepat|/app]

## Data master produk

- **Kategori** (nested), **Merek**, **Satuan** + konversi (mis. 1 Kardus = 24 Pcs).
- Harga beli, jual, grosir, member; stok minimum & maksimum.
- **Barcode EAN-13 & SKU** otomatis siap discan.
- **Varian** produk (warna, ukuran, rasa) dengan stok per varian.
- Label harga & cetak label produk.

## Stock opname

[shot:/marketing/screens/stock-opnames.png|Sesi stock opname: bandingkan stok sistem dengan stok fisik|/app]

- Buat sesi opname per outlet/periode.
- Input stok fisik (termasuk stock take mobile lewat HP di rak gudang).
- Sistem menghitung selisih surplus/defisit, menunggu approval, lalu mengoreksi stok.
- Laporan akurasi stok per periode.

## Transfer & mutasi stok

[shot:/marketing/screens/stock-transfers.png|Transfer stok antar outlet dengan status Draft → Dikirim → Diterima|/app]

- **Transfer stok** antar outlet: stok asal berkurang, tujuan bertambah sesuai status.
- **Mutasi stok** mencatat setiap pergerakan (penjualan, pembelian, transfer, opname, adjustment, write-off) lengkap dengan referensi dan qty sebelum/sesudah.

[shot:/marketing/screens/stock-movements.png|Mutasi stok lengkap sebagai audit trail per produk dan outlet|/app]

## Batch, kedaluwarsa & fitur lanjutan

- **Batch & tanggal kedaluwarsa (FEFO)** — stok paling cepat kedaluwarsa keluar lebih dulu.
- **Nomor Seri / IMEI** per unit untuk barang bernilai tinggi.
- **Bin Location** — alamat rak setiap produk.
- **Write-off** barang rusak/hilang dengan alasan & approval.
- **Ramalan permintaan (demand forecast)** untuk rencana restock.

## Order pembelian & pemasok

[shot:/marketing/screens/purchase-orders.png|Order pembelian: alur Draft → Dipesan → Diterima dan update stok otomatis|/app]

- **Permintaan Pembelian** dari gudang/outlet.
- **Order Pembelian** ke pemasok; saat status Diterima stok bertambah otomatis.
- **Retur supplier** untuk barang rusak/salah — stok berkurang.
- **Konsinyasi**, **Kontrak Supplier**, dan **Rating Supplier**.
- **Hutang Supplier (AP)** dan pembayaran termin bertahap.

[shot:/marketing/screens/suppliers.png|Data pemasok beserta kontak dan ringkasan transaksi|/app]

## Praktik terbaik

1. Lakukan stock opname berkala (harian/mingguan untuk fast-moving).
2. Aktifkan stok minimum agar notifikasi stok menipis muncul.
3. Gunakan transfer stok untuk distribusi antar cabang daripada edit stok manual.
4. Catat write-off dengan approval untuk menjaga audit trail.
