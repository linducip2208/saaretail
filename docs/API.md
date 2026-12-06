# POS Retail — API v1 Contract

Base URL: `{APP_URL}/api/v1`. Semua endpoint kasir memakai guard
`auth:api` (Sanctum Bearer) + throttle `120/menit`.
Setiap response membawa header `X-Request-ID` untuk pelacakan log.

## Resolusi tenant (SaaS database-per-tenant)

- Aplikasi Flutter/tenan menunjuk ke domain tenant
  (`{slug}.pos-retail.test` atau domain kustom terdaftar) — koneksi database
  di-resolve server-side dari host. `tenant_id` dari client diabaikan.
- Klien tepercaya (integrasi server-ke-server) dapat memakai header
  `X-Tenant-Slug`. Host tak dikenal = konteks central (bukan tenant lain).
- Webhook billing: `POST /api/v1/webhooks/saas/{provider}` —
  `midtrans` (SHA512 `order_id+status_code+gross_amount+MIDTRANS_SERVER_KEY`)
  atau HMAC-SHA256 generik (`X-Saas-Signature`, `SAAS_WEBHOOK_SECRET`).

## Konvensi

- Format sukses list: `{ "data": [...] }`, products/customers: `{ "data": [...], "meta": {...} }`
- Envelope list standar (`ShopApi`): `{data, meta:{current_page,last_page,per_page,total}}`
  untuk SEMUA list berpaginasi (bukan hanya products/customers).
  Pengecualian yang disengaja: `GET /categories` → `{categories:[...]}`;
  `GET /user` → objek bare; `forecast` → `{weeks,forecast,low_stock}`;
  `payment/*` → passthrough gateway.
- `per_page` di-cap 100 ke atas, `min:1` (nilai <1 atau non-integer → `422`,
  bukan dipotong). Tanpa `per_page` tiap endpoint punya default sendiri.
- Format error validasi: `422 { "message": "...", "errors": { "field": [...] } }`
- Kode umum: `400` validasi umum · `401` token salah/kedaluwarsa · `403` tanpa akses outlet/ability · `404` tidak ditemukan · `422` validasi · `429` throttle
- **Isolasi outlet**: user terbatas hanya melihat outletnya.
  `outlet_id` eksplisit di luar akses → `403`: `orders/today`, `orders/history`,
  `reports/sales`, `reports/finance`, `inventory/forecast`, `installments`,
  `deliveries`, `raw-materials/{id}`. Tanpa param pun data terisolasi:
  `reports/stock` (scope implisit + `outlet_scope`), `supplier-payables`
  (via PO), `marketplace-orders` (via order tertaut), `held-carts`
  (user + outlet sendiri). Daftar global tanpa filter outlet
  (`payment-methods`, `units`, `brands`, `customer-groups`, `gift-cards`,
  `categories`) hanya berisi master data non-transaksional.
- Idempotency: `client_uuid` ganda → `200 {data, duplicate:true}` (lintas
  outlet yang tak berhak → `failed`/`422`, bukan duplikat);
  operasi yang sudah final (`approve`/`receive`/`order`/`cancel`/`reject`/clock-in/out) → `200 {data,message}`.
- Token ability: login menerbitkan `['pos-access', <role>]`.
  `POST /orders`, `POST /orders/sync-batch`, & `POST /orders/{id}/split`
  menolak token tanpa `pos-access`/role (`403`).
- **Server adalah source of truth**: harga, stok, diskon, promo, voucher,
  pajak, dan total selalu dihitung ulang dari database. `unit_price`,
  `discount_amount`, `tax_amount` dari client **diabaikan**.

## Auth

