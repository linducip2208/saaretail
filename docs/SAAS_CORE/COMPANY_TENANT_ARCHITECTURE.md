# 07 — COMPANY / TENANT ARCHITECTURE

## Identitas Company

- `tenants` (UUID stabil, central DB): `company_name`, `slug` valid `^[a-z0-9][a-z0-9_]{2,31}$`,
  `owner_email`, `owner_name`, `owner_saas_user_id`, `reseller_id`, `database_server_id`,
  `database_name`, kredensial DB terenkripsi (`APP_KEY`), `status`
  (`pending/provisioning/active/suspended/archived/deletion_pending`), `subscription_status`,
  `provisioned_at`, `suspended_at`, `archived_at`, `deletion_requested_at`, `metadata`.
- Profil (v2.32.0): `legal_name`, `tax_id`, `business_type`, `phone`, `website_url`, `address`,
  `province`, `city`, `district`, `postal_code`, `timezone` (default `Asia/Jakarta`),
  `billing_email`, `billing_address`. Dikelola admin `/saas/tenants/{id}/profile` dan
  owner/admin/manager di `/app/workspace` (`company-profile.update`), audit log.

## Product Tenant (Company + Product)

- `product_tenants` unik `(tenant_id, product_id)`; slug unik; database terisolasi `pt_*`
  dengan kredensial terenkripsi; status/health/last_error/migration tracking; provisioning
  jobs/logs.
- Legacy POS Retail: `legacy_shared_company_db=true` memakai DB company tenant (`retail_tenant_*`)
  agar data lama kompatibel; product tenant lain wajib database sendiri.

## Isolasi & lifecycle

- Company A tidak dapat mengakses DB Company B; membership & status tenant dicek per request
  (`EnsureTenantSession`, `EnsureCoreTenant`, `ResolveTenant`, `EnsureTenantActive`).
- Suspend/archive hanya metadata + gating, tidak menghapus data; physical deletion belum
  otomatis (deletion_pending + approval).
- Company profile dipakai untuk snapshot identitas pada invoice langganan, order, PO;
  perubahan alamat tidak mengubah dokumen historis.

## Superadmin vs owner

Panel admin `/saas/tenants*` dibatasi `authorizeTenant` (owner_saas_user) dan `authorizeSuper`
untuk aksi lifecycle/provisioning; workspace tenant hanya company sendiri.
Bukti: `CorePlatformTest`, `TenantLifecycleTest`, `CompanyProfileAndApiTest`,
`LocationHistoryAndRbacTest`.
