# BASELINE AUDIT — SAAS CORE v1.0

Tanggal audit: 2026-12-18
Repo: `D:\project laravel\saasreatail` (origin `https://github.com/linducip2208/saaretail.git`)
Branch: `main` @ `4a98ceb` (SaaS v2.24.0)
Checkpoint branch: `checkpoint/saas-core-baseline`
Metode: inspeksi kode langsung + eksekusi test suite nyata.

## 1. Status Git & baseline test

| Item | Hasil |
|---|---|
| Working tree sebelum perubahan | bersih (`main...origin/main`) |
| Commit terakhir | `4a98ceb SaaS v2.24.0: struk email + aging hutang` |
| Test baseline (sebelum perubahan) | **504 passed / 0 failed / 2157 assertions** (`php artisan test --compact`, 276 detik) |
| Test SaaS baseline | **76 passed** (`tests/Feature/Saas`) |

## 2. Stack terverifikasi

- Laravel `^13.8`, PHP `^8.3`, Sanctum `^4.0`, dompdf, php-barcode-generator.
- Frontend: Blade + Tailwind 4 + Alpine + Vite 8 (aset Tillora di `public/app-assets`, bukan Livewire/Filament).
- Database: MySQL 8 di produksi; SQLite `:memory:` + file per tenant di test.
- Queue default `database`; provisioning job `App\Jobs\Saas\ProvisionTenantJob`.
- Tidak ada paket tenancy pihak ketiga; isolasi diimplementasikan sendiri.

## 3. Arsitektur SaaS yang SUDAH ADA sebelum sesi ini

1. **Central DB** (`database/saas-migrations`, koneksi `central`): `tenants`, `tenant_domains`,
   `tenant_database_servers`, `tenant_database_connections`, `tenant_provisioning_jobs`,
   `tenant_provisioning_logs`, `tenant_migration_statuses`, `saas_users`, `saas_roles`,
   `plans`, `subscriptions`, `subscription_invoices`, `subscription_payments`,
   `feature_entitlements`, `usage_metrics`, `saas_audit_logs`, `global_users`,
   `tenant_memberships`, `tenant_invitations`, `global_password_resets`, `tenant_user_index`.
2. **Satu tenant = satu database** (`TenantDatabaseManager::useTenant/restoreCentral`, kredensial
   terenkripsi `Crypt`, purge koneksi tiap request).
3. **Provisioning otomatis** (`TenantProvisioner` + lock + log + cleanup + retry) memakai
   prosedur MySQL DEFINER-root least-privilege.
4. **Identitas pusat** `global_users` + `tenant_memberships` + `tenant_invitations`,
   login satu domain (email+password → picker bila multi-tenant), verifikasi email,
   reset password, MFA TOTP + recovery code, lockout 5x/5 menit, audit `auth.*`.
5. **Panel Superadmin `/saas`** (dashboard, tenant, server DB, plan, billing manual + webhook
   HMAC/Midtrans, audit) dan alias `/platform`.
6. **Tenant Dashboard retail `/app`** (Tillora POS Retail lengkap) + login tenant via sesi
   `tenant_id` + cookie `tenant_slug`.
7. **Middleware SaaS**: `ResolveTenant`, `EnsureTenantActive`, `CheckSubscription`,
   `EnsureTenantSession`, `EnsureSaasAdmin`.
8. **Billing**: invoice manual, verifikasi pembayaran, webhook HMAC + Midtrans signature SHA512.
9. **Backup/restore per tenant** (`saas:backup-tenant`, `saas:restore-tenant`, enkripsi streaming).
10. **Lisensi v3 whitelabel** legacy (`LicenseClient`, gate `RequirePair`/`RequirePairApi`) tetap
    dipertahankan untuk instalasi single-DB; request bertenant memakai langganan.

## 4. Kesenjangan yang ditemukan terhadap spesifikasi SAAS CORE v1.0

| Area | Status awal | Tindakan sesi ini |
|---|---|---|
| Product Registry (multi-produk) | BELUM ADA | Ditambahkan `saas_products`, `saas_product_versions`, layanan registry, panel `/saas/products` |
| Entitlement per produk | BELUM ADA (hanya fitur plan) | Ditambahkan `tenant_product_entitlements`, aktivasi/deaktivasi admin & tenant, limit `max_products` |
| Branch → product mapping | BELUM ADA | Ditambahkan tabel tenant `outlet_products` + UI mapping di `/app/workspace` |
| License engine produk + device | BELUM ADA (hanya lock file v3) | Ditambahkan `product_licenses`, `license_devices`, service issue/renew/suspend/revoke/validate + token HMAC pendek |
| State machine lifecycle tenant | Parsial (hanya suspend/reactivate) | Ditambahkan `TenantLifecycleService` + archive/deletion workflow + validasi transisi |
| Tenant Dashboard SaaS | BELUM ADA (`/app` hanya retail) | Ditambahkan `/app/workspace` (company, cabang, produk, langganan, usage, invoice) |
| API Core standar `/api/core/v1` | BELUM ADA | Ditambahkan context/products/activate/health/licenses/contract + validasi membership & cabang |
| Alias Admin Platform `/admin` | `/admin` dialihkan ke `/app` (legacy) | Ditambahkan `/admin/platform/*` → `/saas/*`; `/saas` tetap panel utama |
| Header `X-Tenant-Slug` di web | Diterima di semua path | Dibatasi hanya jalur `api/*`; web memakai sesi + cookie |
| Gating produk POS Retail | Hanya langganan | `EnsureTenantSession` kini juga menolak tenant tanpa entitlement `pos-retail` |
| Dokumentasi `docs/SAAS_CORE` | BELUM ADA | Dibuat lengkap (dokumen ini + arsitektur + audit akhir) |
| Notifikasi SaaS multi-channel | Parsial (email/log) | Tetap parsial; adapter WhatsApp/push belum diimplementasikan |
| Reseller/white-label marketplace | BELUM ADA | Belum diimplementasikan; hanya disiapkan di roadmap |
| Support ticket / CMS admin SaaS | BELUM ADA | Belum diimplementasikan; CMS retail sudah ada di `/app/website` |
| POS Resto integration | BELUM ADA repo terpisah | Kontrak integrasi + katalog produk siap; verifikasi repo terpisah tetap BLOCKED |

## 5. Kesimpulan baseline

Repo sudah memiliki fondasi SaaS multi-tenant database-per-tenant yang berfungsi dan
teruji (504 test hijau). Pekerjaan sesi ini berfokus pada evolusi (bukan rewrite):
Product Registry, entitlement per produk, license/device, lifecycle state machine,
Tenant Dashboard, API Core, dan dokumentasi/evidence.
