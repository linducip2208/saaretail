# API CONTRACT — SAAS CORE v1 (v2.32.0)

Base: `/api/core/v1`. Autentikasi user: `Authorization: Bearer <sanctum token>` +
`X-Tenant-Slug` (atau host/domain tenant). Produk: `X-Product`. Cabang: `X-Branch-Id`.
Autentikasi server-ke-server: `X-Api-Key: sk_live_...` (hash SHA-256, dapat dicabut).

## Endpoint terautentikasi user

| Method | Path | Fungsi |
|---|---|---|
| GET | `/contract` | Dokumen kontrak endpoint |
| GET | `/context` | Tenant, user, membership, cabang, produk |
| GET | `/subscription` | Status langganan, plan, periode, produk entitled |
| GET | `/branches` | Daftar outlet sesuai scope user (alamat/lokasi/timezone) |
| GET | `/users` | Daftar user tenant (owner/admin/manager) |
| GET | `/financial/summary` | Ringkasan finansial konsolidasi sesuai outlet scope |
| GET | `/reports/metadata` | Daftar laporan platform/company + format + filter |
| GET | `/products` | Registry produk + entitlement |
| POST | `/products/{product}/activate` | Aktivasi produk (owner/admin, kuota plan) |
| DELETE | `/products/{product}` | Nonaktifkan produk |
| GET | `/product-tenants` | Product Tenant company |
| POST | `/product-tenants/{product}/provision` | Provisioning Product Tenant (owner/admin, entitled) |
| GET | `/product-blueprints` | Ringkasan blueprint 5 produk + readiness |
| GET | `/product-blueprints/{product}` | Blueprint lengkap produk entitled |
| POST | `/events` | Ingest event POS bertanda tangan (idempotent) |
| POST | `/licenses/validate` | Validasi lisensi + device |
| GET | `/health` | Health core + tenant DB |

## API key integration

`GET /api/core/v1/integration/context` dengan `X-Api-Key`; opsional `X-Tenant-Slug` harus
cocok dengan pemilik key. Mengembalikan tenant, produk entitled, jumlah cabang, versi core.
Key tidak valid/dicabut → 401; tenant mismatch/nonaktif → 403.

## Publik

- `POST /api/v1/login` (token user, `tenant_slug` opsional; multi-tenant 409).
- `GET /branding/{code}`, `/branding/domain/{domain}`, `/branding/resolve?tenant=`.
- `GET /cms/pages/{slug}`, `/cms/posts` (+filter/pagination), `/cms/posts/{slug}`,
  `/cms/categories`, `/cms/faqs`, `/cms/testimonials`, `/cms/menus/{key}`,
  `/cms/settings`, `/cms/sitemap`, `/cms/banners`.
- `POST /leads` (throttle 10/menit).
- `GET /.well-known/saas-domain-verification/{token}`.
- `POST /api/v1/webhooks/saas/{provider}` (HMAC/Midtrans, currency/replay protection).

## Format error terstruktur

`{"message": "...", "code": "NAMA_KODE", ...}`. Kode: `TENANT_REQUIRED`, `TENANT_INACTIVE`,
`TENANT_FORBIDDEN`, `PRODUCT_REQUIRED`, `PRODUCT_NOT_ENTITLED`, `PRODUCT_NOT_FOUND`,
`PRODUCT_LIMIT_REACHED`, `BRANCH_FORBIDDEN`, `FORBIDDEN`, `EVENT_SIGNATURE_INVALID`,
`EVENT_UNSUPPORTED`, `API_KEY_REQUIRED`, `API_KEY_INVALID`, `API_KEY_TENANT_MISMATCH`.