| Method | URL | Auth | Body | Response |
|---|---|---|---|---|
| POST | `/login` | tidak | `{email, password, device_name?}` | `200 {token, user:{id,name,email,role,outlets[]}}` |
| GET | `/user` | ya | — | `200 {id,name,email,role,outlets[]}` |
| GET | `/outlets` | ya | — | `200 {data:[{id,name,code}]}` outlet aktif milik user |
| POST | `/logout` | ya | — | `200` + token saat ini dicabut |
| GET | `/tokens` | ya | — | `200 {data:[{id,name,abilities,last_used_at,created_at,expires_at,is_current}]}` token sendiri |
| DELETE | `/tokens` | ya | — | `200` + semua token milik user dicabut |

Login salah → `422 {errors:{email:[...]}}`. Rate limit login: 10/menit.

## Produk

| Method | URL | Query/Body | Response |
|---|---|---|---|
| GET | `/products` | `search?` (nama/SKU/barcode), `category_id?`, `per_page?` (default 50, **di-cap 100**, tanpa `max` 422) | `{data:[product], meta}` |
| GET | `/products/{product}` | — | `{data:product}` |
| POST | `/products/barcode` | `{barcode}` (+ cocok varian) | `{data:product}` / `404` |

`product`: `{id,name,sku,barcode,selling_price,member_price?,wholesale_price?,current_stock,image,category{name},unit{name},variants[]}`.
Catatan: tidak ada field `has_variants` — Flutter menurunkannya dari `variants[]`.
Varian: `{id,product_id,name,sku,barcode,image?,cost_price,selling_price,current_stock}` (`image` = foto per varian, PRD 3.2.1).

## Customer

| Method | URL | Body | Response |
|---|---|---|---|
| GET | `/customers` | `search?`, `per_page?` (cap 100) | `{data:[...], meta}` |
| GET | `/customers/{customer}` | — | `{data}` (non-admin: 403 bila tanpa order di outlet-nya) |
| POST | `/customers` | `{name*, phone?, email?, address?, customer_group_id?}` | `201 {data:customer}` |

`customer`: `{id,name,phone,email,address,total_points,customer_group{name}}`.

## Order

| Method | URL | Body | Response |
|---|---|---|---|
| POST | `/orders` | lihat di bawah | `201 {data:order}` |
| GET | `/orders/today` | `outlet_id?` | `200 {data:[order]}` |
| GET | `/orders/history` | `start_date?`, `end_date?` (maks 93 hari; default 7 hari terakhir), `outlet_id?` | `200 {data:[order]}` (limit 500) |
| GET | `/orders/{order}` | — | `200 {data:order}` (403 bila beda outlet) |
| POST | `/orders/sync-batch` | `{orders:[...≤50]}` | `200 {data:[{client_uuid,status,order_number?,id?,message?}]}` |
| POST | `/orders/{order}/split` | `{moves:[{order_item_id,quantity}], payments?}` | `201 {data:childOrder}` (induk dikurangi; butuh ability `pos-access`) |
| POST | `/orders/{order}/refund` | `{items:[{order_item_id,quantity}], reason?}` | `201 {data:retur}` (butuh `hapus-transaksi` pada order) |

### POST /orders

```json
{
  "outlet_id": 1,
  "client_uuid": "uuid-v4-opsional",
  "items": [{"product_id": 5, "product_variant_id": null, "quantity": 2, "discount_percent": 0, "notes": "Less sugar (opsional, ≤500 char, tercetak di struk + ikut ke split)"}],
  "payments": [{"payment_method_id": 2, "amount": 11100}],
  "customer_id": null, "employee_id": null,
  "order_type": "walk_in",
  "voucher_code": null, "order_notes": null, "notes": null,
  "deposit_amount": 0,
  "is_installment": false, "installment_period": "monthly", "installment_count": 1
}
```

- Produk harus aktif dan milik outlet tersebut (atau produk pusat).
  Stok dicek + dikunci (`lockForUpdate`) dalam transaksi DB.
- `payments` boleh kosong → order `pending`; lunas/parsial dihitung server.
- `order`: `{id,order_number,queue_number,customer_id,outlet_id,user_id,
  subtotal,discount_amount,tax_amount,total_amount,payment_status,
  order_status,created_at,items[]:{...,product{name}},payments[]:{...,payment_method{name}},
  customer_name,outlet_name,cashier_name}`.

