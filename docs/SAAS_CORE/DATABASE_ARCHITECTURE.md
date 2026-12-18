# DATABASE ARCHITECTURE — SAAS CORE

## 1. Dua lapisan database

| Lapisan | Koneksi | Isi |
|---|---|---|
| Central | `central` (`CENTRAL_DB_*`) | metadata SaaS: tenant, identity, produk, plan, subscription, invoice, license, audit, usage, provisioning |
| Tenant | `tenant` (dinamis per tenant) | seluruh data operasional POS Retail: outlet, user, produk, order, inventory, finance, CMS, dll. |
| Provisioning | PDO khusus (`PROVISION_DB_*`) | hanya `CALL saas_provision_tenant` / `saas_drop_tenant` (DEFINER root) |

Aturan penamaan: tabel central **tidak boleh** memakai nama yang sama dengan tabel tenant
(`payments`, `products`, `audit_logs`). Karena itu produk registry memakai `saas_products`
dan `saas_product_versions`.

## 2. Tabel central (database/saas-migrations)

### Sudah ada sebelum sesi
- `tenant_database_servers`, `tenants`, `tenant_domains`, `tenant_database_connections`,
  `tenant_statuses`, `tenant_provisioning_jobs`, `tenant_provisioning_logs`,
  `tenant_migration_statuses`
- `saas_roles`, `saas_users`
- `plans`, `subscriptions`, `subscription_invoices`, `subscription_payments`,
  `feature_entitlements`, `usage_metrics`, `saas_audit_logs`
- `global_users`, `tenant_memberships`, `tenant_invitations`, `global_password_resets`,
  `tenant_user_index`

### Ditambahkan sesi ini (`2026_12_18_000001_create_saas_core_platform_tables.php`)
- `saas_products` (slug unik, status, version, api_base_path, app_route, kompatibilitas core,
  metadata JSON)
- `saas_product_versions` (unik `product_id+version`, status, released_at)
- `tenant_product_entitlements` (unik `tenant_id+product_id`, status/source/expires_at)
- `product_licenses` (license_key unik, status, device_limit, expires_at, revoked_at)
- `license_devices` (unik `product_license_id+device_id`, revoked_at, last_seen_at)
- Kolom baru `tenants`: `archived_at`, `deletion_requested_at`, `metadata`
- Kolom baru `plans`: `price_quarterly`, `max_products`, `grace_days`

## 3. Tabel tenant baru

`database/migrations/2026_12_18_000001_create_outlet_products_table.php`:
`outlet_products` (outlet_id, product_slug, active, unik outlet+slug) — mapping eksplisit
cabang ke produk. Diterapkan ke tenant lewat `saas:tenant-migrate` / provisioning.

## 4. Koneksi & isolasi

- `TenantDatabaseManager::useTenant(Tenant)`:
  - SQLite mode (dev/test): file `database/tenants/{database_name}.sqlite`.
  - MySQL: host/port dari `tenant_database_servers`, kredensial didekripsi `Crypt` dari
    `tenants.database_username_enc/password_enc`, `DB::purge('tenant')`, default → `tenant`.
- `restoreCentral()`: hapus `TenantContext`, kembalikan default ke `env(DB_CONNECTION)`,
  purge koneksi tenant; koneksi central tidak pernah di-purge saat testing `:memory:`.
- Model central (`App\Models\Saas\*`) memakai koneksi `central` eksplisit lewat `SaasModel`.

## 5. Multi-server & migrasi

- `tenant_database_servers`: registry server aktif/default/capacity; `saas:move-tenant`
  memindahkan DB antar server tanpa mengubah UUID tenant.
- `saas:tenant-migrate` menjalankan `migrate --database=tenant --path=database/migrations`
  dan mencatat status per migrasi di `tenant_migration_statuses`; `--retry-failed` dan
  `--tenant=slug`.
- Migrasi aditif; tidak ada migrasi destruktif dijalankan pada data produksi tanpa backup.

## 6. Index & integritas

- Unique: `tenants.slug`, `tenants.database_name`, `tenant_domains.domain`,
  `saas_products.slug`, `(tenant_id, product_id)` entitlement, `(product_license_id, device_id)`,
  `(outlet_id, product_slug)`.
- Foreign key cascade pada tabel anak central agar penghapusan metadata konsisten
  (penghapusan database tenant tetap prosedur terpisah/terkendali).
- Index komposit untuk status/langganan, provisioning, billing, audit, license.
