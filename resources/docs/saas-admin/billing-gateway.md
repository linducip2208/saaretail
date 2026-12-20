---
title: Billing & Payment Gateway
description: Kelola invoice, pembayaran, kupon, permintaan langganan, serta konfigurasi payment gateway dinamis (Tripay) di /saas/billing dan /saas/payment-gateways.
order: 5
updated: 2026-12-20
---

Modul billing menangani tagihan langganan tenant, verifikasi pembayaran, refund, kupon, dan permintaan perubahan langganan. Payment gateway tidak di-hardcode: admin memilih provider, driver, channel, dan kredensial dari panel.

[shot:saas-billing|Halaman Billing: ringkasan invoice, pembayaran, kupon, dan permintaan langganan|/saas/billing]

## Billing (`/saas/billing`)

Fitur utama:

- **Invoice** — daftar invoice tenant dengan status, nominal, diskon, pajak, jatuh tempo, dan aksi bayar/PDF.
- **Pembayaran** — riwayat pembayaran dari gateway, aksi verifikasi manual dan refund.
- **Kupon** — buat dan aktif/nonaktifkan kupon diskon (nominal/persen, batas pemakaian, masa berlaku).
- **Permintaan langganan** — setujui atau tolak pengajuan perubahan paket/siklus dari tenant.
- **Ekspor** — unduh data invoice untuk rekap keuangan.
- Tagihan dapat dibayar melalui endpoint generik `POST /saas/billing/invoices/{invoice}/pay` yang memakai gateway aktif.

Akses: `billing.view` untuk melihat, `billing.manage` untuk aksi transaksi.

## Payment Gateway (`/saas/payment-gateways`)

[shot:saas-gateways|Konfigurasi payment gateway: pilih provider/driver, channel, mode sandbox/production, dan kredensial terenkripsi|/saas/payment-gateways]

Setiap gateway menyimpan:

- **Kode gateway** unik dan nama tampilan.
- **Provider bisnis** (misalnya **Tripay**), **driver/adapter** yang dipetakan di `config('saas.payment_drivers')`.
- **Channel** pembayaran yang diaktifkan (misalnya QRIS, VA, e-wallet) — channel default dibaca dari konfigurasi/DB, tanpa fallback hardcode.
- **Mode** sandbox/production dan **kredensial** (API key, private key, merchant code) yang disimpan terenkripsi.
- **Status aktif** dan pengaturan callback/webhook.

Webhook pembayaran SaaS diterima di:

`POST /api/v1/webhooks/saas/{gateway_code}`

Aplikasi POS juga mendukung format pembayaran Tripay melalui `config('saas.pos_payment_formats')` sehingga daftar channel/mode konsisten.

> **Keamanan:** Kredensial gateway tidak pernah ditampilkan penuh di UI. Gunakan HTTPS publik untuk URL callback di produksi, dan uji transaksi sandbox sebelum mengaktifkan production.

## Menambah provider baru

Driver gateway di-resolve dari peta `config('saas.payment_drivers')`. Untuk menambah provider, buat adapter yang mengimplementasikan kontrak driver, daftarkan di peta tersebut, lalu pilih driver di form gateway. Tidak perlu mengubah controller billing.

## Alur pembayaran tipikal

1. Tenant menerima invoice (atau membuka halaman pembayaran).
2. Sistem memanggil `POST /saas/billing/invoices/{invoice}/pay` → adapter membuat transaksi di provider.
3. Pengguna diarahkan ke halaman pembayaran provider.
4. Provider mengirim callback ke `/api/v1/webhooks/saas/{gateway_code}`.
5. Invoice ditandai lunas, langganan diperpanjang, dan event tercatat di audit log.
