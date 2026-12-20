---
title: Server, Backup, Lisensi, Support, Laporan & Monitoring
description: Modul operasional pendukung di /saas: Server DB, Backup & Restore, Lisensi, Support Center, Report Center, Notifikasi, Finalization Readiness, dan Audit Log.
order: 9
updated: 2026-12-20
---

Selain tenant dan billing, panel `/saas` menyediakan modul operasional untuk menjaga platform tetap sehat dan terukur.

## Server DB (`/saas/servers`)

[shot:saas-servers|Manajemen server database: host, port, status, dan pengaturan server utama/cadangan|/saas/servers]

Kelola daftar server database yang dipakai platform dan tenant, termasuk host, port, status, dan konfigurasi server. Dashboard utama menampilkan hasil pengecekan TCP (terjangkau/tidak).

## Backup & Restore (`/saas/backups`)

[shot:saas-backups|Halaman Backup & Restore: daftar tenant, status backup, dan aksi restore dengan konfirmasi slug|/saas/backups]

- Melihat tenant yang memiliki folder backup dan status terakhir.
- Menjalankan backup database tenant.
- Restore membutuhkan konfirmasi dengan mengetik ulang slug tenant untuk mencegah kesalahan.

> **Penting:** Uji restore terjadwal di lingkungan staging secara berkala; jangan hanya mengandalkan keberadaan file backup.

## Lisensi (`/saas/licenses`)

[shot:saas-licenses|Manajemen lisensi produk: masa berlaku, status, perangkat terdaftar, renew/suspend/revoke|/saas/licenses]

- Membuat lisensi untuk tenant, memperpanjang (`renew`), menangguhkan, atau mencabut lisensi.
- Melihat perangkat yang terdaftar dan mencabut perangkat tertentu.
- Cek status lisensi dari CLI: `php artisan license:status [--domain=] [--json]`.

Lisensi mengikat domain dan `APP_KEY` (lock dienkripsi dengan HKDF `APP_KEY + domain`); jangan generate ulang `APP_KEY` setelah pairing.

## Reseller & dukungan

- **Support Center** (`/saas/support`) — tiket dari tenant, balasan, lampiran, status, dan knowledge base internal.
- **Report Center** (`/saas/reports`) — laporan agregat platform dan ekspor asinkron.

[shot:saas-support|Support Center: daftar tiket tenant, status, prioritas, dan knowledge base|/saas/support]

[shot:saas-reports|Report Center: laporan agregat dan riwayat ekspor|/saas/reports]

## Notifikasi (`/saas/notifications`)

[shot:saas-notifications|Manajemen notifikasi: template, retry pengiriman gagal, dan riwayat|/saas/notifications]

- Kelola template notifikasi email/WhatsApp.
- Retry pengiriman yang gagal.
- Pantau antrean notifikasi.

## Finalization Readiness (`/saas/readiness`)

[shot:saas-readiness|Halaman kesiapan finalisasi: checklist bukti, skor, dan status kesiapan rilis|/saas/readiness]

Berisi checklist kesiapan platform beserta bukti dan skornya. Berguna untuk rapat rilis dan audit internal.

## Audit Log (`/saas/audit`)

[shot:saas-audit-log|Audit Log: jejak aksi admin platform beserta waktu, aktor, dan detail|/saas/audit]

Mencatat aksi penting admin (login, perubahan tenant, billing, CMS, provisioning, keamanan) lengkap dengan aktor, waktu, dan detail. Akses membutuhkan permission `audit.view`.

## Ringkasan permission modul

| Modul | Permission |
|---|---|
| Server & Backup | `servers.manage` |
| Lisensi & Produk | `products.manage` |
| Support | `support.manage` |
| Reseller | `resellers.manage` |
| Laporan | `reports.view` |
| Notifikasi & Readiness | `monitoring.view` |
| Audit Log | `audit.view` |
