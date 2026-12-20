---
title: Ringkasan Produk & Arsitektur
description: Kenali SAARetail, SAAS CORE, enam solusi bisnis, peran setiap panel, dan peta URL utama platform.
order: 1
updated: 2026-12-20
---

**SAARetail** adalah ekosistem aplikasi bisnis multi-tenant dengan **SAAS CORE** sebagai platform induk. Satu akun perusahaan dapat berlangganan beberapa aplikasi, masing-masing dengan database terisolasi, kontrol akses, dan laporan sendiri.

[shot:landing-home|Landing page publik SAAS CORE yang dikelola penuh dari CMS|/]

## Enam solusi dalam satu platform

| Produk | Cocok untuk | URL operasional |
|---|---|---|
| **POS Retail** | Toko, minimarket, retail | `/app`, `/pos` |
| **POS RestO** | Cafe, restoran, rumah makan | `/app/workspace/vertical/pos-resto` |
| **POS Bengkel** | Bengkel, service, sparepart | `/app/workspace/vertical/pos-bengkel` |
| **POS Laundry** | Laundry kiloan & satuan | `/app/workspace/vertical/pos-laundry` |
| **POS Apotek** | Apotek & toko kesehatan | `/app/workspace/vertical/pos-apotek` |
| **SAAS CORE** | Pemilik platform / superadmin | `/saas` |

## Peta URL utama

- `/` — landing page publik (dikelola dari CMS, 3 pilihan template).
- `/produk`, `/harga/{product}`, `/fitur`, `/tentang`, `/kontak`, `/wawasan` — halaman publik.
- `/daftar` — pendaftaran trial tenant baru.
- `/saas/masuk` — login admin platform (**superadmin**), panel di `/saas`.
- `/login` — login pemilik/tim toko, lalu pilih toko di `/pilih-toko`.
- `/app/workspace` — workspace perusahaan: langganan, cabang, produk, API key, webhook, branding.
- `/docs` — dokumentasi yang sedang Anda baca, `/docs/api` — referensi API live.

## Model isolasi data

1. **Central database** menyimpan tenant, langganan, invoice, katalog produk, plan, CMS, dan audit platform.
2. **Database tenant** (`retail_tenant_*` untuk POS Retail) menyimpan data operasional toko dan dipilih secara dinamis oleh `TenantDatabaseManager`.
3. **Database Product Tenant** menyimpan data aplikasi vertikal (RestO, Bengkel, Laundry, Apotek) terpisah per tenant dan produk.
4. Setiap request mengembalikan koneksi ke central setelah operasi selesai sehingga data antar tenant tidak tercampur.

> **Tips:** Untuk melihat fitur yang sudah berjalan dan rencana berikutnya, buka halaman [Roadmap & TODO](/docs/operations/roadmap-todo).

## Langkah berikutnya

- [Pendaftaran & trial](/docs/start/pendaftaran-trial)
- [Login panel admin dan aplikasi toko](/docs/start/login-dan-akun)
- [Panduan lengkap panel /saas](/docs/saas-admin/masuk-dashboard)
