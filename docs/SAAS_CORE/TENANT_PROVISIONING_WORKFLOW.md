# 16 — TENANT PROVISIONING WORKFLOW

## Company Tenant (`TenantProvisioner` + `ProvisionTenantJob`)

1. `createTenant` dalam transaksi central: buat `tenants` UUID (status pending), domain,
   connection, status log, trial subscription plan, job queued; dispatch job.
2. `provision` lock cache `tenant-provision-{id}`:
   - `create_database` (MySQL stored procedure `saas_provision_tenant` / SQLite file mode),
   - `migrate` jalankan `database/migrations` di koneksi tenant + tracking `tenant_migration_statuses`,
   - `seed` (`RolePermissionSeeder` + `TenantRbacService::ensureIndustryRoles`, outlet PUSAT,
     owner user dari `owner_email`, `outlet_products` mapping pos-retail),
   - `entitlements` grant default (`pos-retail`),
   - `product_tenant_retail` daftarkan Product Tenant legacy,
   - `health_check` tabel inti (users/orders/products),
   - transaksi central set tenant active + job succeeded; log per langkah.
3. Gagal: job/tenant failed, `last_error`, cleanup DB/file parsial, retry manual/command.
4. Idempotent: lock + cek status; slug/database unik.

## Product Tenant (`ProductTenantProvisioner` + `ProvisionProductTenantJob`)

1. `create(Tenant, Product)`: tolak platform/related/non-tenant; idempotent per
   `(tenant_id, product_id)`; cek adapter migrasi tersedia (jika tidak → `ValidationException`,
   tanpa record/skema palsu); buat `product_tenants` + job + dispatch.
2. `provision`: lock per Product Tenant; `create_database` (SQLite file / MySQL procedure),
   `migrate` dengan `--database=product_tenant --path=<adapter migrations_path>`,
   `bootstrap` outlet pusat + owner user (kolom disaring), `health_check` tabel wajib,
   set active; gagal → cleanup parsial + error.
3. Retry membuat job baru + dispatch ulang; suspend/reactivate hanya status/health product
   tenant; command `saas:product-tenants:backfill` untuk legacy POS Retail.
4. Bukti: `ProvisioningTest`, `ProductTenantTest`, `CorePlatformTest`.

## Status nyata

Company tenant provisioning berjalan. Product Tenant RestO/Bengkel/Laundry/Apotek belum bisa
provisioning end-to-end karena migration bundle repo belum di-mount di host.
