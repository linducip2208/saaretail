# TENANT PROVISIONING GUIDE

## Alur registrasi (`/daftar`)
1. Validasi input (company_name, slug regex `^[a-z0-9][a-z0-9_]{2,31}$`, email, password min 8,
   plan_slug, opsional product_slug).
2. Transaksi central:
   - buat/ambil `saas_users` (owner) + role `customer`;
   - `TenantProvisioner::createTenant()` → tenant `pending`, domain primer, connection,
     status log, subscription trial, job provisioning `queued`;
   - aktivasi produk tambahan bila `product_slug` diisi (selain pos-retail);
   - buat/pakai ulang `global_users` (password harus cocok bila email sudah ada) +
     membership `owner`;
   - kirim verifikasi email.
3. Job `ProvisionTenantJob` → `TenantProvisioner::provision()`:
   - lock cache `tenant-provision-{id}` (anti duplikasi konkuren);
   - idempotensi: tenant sudah `active` → job sukses tanpa proses ulang;
   - `create_database` (MySQL: `CALL saas_provision_tenant(db,user,pass)`; sqlite: file baru);
   - `migrate` (`migrate --database=tenant --path=database/migrations`), catat status;
   - `seed` (RolePermissionSeeder, outlet PUSAT, owner tenant, mapping outlet→pos-retail);
   - `entitlements` (pastikan katalog default + grant `pos-retail` source trial);
   - `health_check` (tabel users/orders/products ada);
   - transaksi central: tenant `active`, `provisioned_at`, status log, job sukses.
4. Gagal di langkah mana pun → job `failed` + error tersimpan, cleanup DB/file parsial,
   tenant TETAP `pending`; admin dapat **Ulangi provisioning** di `/saas/tenants/{id}`.

## Command manual
```bash
php artisan saas:provision-tenant {slug}
php artisan saas:create-tenant --company="PT X" --slug=pt_x --email=owner@x.test --plan=starter
php artisan saas:tenant-migrate --tenant=pt_x
php artisan saas:health --tenant=pt_x
php artisan saas:tenants-list
```

## Idempotensi & kegagalan
- Slug unik + `database_name` unik (prefix + hash) mencegah duplikasi.
- Request registrasi ganda: slug sama ditolak validasi.
- File sqlite pending yang basi dihapus sebelum provisioning ulang.
- Test: `ProvisioningTest`, `TenantLifecycleTest`, `CorePlatformTest`.

## Checklist pasca-provisioning
- [ ] Tenant `active` di `/saas/tenants`.
- [ ] Owner bisa login `/login` (setelah verifikasi email).
- [ ] Outlet PUSAT ada dan ter-mapping `pos-retail`.
- [ ] Entitlement `pos-retail` aktif; `/app/workspace` terbuka.
- [ ] Backup pertama berjalan (`saas:backup-tenant {slug} --encrypt`).
