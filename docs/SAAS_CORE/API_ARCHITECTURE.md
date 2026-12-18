# API ARCHITECTURE — SAAS CORE

## 1. Peta endpoint

| Prefix | Fungsi | Auth |
|---|---|---|
| `/api/v1/*` | API POS Retail untuk Flutter/web kasir (kontrak lama dipertahankan) | Sanctum `auth:api` |
| `/api/v1/login` | Login identitas pusat → token tenant | publik + throttle 10/menit |
| `/api/v1/webhooks/saas/{provider}` | Webhook billing SaaS (HMAC / Midtrans) | signature provider |
| `/api/v1/webhooks/{provider}` | Webhook payment gateway retail | signature provider |
| `/api/core/v1/*` | Kontrak integrasi produk SaaS Core | Sanctum + membership + entitlement |
| `/api/pos/*` | Endpoint AJAX internal POS web | sesi web |

## 2. API Core v1 (baru)

File: `routes/core.php`, controller `App\Http\Controllers\Api\Core\CoreApiController`.

Middleware berurutan: `api` (termasuk `RequirePairApi`) → `auth:api` → `EnsureCoreTenant`
→ `throttle:120,1` → (`EnsureProductEntitlement` untuk endpoint produk).

| Method | Path | Deskripsi |
|---|---|---|
| GET | `/api/core/v1/contract` | Dokumen kontrak & daftar endpoint |
| GET | `/api/core/v1/context` | tenant, user, membership, branch, produk aktif, core_api_version |
| GET | `/api/core/v1/products` | katalog produk + status entitlement tenant |
| POST | `/api/core/v1/products/{product}/activate` | aktifkan produk (owner/admin tenant) |
| DELETE | `/api/core/v1/products/{product}` | nonaktifkan produk (owner/admin) |
| GET | `/api/core/v1/health` | status core, DB tenant, langganan |
| POST | `/api/core/v1/licenses/validate` | validasi license key + aktivasi device + token pendek |

Header:
- `Authorization: Bearer <token Sanctum>`
- `X-Tenant-Slug: <slug>` — memilih kandidat DB tenant; **wajib cocok dengan membership** user.
- `X-Product: <slug>` — wajib untuk endpoint produk (atau parameter route).
- `X-Branch-Id: <id>` — opsional; divalidasi ke outlet aktif tenant + `user_outlet`.

### Format respons

Sukses: `{"data": ...}`. Error: `{"message": "...", "code": "..."}` dengan status:
- `400 TENANT_REQUIRED / PRODUCT_REQUIRED`
- `401` token tidak valid
- `403 TENANT_FORBIDDEN / BRANCH_FORBIDDEN / PRODUCT_NOT_ENTITLED / FORBIDDEN`
- `402 PRODUCT_LIMIT_REACHED / DEVICE_LIMIT_REACHED / TRANSACTION_LIMIT_REACHED / STORAGE_LIMIT_REACHED / SUBSCRIPTION_INACTIVE`
- `422` validasi / lisensi tidak valid (endpoint validate license mengembalikan 422 `data.valid=false`)

## 3. Kontrak API Retail lama (tidak diubah)

- Envelope list `{data, meta}`, `per_page` cap 100.
- Login multi-tenant: `409 MULTIPLE_TENANTS + tenants[]`, hint asing `403 TENANT_FORBIDDEN`.
- Idempotency `client_uuid` → `200 {duplicate:true}`.
- Error kuota 402 dengan `code`.
- 121 route `/api/v1/*` tetap terdaftar (lihat `docs/API.md`).

## 4. Kompatibilitas versi

- `saas.core_api_version` (default `1.0.0`) dikirim di `/context` dan `/health`.
- Produk mendeklarasikan `min_core_version` / `max_core_version` di registry untuk validasi
  kompatibilitas saat integrasi.
- Perubahan breaking pada API Core wajib menaikkan versi path (`/api/core/v2`).

## 5. Spesifikasi OpenAPI

Ringkasan mesin-terbaca tersedia di `docs/SAAS_CORE/openapi.yaml`.
