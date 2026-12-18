# API REFERENCE — SAAS CORE v1

Base URL: `https://<domain>/api`

## Autentikasi
1. `POST /v1/login`
```json
{"email":"owner@toko.test","password":"rahasia","device_name":"Flutter","tenant_slug":"pt_maju_jaya"}
```
Respons sukses: `{"token":"...","user":{"id":1,"name":"...","email":"...","role":"owner","outlets":[...]}}`.
Multi-tenant tanpa `tenant_slug`: `409 {"code":"MULTIPLE_TENANTS","tenants":[...]}`.
Header alternatif: `X-Tenant-Slug`.

2. Gunakan `Authorization: Bearer <token>` di semua endpoint terautentikasi.

## API Core v1 (`/api/core/v1`)

### GET /contract
Mengembalikan versi kontrak & daftar endpoint.

### GET /context
Header: `Authorization`, `X-Tenant-Slug`, opsional `X-Product`, `X-Branch-Id`.
```json
{"data":{"core_api_version":"1.0.0","tenant":{...},"user":{...},"branch_id":null,"product":null,"products":[...]}}
```
Error: `400 TENANT_REQUIRED`, `403 TENANT_FORBIDDEN`, `403 BRANCH_FORBIDDEN`.

### GET /products
Daftar produk registry + `entitled` boolean + `entitlement_status`.

### GET /plans
Daftar plan aktif + harga bulanan/kuartalan/tahunan + batas (outlet, user, produk,
storage, transaksi, kuota API) untuk marketplace/upgrade tenant.

### Plan Governance v2.36.0
- `GET /subscription/products/{product}/usage` — ringkasan kuota periode berjalan: metrik
  `transactions`/`storage_mb`/`api_calls` (`used`, `limit`, `percent`, `status`
  `ok|soft|hard|unlimited`, `overage_units`, `overage_price`, `overage_estimate`) +
  `estimated_overage_total`.
- `POST /subscription/products/{product}/schedule` — body `plan_slug`, `billing_cycle`,
  `effective_at` (wajib setelah sekarang); jadwalkan ganti plan aplikasi (owner/admin/
  manager); diterapkan oleh `saas:billing-cycle`.
- `DELETE /subscription/products/{product}/schedule` — batalkan jadwal ganti plan.
- Laporan platform tambahan: `plan_adoption`, `plan_quota_pressure`, `mrr_by_plan`
  (tersedia di `/saas/reports/{key}` & katalog report).

### Report Engine v2.35.0 — Plan per Aplikasi & Cabang
- `GET /product-plans` — katalog plan per aplikasi (harga bulanan/kuartalan/tahunan,
  outlet termasuk, harga outlet tambahan, limit user/device/transaksi/storage/API, fitur).
- `GET /subscription/products` — daftar langganan aplikasi aktif/trial + seat cabang +
  estimasi biaya periode + usage bulan berjalan.
- `POST /subscription/products/quote` — body `product_slug`, `plan_slug`, `billing_cycle`,
  `outlet_ids[]` (opsional) → lines, `gross`, `proration_credit`, `total` (tanpa mutasi).
- `POST /subscription/products/subscribe` — body sama; butuh role owner/admin/manager;
  membuat subscription (trial pertama atau active + invoice), branch seat, entitlement.
- `POST /subscription/products/{product}/change` — body `plan_slug`, `billing_cycle`,
  `outlet_ids[]`; downgrade guard 422 bila cabang aktif melebihi jatah tanpa izin outlet
  tambahan; prorasi + invoice/credit note.
- `POST /subscription/products/{product}/branches` — body `outlet_id`; tambah branch seat
  (outlet di luar `included_outlets` berbayar, invoice jika bukan trial).
- `DELETE /subscription/products/{product}/branches/{outlet}` — lepas seat + rebalance.
- `POST /subscription/products/{product}/cancel` — batalkan langganan aplikasi.
- Isolasi: bila tenant memakai product plan, `X-Product` + `X-Branch-Id` harus seat aktif
  (`403 BRANCH_NOT_ENTITLED`); `X-Branch-Id` user juga divalidasi seperti sebelumnya.
- Web: `GET /app/workspace/plans`, `POST /app/workspace/plans/subscribe`,
  `POST /app/workspace/plans/{product}/change`, `POST .../branches`, `DELETE
  .../branches/{outlet}`, `POST .../sync`, `POST .../cancel`; admin
  `GET/POST/PATCH /saas/product-plans`.

### Report Engine v2.34.0
- `GET /reports/catalog` — katalog definisi laporan sesuai scope akses (platform/company/
  produk); mengembalikan `report_key`, `name`, `scope`, `product_slug`, `category`,
  `data_source`, `permission`, `filters`, `formats`, `status` (`available`/`planned`),
  `reconciliation_method`.
