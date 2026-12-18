# TENANT ARCHITECTURE — SAAS CORE v2.32.0

## Company (Tenant)

`tenants` (UUID): `company_name`, `slug`, `legal_name`, `tax_id`, `business_type`, `phone`,
`website_url`, `address/province/city/district/postal_code/timezone`, `billing_email`,
`billing_address`, `owner_email/name/saas_user_id`, `reseller_id`, `database_server_id`,
`database_name`, kredensial DB terenkripsi, `status`, `subscription_status`, `metadata`.
Profil dikelola admin `/saas/tenants/{id}` dan owner/admin/manager di `/app/workspace`
(`company-profile.update`), tercatat audit.

## Product Tenant

`product_tenants` unik `(tenant_id, product_id)`: slug, nama, database terisolasi + kredensial
terenkripsi, status (`pending/provisioning/active/suspended/failed/archived`), health,
api_base_url/app_url, metadata (`legacy_shared_company_db` untuk POS Retail legacy).
Provisioning async idempotent, lock, log per langkah, retry, cleanup partial, health check.
Suspend satu Product Tenant tidak mempengaruhi produk lain pada company yang sama.

## Branch / Outlet

`outlets` di database tenant/product tenant: id immutable, `name`, `code` unik, `address`,
`province`, `city`, `district`, `postal_code`, `timezone`, `phone`, `location_notes`, `active`.
Mapping produk cabang di `outlet_products`. Alamat bukan primary key keamanan; akses user
dibatasi pivot `user_outlet` + `X-Branch-Id` validation.
Gudang/area kerja: `warehouses` (outlet_id, name, code, type warehouse/work_area/storage,
address, location_notes, active) dikelola workspace + API `/warehouses`.
Alamat/company historis: `orders`, `purchase_orders`, `subscription_invoices` menyimpan
snapshot alamat/identitas saat dibuat (`LocationSnapshotService`).

## Context & cleanup

- `TenantContext` (company) & `ProductTenantContext` (product tenant).
- `TenantDatabaseManager::useTenant/restoreCentral`, `ProductTenantDatabaseManager::use/restore`.
- Fail-closed: host tidak dikenal → central; tenant inactive → 403; membership hilang → 403;
  produk belum entitled → 403; adapter migrasi tidak ada → gagal aman.

## Bukti

`ProductTenantTest`, `TenantLifecycleTest`, `CorePlatformTest`, `CompanyProfileAndApiTest`,
`ProductMediaIsolationTest`, `TenantFileIsolationTest`.
