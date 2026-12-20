---
title: Langganan, API Key, Webhook & Branding
description: Kelola perubahan paket langganan, kunci API, endpoint webhook, branding white-label, dan undangan anggota tim dari workspace tenant.
order: 2
updated: 2026-12-20
---

Workspace tenant (`/app/workspace`) juga menjadi tempat pengaturan integrasi dan identitas perusahaan.

## Langganan & checkout

- **Ganti paket** — pilih plan yang diinginkan; sistem membuat permintaan langganan atau mengarahkan ke checkout sesuai konfigurasi billing.
- **Checkout** — menyelesaikan tagihan langganan (jika gateway aktif).
- **Status langganan** — masa trial, aktif, expired, atau suspended terlihat di ringkasan workspace.

Perubahan paket ditinjau admin platform di `/saas/billing` (lihat [Billing & Payment Gateway](/docs/saas-admin/billing-gateway)).

## API Key

- Buat API key baru dengan nama/label dan masa berlaku sesuai kebijakan.
- Key ditampilkan sekali saat dibuat; simpan di secret manager.
- Cabut (`revoke`) key yang sudah tidak dipakai atau dicurigai bocor.
- API key dipakai untuk mengakses endpoint integrasi tanpa berbagi password pengguna.

## Webhook

- Daftarkan URL endpoint webhook untuk menerima event (order, pembayaran, langganan, dsb).
- Toggle aktif/nonaktif dan hapus endpoint.
- Pastikan endpoint merespons cepat `2xx`, memverifikasi signature/secret, dan idempoten terhadap pengiriman ulang.

## Branding & white-label

- Logo, favicon, warna primer/sekunder/aksen, serta pengaturan branding email/invoice.
- **Custom domain** white-label: tambahkan domain lalu verifikasi kepemilikan.
- Setelah terverifikasi, landing page dan manifest PWA dapat menampilkan identitas brand Anda.

## Undangan anggota

Owner/administrator dapat mengundang anggota ke toko dan mengatur perannya (Manager, Admin, Kasir, Gudang) sesuai kebutuhan cabang. Undangan diproses melalui halaman penerimaan undangan dan tercatat di audit.

## Praktik keamanan

1. Batasi jumlah API key aktif dan rotasi secara berkala.
2. Gunakan HTTPS publik untuk endpoint webhook.
3. Terapkan least privilege untuk anggota tim; jangan semua orang menjadi owner.
4. Periksa riwayat login dan aktivitas bila ada kecurigaan.