- Halaman web: `/saas/reports` (admin, katalog+preview+export async+schedule+download),
  `/app/workspace/reports` (company, scope outlet user).
- `POST /saas/reports/{report}/export|schedule` dan
  `POST /app/workspace/reports/{report}/export|schedule`; download
  `GET .../exports/{export}/download` (otorisasi tenant/user, expiry 24 jam, audit).
- Command scheduler: `php artisan saas:reports:run-scheduled`.

### Inventory Engine v2.34.0
- `GET /inventory/balances` — saldo `stock_balances` tenant (filter outlet/gudang/produk/
  varian/batch; dibatasi akses cabang user/API key).
- `GET /inventory/transfers` — daftar `stock_transfers` tenant + status workflow & item.
- Service: `InventoryService` (`recordIn`/`recordOut` FEFO, batch/expired, sinkron
  `current_stock`), `StockTransferService` (`draft→requested→approved→in_transit→received→
  completed`, selisih penerimaan).

### GET /branding/{code} (publik, tanpa auth)
Branding white-label reseller: `{reseller_code, source, brand_name, tagline, description,
logo_url, favicon_url, primary_color, secondary_color, accent_color, theme, email_from_name,
email_footer, hide_platform_branding, support_email, support_phone, website_url,
login_background_url, custom_domain}`. 404 `BRANDING_NOT_FOUND` bila kode tidak ada/nonaktif.

### GET /branding/domain/{domain} (publik)
Branding tenant/reseller berdasarkan custom domain yang sudah terverifikasi. 404
`BRANDING_NOT_FOUND` bila domain belum terverifikasi/tidak dikenal.

### GET /branding/resolve?tenant={slug} (publik)
Branding aktif tenant (tenant profile > reseller > default).

### CMS publik (tanpa auth)
- `GET /cms/pages/{slug}` — halaman published/scheduled yang sudah waktunya.
- `GET /cms/banners` — banner aktif terurut posisi.
- `GET /cms/posts?category=&tag=&q=&per_page=&page=` — artikel published + meta paginasi.
- `GET /cms/posts/{slug}` — detail artikel published (increment views); draft/future 404.
- `GET /cms/categories` — kategori aktif + `published_posts_count`.
- `GET /cms/faqs`, `GET /cms/testimonials`, `GET /cms/menus/{key}`, `GET /cms/settings`,
  `GET /cms/sitemap`.

### POST /leads (publik, throttle 10/menit)
Body `{name*, email*, phone?, company?, message?, source?}` → 201 `{data:{id,status:"new"}}`.

### POST /products/{product}/activate
Aktifkan produk untuk tenant. Hanya membership role `owner`/`admin`.
Error: `402 PRODUCT_LIMIT_REACHED`, `403 FORBIDDEN`, `404 PRODUCT_NOT_FOUND`.

### DELETE /products/{product}
Nonaktifkan produk (owner/admin).

### GET /subscription
Status langganan tenant + plan + periode + daftar produk entitled.

### GET /branches
Daftar outlet aktif sesuai scope user: id, name, code, address, province, city, district,
postal_code, timezone, phone, active.

### GET /warehouses
Daftar gudang/area kerja aktif sesuai outlet scope user; filter opsional `X-Branch-Id`.

### GET /rbac/roles
Daftar role tenant + permission + template role industri. Hanya owner/admin/manager.

### GET /users
Daftar user tenant (id, name, email, role, active). Hanya membership role owner/admin/manager.

### GET /financial/summary?from=&to=&currency=&product_id=&outlet_id=
Ringkasan konsolidasi keuangan sesuai outlet scope user (`meta`, `totals`, `totals_complete`,
`rows`). Outlet di luar scope → 403 `BRANCH_FORBIDDEN`.

### GET /reports/metadata
Daftar laporan platform/company, format (`html,pdf,xlsx,csv,print`), filter yang didukung.

### GET /integration/context (header `X-Api-Key: sk_live_...`)
Konteks integrasi server-to-server via Company API key (hash SHA-256): tenant, produk
entitled, jumlah cabang, versi core, `last_used_at`. Tanpa key/invalid/revoked → 401; tenant
tidak cocok/`X-Tenant-Slug` beda → 403.

### GET /product-tenants
Daftar Product Tenant milik company dari token (`X-Tenant-Slug`): `{data:[{id, product_slug, product_name, slug, status, health_status, database, legacy_shared_company_db, provisioned_at, last_error}]}`.

