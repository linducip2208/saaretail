---
title: Tenant / Company
description: Kelola seluruh perusahaan tenant di /saas/tenants: status langganan, profil, produk aktif, add-on, suspend/reactivate/archive, dan audit perubahan.
order: 2
updated: 2026-12-20
---

Menu **Tenant / Company** (`/saas/tenants`) menampilkan semua perusahaan yang terdaftar beserta status dan langganannya.

[shot:saas-tenants|Daftar tenant dengan perusahaan, slug, status, langganan, waktu provisioning, dan tautan detail|/saas/tenants]

## Daftar tenant

Kolom yang ditampilkan:

- **Perusahaan** dan **slug** tenant.
- **Status** — `active`, `pending`, `suspended`, `expired`, `archived`, `deletion_pending`.
- **Langganan** — plan aktif dan statusnya.
- **Provisioned** — waktu provisioning selesai/dijalankan.

Daftar mendukung pagination dan dapat difilter melalui query string standar.

## Detail tenant (`/saas/tenants/{tenant}`)

[shot:saas-tenant-show|Halaman detail tenant: profil perusahaan, aksi lifecycle, langganan, produk, dan add-on|/saas/tenants]

Halaman detail berisi:

### Aksi lifecycle
- **Ulangi provisioning** — menjalankan ulang job provisioning untuk tenant yang gagal/pending.
- **Suspend / Aktifkan kembali** — menonaktifkan atau mengaktifkan kembali akses tenant (data tetap utuh).
- **Arsipkan** — menyimpan tenant ke arsip tanpa menghapus data.
- **Ajukan penghapusan** — mengubah status ke `deletion_pending` untuk proses penghapusan terkendali.
- Semua aksi meminta alasan melalui field/konfirmasi dan tercatat di audit log.

### Profil perusahaan
Form untuk nama perusahaan, nama legal, NPWP/tax ID, kontak, dan alamat.

### Langganan & billing
- Mengganti plan/langganan, mengubah siklus, atau menjadwalkan perubahan plan.
- Melihat riwayat invoice dan status pembayaran.
- Mengaktifkan/menonaktifkan produk yang dapat diakses tenant.
- Mengaktifkan/menonaktifkan add-on (fitur tambahan) dengan validasi kuota.

## Status tenant yang umum

| Status | Arti |
|---|---|
| `pending` | Menunggu job provisioning selesai |
| `active` | Tenant aktif dan dapat digunakan |
| `suspended` | Akses ditangguhkan sementara, data tetap ada |
| `expired` | Masa langganan/trial habis |
| `archived` | Diarsipkan, tidak aktif |
| `deletion_pending` | Diajukan untuk penghapusan |

> **Perhatian:** Aksi suspend/archive/deletion berdampak langsung pada akses pengguna tenant. Pastikan alasan dan komunikasi ke pelanggan sudah jelas; semuanya tercatat di audit log.

## Terkait

- [Provisioning Product Tenant](/docs/saas-admin/provisioning-product-tenant)
- [Billing & Payment Gateway](/docs/saas-admin/billing-gateway)
- [Plan & Harga](/docs/saas-admin/plan-pricing)
