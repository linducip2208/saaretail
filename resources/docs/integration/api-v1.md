---
title: API v1, Webhook & Koleksi OpenAPI
description: Referensi API SAARetail/SAAS CORE: autentikasi token & header tenant, endpoint POS Retail, API vertikal, webhook billing, OpenAPI YAML, Postman collection, dan /docs/api.
order: 1
updated: 2026-12-20
---

Semua integrasi mobile, marketplace, dan aplikasi pihak ketiga memakai REST API versi 1 dengan prefix `/api/v1`.

[shot:docs-api|Halaman referensi API live di /docs/api yang membaca daftar route API aplikasi|/docs/api]

## Autentikasi

- **Token API** — kirim header `Authorization: Bearer <token>` (Sanctum).
- **Tenant** — endpoint tenant/vertikal membutuhkan header `X-Tenant-Slug` (atau konteks tenant yang sesuai) dan middleware `EnsureCoreTenant`.
- **Entitlement** — endpoint vertikal (`/api/v1/vertical/{produk}/...`) memeriksa apakah produk aktif/langganan tenant mengizinkan akses.
- **API Key tenant** — dibuat/dicabut dari [Workspace Tenant](/docs/tenant/workspace-tenant).

## Kelompok endpoint POS Retail

| Area | Contoh endpoint |
|---|---|
| Produk & kategori | `/api/v1/products`, `/api/v1/categories` |
| Pelanggan | `/api/v1/customers` |
| Order & pembayaran | `/api/v1/orders`, `/api/v1/payments` |
| Shift | `/api/v1/shifts` |
| Webhook | `/api/v1/webhooks` |
| Brand | `/api/v1/brand` |
| POS internal (sesi kasir) | `/api/pos/products`, `/api/pos/barcode/{barcode}`, `/api/pos/display`, `/pos/checkout` |

Daftar lengkap route aktif selalu tersedia di halaman live `/docs/api`, yang membaca koleksi route `api/*` dari aplikasi.

## API vertikal (Product Tenant)

Base: `/api/v1/vertical/{produk}` dengan `produk` = `pos-resto`, `pos-bengkel`, `pos-laundry`, atau `pos-apotek`.

Setiap produk menyediakan `GET /summary` dan endpoint domain masing-masing:

- **RestO** — `/menu`, `/menu-items`, `/tables`, `/orders`, `/orders/{order}/transition`, `/orders/{order}/pay`, `/kitchen/{ticket}/transition`
- **Bengkel** — `/work-orders`, `/work-orders/{workOrder}/items`, `/work-orders/{workOrder}/transition`
- **Laundry** — `/services`, `/orders`, `/orders/{order}/transition`, `/orders/{order}/pickup`
- **Apotek** — `/medicines`, `/batches`, `/prescriptions`, `/prescriptions/{prescription}/validate`, `/prescriptions/{prescription}/dispense`, `/expiring`

Semua operasi berjalan pada database Product Tenant terisolasi dan mengembalikan koneksi ke central setelah selesai.

## Webhook

- **Webhook billing SaaS** — `POST /api/v1/webhooks/saas/{gateway_code}` untuk callback payment gateway (mis. Tripay). Endpoint webhook sengaja dikecualikan dari gate pairing license.
- **Webhook POS/marketplace** — didaftarkan per tenant melalui workspace atau API, dapat di-toggle dan dihapus.
- Verifikasi signature/secret sebelum memproses payload; proses secara idempoten dan balas cepat `2xx`.

## Contoh request

```bash
curl -s https://domain-anda/api/v1/products \
  -H "Authorization: Bearer $API_TOKEN" \
  -H "X-Tenant-Slug: toko_demo" \
  -H "Accept: application/json"
```

```bash
curl -s -X POST https://domain-anda/api/v1/vertical/pos-resto/tables \
  -H "Authorization: Bearer $API_TOKEN" \
  -H "X-Tenant-Slug: toko_demo" \
  -H "Content-Type: application/json" \
  -d '{"code":"A01","name":"Meja A01","area":"Indoor","capacity":4}'
```

## Koleksi & spesifikasi

- **OpenAPI YAML**: [`/docs/pos-retail-openapi.yaml`](/docs/pos-retail-openapi.yaml)
- **Postman Collection**: [`/docs/pos-retail-postman.json`](/docs/pos-retail-postman.json)
- **Referensi live**: [`/docs/api`](/docs/api)

> **Tips:** Lihat juga [Dokumentasi API internal](/docs/api) untuk daftar route terbaru beserta method, URI, dan middleware-nya.