### POST /orders/sync-batch (idempoten)

Tiap entri: `{client_uuid* (≤100 char), outlet_id*, items*, payments*,
customer_id?, order_type?, notes?}`.
- `created` = order baru (kolom `orders.client_uuid` unique).
- `duplicate` = uuid sudah ada (termasuk retry/race) → kembalikan order lama.
- `failed` = `{message}` manusiawi; outlet tak-berhak → `failed` per-entri.

## Shift / Deposit (POS)

| Method | URL | Body |
|---|---|---|
| POST | `/shifts/open` | `{outlet_id*, starting_cash*, notes?}` (422 bila masih ada shift terbuka) |
| POST | `/shifts/{shift}/close` | `{ending_cash*}` → hitung `expected_cash` + selisih |
| POST | `/customers/{customer}/deposits` | `{outlet_id*, type: topup\|use\|refund, amount*, notes?}` |

Semua validasi akses outlet user (403 bila tak berhak).

## Payment Gateway & Webhook

- `POST /payment/create {payment_method_id, order_number, amount}` → data transaksi gateway.
- `POST /payment/status`, `GET /payment/presets`.
- `POST /v1/webhooks/{providerCode}` — verifikasi HMAC-SHA256
  (`X-Signature`, secret per-provider terenkripsi). Throttle 30/menit.
- `POST /v1/webhooks/marketplace/{platform}` — bila env
  `MARKETPLACE_WEBHOOK_TOKEN` di-set, wajib header `X-Webhook-Token`
  yang cocok (401 bila salah); bila env kosong, tidak ditegakkan.

## Misc

- `GET /categories`, `GET /inventory/forecast?weeks?&outlet_id?`,
  `GET /payment/presets`.
- `GET /raw-materials/{id}` — detail bahan baku (butuh `inventori/view`,
  403 bila outlet di luar akses).
- `GET /users/me` — alias `GET /user` (profil + outlet milik token).
- `GET /stock-opnames/{id}`, `GET /stock-transfers/{id}`, `GET /returns/{id}` —
  detail + items (403 bila outlet di luar akses).
- `POST /purchase-orders/{id}/order` (`draft→ordered`), `.../cancel`
  (`draft|ordered→cancelled`), `.../receive` — semua idempoten + 403 outlet.
- `POST /returns/{id}/reject` (`pending→rejected`, tanpa efek stok/jurnal).
- `DELETE /suppliers/{id}` — hanya bila belum dipakai PO/utang/retur (422 bila sudah dipakai).
- `POST /orders/{order}/email-receipt {email*}` — kirim struk PDF via email
  (template struk sama dengan cetak; 403/404 bila outlet di luar akses).
- `GET /supplier-payables/aging` — bucket keterlambatan hutang
  (`current`, `0–30`, `31–60`, `61–90`, `> 90` hari + `total_outstanding`),
  ter-scope outlet user (orphan tanpa PO hanya owner).
- Endpoint `GET /tables` **tidak ada** (fitur restoran dihapus):
  aplikasi kasir tidak boleh memanggilnya.

## Brand (publik, untuk Flutter)

- `GET /brand` — **tanpa token** (tetap dijaga lisensi: 403
  `{"code":"LICENSE_REQUIRED"}` bila instalasi belum pairing).
  Mengembalikan identitas brand publik untuk splash/login/header aplikasi:
  `{data:{business_name,legal_name,logo_url,favicon_url,primary_color,
  secondary_color,accent_color,contact_email,phone,whatsapp,address,
  android_package,play_url}}`.
- Tanpa secret: tidak ada signature, key, atau data lisensi di respons.
- Flutter wajib cache respons ini secara lokal dan tetap berjalan offline;
  transaksi POS tidak boleh bergantung pada endpoint ini.
  Detail: `docs/FLUTTER_BRANDING.md`.
