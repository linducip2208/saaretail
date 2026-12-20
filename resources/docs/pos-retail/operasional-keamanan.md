---
title: Operasional Harian, Peran & Audit
description: Shift kasir & cash drawer, absensi, jadwal shift, pengeluaran, pengiriman, target penjualan, role per outlet, notifikasi, dan audit log.
order: 5
updated: 2026-12-20
---

Selain transaksi, POS Retail menyediakan modul operasional harian dan kontrol akses untuk menjaga konsistensi toko.

[shot:/marketing/screens/shifts.png|Shift kasir: modal awal, transaksi selama shift, dan rekonsiliasi tutup shift|/app]

## Shift & kas

- **Buka shift kasir** dengan modal awal (`cash drawer`).
- Selama shift, transaksi kasir tercatat per shift.
- **Tutup shift** dengan rekonsiliasi kas: hitung uang fisik vs sistem, catat selisih.
- Riwayat shift dapat diaudit per kasir/outlet.

## Absensi & jadwal tim

- **Absensi pegawai** — clock in/out, hadir, terlambat, izin, sakit.
- **Jadwal shift mingguan** per outlet/pegawai.
- Rekap absensi membantu perhitungan komisi/insentif.

[shot:/marketing/screens/attendances.png|Absensi pegawai: kehadiran, jadwal, dan status harian|/app]

## Pengeluaran & operasional

[shot:/marketing/screens/dashboard.png|Dashboard operasional toko: ringkasan penjualan, stok, dan aktivitas|/app]

- Catat **pengeluaran operasional** (sewa, listrik, gaji, biaya lain) per kategori.
- **Pengiriman/Delivery** untuk order antar dengan status kirim.
- **Target penjualan** per outlet/pegawai dan progresnya di dashboard.
- **Notifikasi** stok menipis, approval, dan event penting.

## Keamanan & peran

- Role default: **Owner, Manager, Admin, Kasir, Gudang** dengan permission berbeda.
- Pembatasan per outlet: owner memegang semua outlet; pengguna lain di-assign ke outlet tertentu.
- Threshold approval transaksi diatur di Pengaturan Sistem.
- Sesi login dilindungi rate limit dan audit; perubahan sensitif tercatat di audit log.

[shot:/marketing/screens/audit-logs.png|Audit Log: siapa mengubah apa dan kapan di seluruh sistem|/app]

## Routing & operasional API

- Endpoint internal POS: `/api/pos/products`, `/api/pos/barcode/{barcode}`, `/api/pos/display`, `/pos/validate-voucher`, `/pos/checkout`, `/api/pos/csrf` — semuanya membutuhkan sesi login kasir yang valid.
- Customer display `/pos/display` dibuka dari sesi kasir dan ter-scope outlet.
- Referensi endpoint publik ada di [API & Integrasi](/docs/integration/api-v1) dan `/docs/api`.

## Checklist harian

1. Buka shift & hitung modal awal.
2. Proses transaksi penjualan dan approval order besar.
3. Catat pengeluaran dan terima barang (PO) bila ada.
4. Tutup shift & rekonsiliasi kas.
5. Cek laporan penjualan/stok dan notifikasi kritis.
