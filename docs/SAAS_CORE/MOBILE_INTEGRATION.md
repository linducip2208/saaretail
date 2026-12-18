# MOBILE INTEGRATION — SAAS CORE + POS

## Kontrak yang tersedia
- API Retail v1 (`/api/v1/*`, 121 route) dipertahankan untuk aplikasi Flutter existing:
  login, user, outlets, products, orders, orders/sync-batch, customers, suppliers, purchase
  orders, inventory, returns, shifts, brand, tokens.
- API Core v1 (`/api/core/v1/*`): login tenant/multi-tenant (`409 MULTIPLE_TENANTS`), context,
  products, product plans, subscription products (quote/subscribe/usage/schedule/branch),
  inventory balances/transfers, reports catalog, product tenants/blueprints, licenses validate,
  events, health.
- Autentikasi: Bearer Sanctum token (DB tenant); tenant ditentukan `tenant_slug`/`X-Tenant-Slug`
  tervalidasi membership; `X-Branch-Id` tervalidasi outlet + akses user + branch seat produk.

## Bukti
- Contract test API Core (`CorePlatformTest`, `CompanyProfileAndApiTest`, `EventReportingTest`,
  `TenantPlanBillingTest`), auth/login multi-tenant (`CentralApiAuthTest`), license/device.
- Dokumen kontrak: `docs/API.md`, `docs/API_CONTRACT_MOBILE_PARITY.md`, `API_REFERENCE.md`,
  `openapi.yaml`.

## BLOCKED / belum diverifikasi
- Repository Flutter (`posretailflutter` dll) tidak tersedia/di-mount di host ini; tidak ada
  build Flutter, device test, offline sync test, push notification test, atau printing thermal
  test yang dijalankan pada sesi ini.
- Branding response tersedia (`/api/v1/brand`, `/branding/*`); belum diverifikasi runtime di HP.
- Status: **API contract siap; mobile runtime NOT VERIFIED (0/100 untuk device evidence).**
