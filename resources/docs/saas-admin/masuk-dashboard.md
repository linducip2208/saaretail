---
title: Login & Dashboard Admin /saas
description: Gambaran panel admin Metronic di /saas: login superadmin, MFA, dashboard monitoring, statistik tenant & keuangan, sidebar, dan tampilan mobile.
order: 1
updated: 2026-12-20
---

Panel **`/saas`** adalah pusat kontrol seluruh platform. Tampilan memakai template admin Metronic dengan sidebar fixed, header sticky, dropdown akun, dan layout responsif untuk tablet/ponsel.

[shot:login-saas|Halaman login admin platform di /saas/masuk|/saas/masuk]

## Masuk ke panel

1. Buka `/saas/masuk` dan isi email serta password superadmin/staf.
2. Jika MFA aktif, masukkan kode 6 digit dari authenticator di `/saas/mfa`.
3. Setelah berhasil, Anda diarahkan ke `/saas`.

Menu akun di kanan atas berisi akses cepat ke **Keamanan & MFA**, **Notifikasi**, **Dashboard**, **Buka situs**, dan tombol **Keluar**.

## Dashboard (`/saas`)

[shot:saas-dashboard|Dashboard admin: kesehatan server DB, monitoring sistem, statistik tenant, dan tenant terbaru|/saas]

Komponen utama dashboard:

- **Kesehatan server DB (TCP)** — status server database utama dan cadangan (terjangkau / tidak).
- **Monitoring sistem** — queue driver, failed jobs, job provisioning menunggu/gagal, event keamanan 24 jam, tenant dengan folder backup, status maintenance mode.
- **Provisioning gagal (butuh aksi)** — daftar job provisioning gagal beserta tenant dan ringkasan error, dengan tautan ke detail tenant.
- **Kartu statistik** — total tenant, aktif, trial, suspended, expired, archived, langganan aktif, total user, cabang, plan aktif, MRR, ARR, pendapatan lunas, outstanding, pembayaran gagal, churn.
- **Pertumbuhan tenant (6 bulan)** dan **Adopsi produk** per produk.
- **Tenant terbaru** dengan status dan tautan cepat ke detail.

## Sidebar navigasi

Sidebar dikelompokkan menjadi:

- **Overview** — Dashboard.
- **Product & Audit** — Dashboard Produk, Daftar Produk, Audit Aplikasi, Product Blueprints.
- **Platform** — Tenant / Company, Product Tenant, Lisensi, Plan & Add-on, Plan Aplikasi & Cabang, Billing, Payment Gateway, Server DB, Backup & Restore.
- **Operasional** — Support Center, Reseller, Staf & Role, RBAC Matrix, CMS & Leads, Finalization Readiness, Notifikasi, Report Center, Audit Log, Keamanan & MFA.

Setiap tautan muncul sesuai permission pengguna. Sidebar dapat diciutkan di desktop (tombol di samping logo) dan menjadi drawer dengan tombol tutup di mobile/tablet.

[shot:saas-mobile|Tampilan dashboard /saas di layar mobile — sidebar berubah menjadi drawer|/saas]

[shot:saas-mobile-sidebar|Sidebar mobile terbuka dengan backdrop; klik area luar atau tombol tutup untuk menutup|/saas]

## Tips navigasi

- Header menampilkan breadcrumb `SAAS CORE / Judul halaman` di desktop.
- Tombol ikon rumah membuka situs publik, ikon lonceng membuka halaman notifikasi.
- Gunakan `Ctrl/Cmd + F` untuk mencari teks pada tabel; filter pencarian tersedia di halaman daftar.
