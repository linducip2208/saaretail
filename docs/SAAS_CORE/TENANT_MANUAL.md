# TENANT MANUAL — Tenant Dashboard `/app/workspace`

Akses: login di `/login` dengan email+password akun pusat, lalu sistem otomatis masuk toko
(1 toko) atau menampilkan pemilih toko (`/pilih-toko`).

## 1. Ringkasan perusahaan
`/app/workspace` menampilkan nama perusahaan, slug tenant, status, jumlah cabang & pengguna,
plan aktif, status langganan, tanggal akhir trial, serta pemakaian vs batas plan
(outlet, user, transaksi bulan ini, storage).

## 2. Aplikasi & Produk
- Daftar produk tersedia (POS Retail, POS Resto, POS Laundry, dst) dan status aktif/belum.
- Owner/admin dapat **Mengaktifkan** produk lain (dibatasi `max_products` plan; bila
  tercapai muncul pesan error — hubungi admin untuk upgrade plan).
- Produk **POS Retail** adalah aplikasi utama dan tidak dapat dinonaktifkan dari halaman ini.
- Anggota non-manager (kasir) hanya bisa melihat.

## 3. Cabang
- Daftar cabang (outlet) tenant.
- Owner/admin dapat menambah cabang (dibatasi `max_outlets` plan).
- Setiap cabang memiliki **mapping produk** eksplisit: centang produk yang dipakai cabang
  (hanya produk yang berstatus entitled di tenant) lalu Simpan.
- Cabang baru otomatis dipetakan ke `pos-retail`.

## 4. Langganan & Invoice
- Daftar invoice langganan terbaru beserta status dan jatuh tempo.

## 5. Aplikasi POS Retail
- `/app` membuka dashboard retail (penjualan, produk, inventory, purchasing, pelanggan,
  keuangan, laporan, CMS/website, tim).
- Bila entitlement `pos-retail` dinonaktifkan admin, akses `/app` ditolak 403.

## 6. Tim & undangan
- Owner/manager mengundang anggota di `/app/team/undangan`; penerima menerima tautan 7 hari.
- Pengguna baru membuat password; email otomatis terverifikasi lewat tautan undangan.
- MFA & keamanan akun: `/mfa/kelola` (aktifkan TOTP, kode pemulihan, keluar semua perangkat).

## 7. Marketplace, Support & Notifikasi
- **Marketplace & Plan**: perbandingan plan aktif (harga bulanan/kuartalan/tahunan + batas)
  dan form permintaan upgrade/downgrade/renew/cancel (diproses admin).
- **Support Center**: `/app/workspace/support` — buat tiket, balas, lampiran, tutup tiket,
  baca knowledge base. Lihat `SUPPORT_GUIDE.md`.
- **Notifikasi**: ringkasan in-app di workspace + preferensi per event/channel (`in_app`,
  `email`). Lihat `NOTIFICATION_GUIDE.md`.
- **Checkout & Add-on (v1.2)**: tombol **Buat invoice checkout** (plan aktif setelah lunas),
  daftar add-on aktif, pemakaian API bulanan, riwayat usage metrics.

## 8. Bantuan
- Hubungi admin platform untuk upgrade plan, penambahan kapasitas, atau kendala billing.
- Status langganan nonaktif akan menampilkan 402 saat mengakses aplikasi.
