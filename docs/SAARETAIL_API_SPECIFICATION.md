# SAARETAIL API SPECIFICATION

Kontrak lengkap: `docs/API.md`, `docs/API_CONTRACT_MOBILE_PARITY.md`, `docs/SAAS_CORE/API_REFERENCE.md`.
API Retail `/api/v1/*` dipertahankan (login, products, orders, inventory, reports, dll); API Core
`/api/core/v1/*` (context, products, subscription/products, plans, inventory balances/transfers,
reports catalog, events, licenses/validate, health). Auth Bearer Sanctum + X-Tenant-Slug/X-Product/
X-Branch-Id tervalidasi server-side; response envelope {data,message,code}; rate limit + validasi.
