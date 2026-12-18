# 19 — API INTEGRATION STANDARD

## Autentikasi

- User: `Authorization: Bearer <sanctum token>` + `X-Tenant-Slug` (atau host/domain tenant).
- Produk: `X-Product` wajib untuk endpoint produk (divalidasi entitlement).
- Cabang: `X-Branch-Id` opsional, divalidasi terhadap outlet tenant + `user_outlet`.
- Server-to-server: `X-Api-Key: sk_live_...` (SHA-256 hash, revoked check, tenant mismatch
  403) untuk `/api/core/v1/integration/*`.
- Webhook/event: signature HMAC-SHA256 (event/webhook company) atau provider signature
  (payment). Secret tidak pernah di frontend/log.

## API Core v1 (`/api/core/v1`)

`/contract`, `/context`, `/subscription`, `/branches`, `/warehouses`, `/users`,
`/rbac/roles`, `/financial/summary`, `/reports/metadata`, `/products`,
`/products/{product}/activate|delete`, `/product-tenants`,
`/product-tenants/{product}/provision`, `/product-blueprints`, `/product-blueprints/{product}`,
`/events`, `/licenses/validate`, `/health`, `/integration/context`.
Publik: `/branding/{code|domain|resolve}`, `/cms/*`, `/leads`.

## Kontrak & keamanan

- Versioning prefix `/api/core/v1`; error terstruktur `{message, code}`;
  `X-Correlation-Id` untuk event; `RequestId` middleware.
- Rate limit global API (throttle 120/menit; leads 10/menit; webhook 30/menit) + kuota API
  bulanan per plan (`EnforceApiQuota`, 402 `API_QUOTA_EXCEEDED`).
- Idempotency: event inbox unik `(consumer,event_id)`, payment webhook unik
  `(provider,event_key)`, invoice recurring `period_key`.
- Validasi ownership/entitlement di server; tidak ada `tenant_id`/`product_tenant_id` dari
  client sebagai dasar scope.
- Dokumentasi: `API_REFERENCE.md`, `API_CONTRACT.md`, `openapi.yaml`.
- Bukti: `CorePlatformTest`, `EventReportingTest`, `CompanyProfileAndApiTest`.
