# SaaS Implementation Plan — database per tenant

## Urutan eksekusi (dependensi)

1. `config/saas.php` + koneksi `central`/`tenant`/`provisioning` di
   `config/database.php` + guard `saas` di `config/auth.php`.
2. `database/saas-migrations/*` → `php artisan saas:migrate-central`.
3. Model `App\Models\Saas\*` (16 tabel) + `TenantContext`.
4. `TenantDatabaseManager`, `TenantProvisioner`, `EntitlementService`.
5. `ProvisionTenantJob` + middleware `ResolveTenant`, `EnsureTenantActive`,
   `EnsureSaasAdmin` + `SaasServiceProvider`.
6. Command `saas:*` (migrate-central, create-tenant, provision,
   tenant-migrate, list, health, backup, move).
7. Rute `/saas/*` (superadmin), `/daftar`, `/masuk-saas` (registrasi tenant),
   webhook pembayaran; controller + view Tillora.
8. Uji `tests/Feature/Saas/*` (20 skenario §N, driver-aware sqlite/mysql).
9. Dokumen §O + `FINAL_RELEASE_REPORT.md`; suite + build hijau; commit.

## Konvensi penamaan

- DB tenant: `retail_tenant_{slug_16hex}`; user: `rt_{slug16}_user`.
- Slug valid: `/^[a-z0-9][a-z0-9_]{2,31}$/` (fail-closed).
- Guard tenant gagal → 404 generik (tanpa enumerasi); guard superadmin
  gagal → redirect login SaaS.

## Aturan anti-regresi

- Tidak mengubah 72 migrasi tenant; tidak mengubah perilaku default
  tanpa tenant (suite 414 harus hijau).
- `tenant_id` dari client diabaikan; sumber kebenaran = central + domain.
- Suspend tidak menghapus data; pindah server tidak mengganti UUID.
