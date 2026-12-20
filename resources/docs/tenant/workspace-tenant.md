---
title: Workspace Tenant (/app/workspace)
description: Panduan panel perusahaan di /app/workspace: profil, cabang, pemakaian & batas plan, aktivasi produk, marketplace plan, API key, webhook, branding, dan support.
order: 1
updated: 2026-12-20
---

Setelah login sebagai pemilik/anggota toko dan memilih toko di `/pilih-toko`, Anda masuk ke `/app`. Menu **Workspace** membawa Anda ke `/app/workspace` untuk mengelola perusahaan, langganan, dan integrasi.

[shot:tenant-app|Dashboard operasional POS Retail setelah login tenant di /app|/app]

[shot:tenant-workspace|Halaman Workspace Tenant: profil perusahaan, pemakaian & batas plan, aplikasi & produk, marketplace plan|/app/workspace]

## Profil perusahaan & cabang

- Perbarui data perusahaan (nama, kontak, alamat, NPWP, logo/branding).
- Tambah dan kelola **cabang/outlet** serta produk yang dijual per cabang.
- Atur **preferensi notifikasi** (email/WhatsApp untuk event penting).

## Pemakaian & batas plan

Bagian **Pemakaian & batas plan** menampilkan metrik seperti jumlah outlet, user, transaksi bulanan, dan storage beserta batas plan aktif. Status `OK`, `Lewat batas`, atau `Mendekati batas` membantu Anda memutuskan kapan harus upgrade.

## Aplikasi & produk

- Melihat produk yang aktif untuk tenant (POS Retail, RestO, Bengkel, Laundry, Apotek).
- Mengaktifkan produk baru (membuat `ProductTenant` database terisolasi) atau menonaktifkannya.
- Membuka UI operasional vertikal di `/app/workspace/vertical/{produk}` bila produk aktif.

## Marketplace & plan

- Membandingkan paket bulanan/kuartalan/tahunan beserta kuota.
- Mengajukan perubahan paket (`subscription-request`) yang akan ditinjau admin, atau menyelesaikan checkout sesuai alur billing.
- Melihat status langganan dan tanggal berakhir trial.

## Menu pendukung workspace

| Menu | Fungsi |
|---|---|
| **Pemakaian & plan** | Metrik kuota dan perbandingan paket |
| **Paket Aplikasi & Cabang** | Plan khusus per produk/cabang |
| **Support Center** | Tiket bantuan ke tim platform |
| **Report Center** | Laporan agregat tenant |
| **API Key** | Buat/cabut kunci API untuk integrasi |
| **Webhook** | Daftarkan endpoint webhook, toggle aktif, dan hapus |
| **Branding / White-Label** | Logo, warna, custom domain & verifikasi domain |
| **Warehouse** | Kelola gudang untuk kebutuhan inventori |

Detail teknis API key dan webhook ada di [API & Integrasi](/docs/integration/api-v1) dan [Langganan, API Key & Webhook](/docs/tenant/langganan-api-webhook).

## Menambah karyawan & scope toko/aplikasi

Untuk menambah user karyawan, membatasi ke cabang/outlet tertentu, dan skenario Karyawan A untuk Toko A vs Karyawan B untuk Toko B + aplikasi B, ikuti panduan [Tambah User per Toko, Cabang & Aplikasi](/docs/tenant/tambah-user-dan-scope).

## Bantuan

Semua aksi workspace memerlukan sesi tenant yang valid. Jika terjadi error izin, pastikan peran Anda (owner/admin) memiliki akses ke cabang/produk terkait.
