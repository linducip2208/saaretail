# 04 — SYSTEM CONTEXT

## Aktor & sistem

- **Admin Platform** (`auth:saas`, role `saas_roles` + `saas_role_permissions`): mengelola
  Product Registry, Company/Tenant, Product Tenant, Plan/Billing, License, Reseller, CMS,
  RBAC matrix, Report Center platform, Audit, Backup, Monitoring.
- **Company Owner/Admin/Manager** (login tenant + `tenant_memberships`): profil company,
  cabang, gudang/area kerja, produk/entitlement, Product Tenant, API key/webhook, white-label,
  laporan company, support.
- **Company Staff/Kasir/Mekanik/Operator/Apoteker** (role tenant hasil `TenantRbacService`):
  akses terbatas outlet (`user_outlet`) dan permission modul; laporan & export hanya outlet
  accessible (non-owner 403 di luar scope).
- **Aplikasi POS** (Retail, RestO, Bengkel, Laundry, Apotek): produk mandiri; berkomunikasi
  lewat API Core (`Authorization`, `X-Tenant-Slug`, `X-Product`, `X-Branch-Id`) atau
  `X-Api-Key` untuk server-to-server; mengirim event domain POS bertanda tangan.
- **Reseller** (`auth:saas` role reseller): branding white-label + komisi/referral.
- **Payment Provider**: webhook `/api/v1/webhooks/saas/{provider}` dengan signature.

## Batas sistem (trust boundaries)

1. Internet → Nginx/PHP: wajib HTTPS, CSRF untuk web, rate limit API/login/webhook.
2. Central DB vs Tenant DB/Product Tenant DB: `TenantContext`, `ProductTenantContext`,
   `TenantDatabaseManager`, `ProductTenantDatabaseManager`; restore di `finally`.
3. File storage: `TenantFiles` scope `pt/{productTenantSlug}` / `t/{companySlug}`.
4. Event boundary: signature HMAC-SHA256, inbox idempoten, outbox webhook HMAC.
5. Admin/tenant boundaries: middleware `saas.can`, `EnsureCoreTenant`, `EnsureTenantSession`,
   role/permission + outlet scope.

## Integrasi eksternal & status

- POS eksternal (RestO/Bengkel/Laundry/Apotek): kontrak + blueprint + event + isolasi siap;
  provisioning nyata BLOCKED (migration bundle belum di-mount). POS Retail legacy aktif.
- Payment gateway live: adapter generic/Midtrans siap diuji unit; sandbox/live BLOCKED kredensial.
- CMS publik/white-label/API branding: aktif.
- Batasan: tidak ada microservice; satu codebase modular monolith; tidak ada database per cabang
  secara default (cabang di dalam DB Product Tenant; dukungan pemisahan lanjutan dimungkinkan).