### GET /product-blueprints
Daftar blueprint 5 produk POS untuk company: `{data:[{product_slug, product_name, entitled, tagline, readiness:{platform_score, implementation_score, platform_status, implementation_status, coverage_total, coverage_ready, evidence_verified}}]}`.

### GET /product-blueprints/{product}
Blueprint lengkap produk (entitas inti, workflow, area akuntansi, event contract, fitur,
readiness). 403 `PRODUCT_NOT_ENTITLED` bila produk belum entitled; 404 `PRODUCT_NOT_FOUND`.

### POST /product-tenants/{product}/provision
Owner/admin; produk harus entitled. Membuat/menjadwalkan provisioning Product Tenant dengan
database terisolasi. 202 `{data:{id, slug, product, status, database}}`; 403
`PRODUCT_NOT_ENTITLED`/`FORBIDDEN`; 404 `PRODUCT_NOT_FOUND`; 422 bila adapter migrasi produk
belum tersedia.

### POST /events
Header: `Authorization`, `X-Tenant-Slug`, `X-Product` (wajib + entitled),
`X-Core-Signature` = HMAC-SHA256 raw body (APP_KEY), opsional `X-Correlation-Id`.
Body `{event_id?, event_type, occurred_at?, currency?, outlet_id?, data:{...}}`.
Event didukung: `sale.completed`, `sale.refunded`, `payment.received`, `payment.refunded`,
`expense.recorded`, `purchase.received`, `inventory.summary`, `outlet.created`,
`outlet.updated`, `financial.period.closed`. 202 event baru; 200 `duplicate:true` untuk
`event_id` yang sama; 401 `EVENT_SIGNATURE_INVALID`; 422 `EVENT_UNSUPPORTED`. Detail:
`EVENT_BUS.md`.

### GET /health
`{"data":{"status":"ok|degraded","core_api_version":"1.0.0","tenant_status":"active","subscription_active":true,"database":"ok","checked_at":"..."}}`

### POST /licenses/validate
Header `X-Product` wajib (produk entitled).
```json
{"license_key":"LIC-...","device_id":"dev-1","device_name":"Kasir 1","platform":"android"}
```
Sukses: `{"data":{"valid":true,"license_id":1,"status":"active","expires_at":"...","device_limit":1,"token":"...","token_expires_at":"...","device":{"device_id":"dev-1","active":true,"last_seen_at":"..."}}}`
Gagal validasi: `422 {"data":{"valid":false,"reason":"LICENSE_NOT_FOUND|LICENSE_INACTIVE|PRODUCT_NOT_ENTITLED"}}`
Batas perangkat: `402 {"code":"DEVICE_LIMIT_REACHED"}`.

## API Retail v1 (`/api/v1`)
Kontrak lama tidak berubah (121 route): lihat `docs/API.md` dan
`docs/API_CONTRACT_MOBILE_PARITY.md`. Endpoint utama: `/login`, `/user`, `/outlets`,
`/products`, `/orders`, `/orders/sync-batch`, `/customers`, `/suppliers`, `/purchase-orders`,
`/inventory/*`, `/returns`, `/shifts/*`, `/brand`, `/tokens`.

## Webhook billing
`POST /api/v1/webhooks/saas/{provider}`
- provider generik: header `X-Saas-Signature` = HMAC-SHA256(raw body, `SAAS_WEBHOOK_SECRET`),
  body `{invoice_number, reference, amount, currency?, status: paid|failed}`.
- `midtrans`: verifikasi SHA512(order_id+status_code+gross_amount+MIDTRANS_SERVER_KEY).
- Semua provider: nominal & currency harus cocok dengan invoice (currency beda → 422);
  replay/duplikat dilindungi `payment_webhook_events` unik `(provider, event_key)` →
  200 `{ok:true, duplicate:true}` tanpa double payment/extension. Detail: `PAYMENT_ADAPTERS.md`.

## Kode status & error
| HTTP | Code | Arti |
|---|---|---|
| 400 | TENANT_REQUIRED / PRODUCT_REQUIRED | konteks tidak lengkap |
| 401 | - | token/secret tidak valid |
| 402 | SUBSCRIPTION_INACTIVE / PRODUCT_LIMIT_REACHED / DEVICE_LIMIT_REACHED / TRANSACTION_LIMIT_REACHED / STORAGE_LIMIT_REACHED / API_QUOTA_EXCEEDED | kuota/langganan |
| 403 | TENANT_FORBIDDEN / BRANCH_FORBIDDEN / PRODUCT_NOT_ENTITLED / FORBIDDEN | otorisasi |
| 409 | MULTIPLE_TENANTS | pilih toko |
| 422 | - | validasi input / lisensi tidak valid |
| 429 | - | rate limit / lockout |
