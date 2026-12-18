# MIGRATION GUIDE — upgrade ke SAAS CORE v1.0 (app 2.25.0)

## Database central
```bash
php artisan saas:migrate-central
```
Menjalankan migrasi central terbaru:
- `2026_12_18_000001_create_saas_core_platform_tables.php`: produk, versi, entitlement
  produk, lisensi/device, kolom lifecycle tenant, kolom plan (`price_quarterly`,
  `max_products`, `grace_days`).
- `2026_12_18_000002_saas_core_commercial_ops_tables.php`: `api_quota_monthly` plan,
  kolom kupon/pajak invoice, refund payment, `reseller_id` tenant, MFA `saas_users`,
  `saas_role_permissions`, `billing_coupons`, `billing_credit_notes`,
  `subscription_requests`, `saas_notifications`, `saas_notification_preferences`,
  `support_tickets`, `support_ticket_messages`, `knowledge_base_articles`, `resellers`,
  `reseller_commissions`, `reseller_payouts`, `login_histories`.

- `2026_12_18_000003_saas_core_recurring_addons_cms_tables.php`: kolom auto-renew/scheduled/
  dunning di `subscriptions`, kolom period_key/purpose/target di `subscription_invoices`,
  `addon_id` di `subscription_requests`, tabel `plan_addons`, `tenant_addons`,
  `saas_notification_templates`, `saas_cms_pages`, `saas_cms_banners`, `saas_leads`.

Semua aditif; data lama tidak berubah. `down()` tersedia untuk rollback manual.

## Database tenant
```bash
php artisan saas:tenant-migrate
```
Menjalankan `database/migrations/2026_12_18_000001_create_outlet_products_table.php`
(tabel `outlet_products`) untuk semua tenant aktif + mencatat `tenant_migration_statuses`.
Disarankan backup tenant sebelum migrasi: `php artisan saas:backup-tenant {slug} --encrypt`.

## Backfill produk & entitlement tenant lama
Tenant yang dibuat sebelum rilis ini belum punya `tenant_product_entitlements`.
Jalankan setelah migrasi (idempoten):
```bash
php artisan tinker --execute="
app(\App\Services\Saas\ProductRegistryService::class)->ensureDefaults();
\App\Models\Saas\Tenant::all()->each(function (\$t) {
    app(\App\Services\Saas\ProductRegistryService::class)->grantDefaultForNewTenant(\$t);
});
"
```
Opsional: isi `outlet_products` default untuk outlet tenant lama (mapping pos-retail)
lewat `saas:for-each-tenant` / UI `/app/workspace`.

## Seeder
```bash
php artisan db:seed --class=Database\\Seeders\\SaasSeeder --force
```
Idempoten: role + permission RBAC (superadmin/administrator/finance/support/sales/
technical_ops/auditor/reseller/billing/customer), server default, plan (harga kuartalan,
`max_products`, kuota API), produk default.

## Scheduler baru
Pastikan cron `schedule:run` aktif; command `saas:billing-cycle` dijadwalkan harian 00:30
(transisi trial/past_due/expired + notifikasi).

## Rollback
- Kode: checkout commit sebelumnya.
- Skema: migrasi aditif; kolom/tabel baru tidak dipakai kode lama sehingga aman dibiarkan.
  Hapus manual hanya bila yakin tidak ada data yang dibutuhkan.

## Verifikasi pasca-migrasi
```bash
php artisan saas:launch-check
php artisan test --compact tests/Feature/Saas
```
