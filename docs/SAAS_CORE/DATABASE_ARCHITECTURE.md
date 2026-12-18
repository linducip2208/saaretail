# 08 — DATABASE ARCHITECTURE

## Lapisan database

1. **Central DB (`central`)** — `database/saas-migrations`:
   - identity/platform: `tenants`, `tenant_domains`, `global_users`, `tenant_memberships`,
     `tenant_invitations`, `saas_users`, `saas_roles`, `saas_role_permissions`,
     `login_histories`, `saas_audit_logs`.
   - produk & blueprint: `saas_products`, `saas_product_versions`,
     `tenant_product_entitlements`, `product_licenses`, `license_devices`,
     `product_audits*`, `product_domain_blueprints`, `product_feature_blueprints`,
     `product_readiness_snapshots`, `product_tenants`, provisioning/migration tables.
   - komersial: `plans`, `plan_addons`, `subscriptions`, `subscription_invoices`,
     `subscription_payments`, `billing_coupons`, `billing_credit_notes`,
     `subscription_requests`, `tenant_addons`, `resellers*`.
   - integrasi: `event_inbox`, `event_outbox`, `financial_entries`, `financial_source_status`,
     `company_webhooks`, `company_api_keys`, `payment_webhook_events`.
   - lain: `saas_cms_*`, `saas_leads`, `tenant_branding_profiles`, `support_tickets*`,
     `knowledge_base_articles`, `saas_notifications*`, `reseller*`, `usage_metrics`.
2. **Company Tenant DB (`tenant`)** — `database/migrations`: aplikasi POS Retail
   (products, categories, brands, units, suppliers, customers, orders, payments, returns,
   inventory/stock, finance/journal, shifts, website/CMS) + `outlet_products`.
3. **Product Tenant DB (`product_tenant`)** — DB terpisah per `(company, product)`; migrasi
   berasal dari adapter produk. Di host hanya POS Retail legacy yang memakai company DB;
   produk eksternal belum di-mount.

## Prinsip data

- Uang: `decimal(15,2)`/`unsignedBigInteger` untuk IDR sesuai modul; quantitas stok integer
  pada POS Retail existing dan ledger baru `stock_balances` dapat desimal.
- Relasi/FK/kaskade: central memakai FK ke `tenants`/`saas_products`; tenant DB relasi
  operasional standar.
- Index/unique: `event_inbox(consumer,event_id)`, `event_outbox(event_id)`,
  `financial_entries(entry_key)` unik + index `(company_tenant_id,period,currency)`,
  `stock_balances` unik `(outlet_id,warehouse_id,product_id,product_variant_id,batch_number)`
  (null-safe ditangani service), `warehouses(outlet_id,active)`.
- Semua migrasi baru **aditif**; migration destructive hanya di `down()` test/dev dan tidak
  dijalankan di production tanpa prosedur.
- Kredensial DB & secret terenkripsi (`Crypt`/`APP_KEY`); password bcrypt; API key SHA-256.

## Konesi & cleanup

`TenantDatabaseManager` (`tenant`) & `ProductTenantDatabaseManager` (`product_tenant`)
menyimpan previous default, purge koneksi, restore di `finally`; `SaasModel` selalu koneksi
`central` untuk metadata.
