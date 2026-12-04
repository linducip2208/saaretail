# Tenant Provisioning — alur berjalan

`TenantProvisioner::createTenant()` (transaksi central) → `ProvisionTenantJob`
(queue; `WithoutOverlapping` + lock `tenant-provision-{id}` 600 dtk):

1. `create_database` — sqlite: file `database/tenants/*.sqlite`; MySQL:
   `CALL saas_central.saas_provision_tenant` (bound params, identifier
   tervalidasi).
2. `migrate` — `migrate --database=tenant --path=database/migrations`.
3. `seed` — `RolePermissionSeeder` + outlet PUSAT + owner (`role=owner`,
   password acak 12 char terkirim via email, tidak disimpan plaintext).
4. `health_check` — tabel inti `users/orders/products` ada.
5. `activate` — status `ACTIVE` + `provisioned_at` (transaksi).

Gagal di langkah mana pun = tenant TIDAK aktif; error per langkah di
`tenant_provisioning_logs`; cleanup terbaik (drop DB parsial); retry via
panel (`POST /saas/tenants/{id}/retry`) atau
`php artisan saas:provision-tenant {slug}`. Idempoten: tenant aktif dilewati;
slug/database_name unik mencegah ganda.

Perintah: `saas:create-tenant` (`--sync` untuk eksekusi langsung),
`saas:provision-tenant`, `saas:ensure-tenant-owner`, `saas:tenants-list`.
