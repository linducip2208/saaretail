---
title: Analitik Landing & Atribusi UTM
description: Ukur page view, unique visitor, sumber UTM, konversi lead, dan ekspor CSV dari halaman /saas/cms/landing/analytics.
order: 4
updated: 2026-12-20
---

Halaman `/saas/cms/landing/analytics` merangkum traffic dan konversi landing page tanpa bergantung pada tools eksternal.

[shot:saas-cms-analytics|Dashboard analitik landing: page view, unique visitor, lead baru, konversi, dan tabel sumber UTM|/saas/cms/landing/analytics]

## Metrik utama

| Metrik | Keterangan |
|---|---|
| **Page View** | Total tampilan halaman landing pada periode terpilih |
| **Unique Visitor** | Visitor unik berdasarkan cookie anonim `saas_vid` |
| **Lead Baru** | Jumlah lead yang masuk dari form kontak/newsletter |
| **Lead dengan atribusi** | Lead yang membawa data UTM dari sesi kunjungan |
| **Konversi** | Rasio event submit terhadap page view |
| **Event submit** | Jumlah event konversi yang tercatat |

Periode dapat dipilih: 7, 30, 90, atau 365 hari.

## Cara atribusi bekerja

1. Saat pengunjung datang dengan parameter `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, atau `utm_content`, script landing menyimpan atribusi di `localStorage`.
2. Hidden input pada form kontak/newsletter mengirim atribusi tersebut bersama data lead.
3. Server menyimpan event di tabel `saas_landing_events` dan mengaitkan lead di `saas_leads`.
4. Cookie visitor anonim `saas_vid` dipakai untuk menghitung unique visitor tanpa data pribadi berlebih.

## Tabel sumber UTM

- **Sumber UTM teratas** menampilkan jumlah kunjungan per `utm_source`.
- **Kampanye & medium** membantu membandingkan performa kanal.
- Detail per lead dapat dilihat di modul [Leads](/docs/website/cms-konten).

## Ekspor data

Tombol **Export Leads CSV** mengunduh daftar lead beserta kolom atribusi UTM, status, dan waktu masuk. Ekspor membutuhkan permission `cms.manage` dan setiap unduhan dicatat di audit log.

## Kustomisasi lanjutan

- Template landing dapat menambahkan ID Google Analytics/GTM di pengaturan landing.
- Custom CSS/JS dibatasi permission `cms.assets` dan hanya aktif bila `landing_custom_js_enabled=1`.
- Semua script eksternal sebaiknya diuji ulang dengan `npm run qa:landing` agar tidak menambah console error atau menurunkan skor LCP/CLS.
