# API CONTRACTS — SAAS CORE v1 (Ringkas)

Kontrak lengkap: `API_REFERENCE.md`, `openapi.yaml`, `docs/API.md`, `docs/API_CONTRACT_MOBILE_PARITY.md`.
Semua respons memakai amplop `data`/`message`/`code`; error utama: `400 TENANT_REQUIRED/
PRODUCT_REQUIRED`, `401`, `402 SUBSCRIPTION_INACTIVE / *_LIMIT_REACHED`, `403 TENANT_FORBIDDEN /
BRANCH_FORBIDDEN / PRODUCT_NOT_ENTITLED / BRANCH_NOT_ENTITLED / FORBIDDEN`, `404`, `409
MULTIPLE_TENANTS`, `422`, `429`.

## Autentikasi & konteks
- `POST /api/v1/login` `{email,password,tenant_slug?,device_name?}` → token Sanctum DB tenant;
  multi-tenant tanpa slug → 409 `MULTIPLE_TENANTS`.
- Header API Core: `Authorization: Bearer`, `X-Tenant-Slug` (validasi membership),
  `X-Product` (wajib endpoint produk), `X-Branch-Id` (validasi outlet + `user_outlet` + branch seat).
- API key company: `X-Api-Key` untuk `GET /api/core/v1/integration/context`.

## Endpoint inti (auth + EnsureCoreTenant)
- `GET /api/core/v1/contract`, `/context`, `/health`
- `GET /products`, `POST /products/{product}/activate`, `DELETE /products/{product}`
- `GET /subscription`, `/branches`, `/warehouses`, `/users`, `/rbac/roles`
- `GET /financial/summary`, `/inventory/balances`, `/inventory/transfers`
- `GET /reports/catalog`, `/reports/metadata`
- `GET /plans`, `/product-plans`, `/subscription/products`
- `POST /subscription/products/quote`, `/subscribe`, `/{product}/change`, `/{product}/branches`,
  `/{product}/cancel`, `/{product}/schedule`
- `DELETE /subscription/products/{product}/branches/{outlet}`, `/{product}/schedule`
- `GET /subscription/products/{product}/usage`
- `GET /product-tenants`, `POST /product-tenants/{product}/provision`, `/product-blueprints*`
- `POST /events` (header `X-Product`, `X-Core-Signature` HMAC raw body; idempotent `event_id`)
- `POST /licenses/validate` (header `X-Product`; device limit 402; token TTL 300s)
- `GET /api/core/v1/health` mengembalikan status tenant/DB/subscription.

## Webhook
- `POST /api/v1/webhooks/saas/{provider}` — generik HMAC `X-Saas-Signature` atau Midtrans
  SHA512; validasi nominal+currency; idempotency `(provider,event_key)`; 200 duplicate tanpa
  double-credit.
- Kompatibilitas retail `/api/v1/*` (121 route) dipertahankan.

## Aturan kontrak
- Tenant/product/branch selalu diturunkan server dari token/sesi/membership; parameter client
  `tenant_id/company_id/user_id` diabaikan.
- Perubahan kontrak wajib aditif/versioned; dokumentasikan di `CHANGELOG.md` & `API_REFERENCE.md`.
- Bukti: `CorePlatformTest`, `CompanyProfileAndApiTest`, `EventReportingTest`, `TenantPlanBillingTest`.
