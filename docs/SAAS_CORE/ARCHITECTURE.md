# ARCHITECTURE — SAAS CORE + POS ECOSYSTEM (v2.36.1)

Dokumen ringkas arsitektur final; detail keputusan di `MASTER_ARCHITECTURE_AND_IMPLEMENTATION_BLUEPRINT.md`,
`TECHNICAL_DECISION_RECORDS.md`, `DATABASE_ARCHITECTURE.md`, `TENANT_ISOLATION.md`.

## Lapisan

1. **Identity & Access**: `GlobalUser` (central), `TenantMembership`, MFA/TOTP, recovery,
   lockout, `CentralAuthService`; admin platform `/saas` + staff RBAC (`saas_roles`,
   `saas_role_permissions`), tenant RBAC per DB (`roles`, `permissions`, `role_permission`,
   `role_user`) + 11 template role industri (`TenantRbacService`).
2. **Company & Tenant**: `Tenant` (1 company = 1 tenant), lifecycle statuses, profile legal/
   alamat/timezone, domain verification, Product Tenant per `(tenant, product)` dengan DB
   operasional sendiri (`product_tenants`).
3. **Product Registry & Provisioning**: `saas_products` (13 produk, 6 rencana draft),
   `ProductRegistryService`, `ProductTenantProvisioner`, `TenantProvisioner` (idempotent,
   lock, retry, log, pre-backup, cleanup), adapter registry (`config/saas.product_adapters`).
4. **Commercial**: `plans` (company) + `product_plans` per aplikasi (15 default), `subscriptions`,
   `product_subscriptions`, `product_branch_seats`, `subscription_invoices`,
   `subscription_payments`, `billing_credit_notes`, `billing_coupons`, `plan_addons`,
   `tenant_addons`, `product_invoice_items`, `tenant_usage_records`; `BillingService`,
   `SubscriptionService`, `TenantPlanService`; payment adapter (`PaymentProviderAdapter`,
   generic HMAC + Midtrans) dengan replay/currency guard.
5. **License & Entitlement**: `product_licenses`, `license_devices` (token HMAC TTL 300s),
   `feature_entitlements`, `tenant_product_entitlements`, `EntitlementService` (company →
   aplikasi → cabang), middleware gating 402/403.
6. **Integration**: API Core v1 (`/api/core/v1/*`, Sanctum + membership + entitlement),
   API key company SHA-256, Event Bus inbox/outbox HMAC, webhook outbox retry/DLQ/replay.
7. **Operational Retail (legacy host)**: modul POS Retail existing di `/app` & `/api/v1/*`
   dengan DB tenant MySQL; inventory ledger baru `stock_balances`/`stock_movements` +
   `InventoryService` (FEFO/batch/expired) + `StockTransferService` workflow 6 tahap.
8. **Reporting & Print**: `ReportCenterService` (platform/company), `InventoryReportService`,
   `FinancialReportService`, `ReportCatalogService` (`report_definitions` 79), `ReportEngineService`
   (`report_runs`, `report_exports`, `ExportReportJob`, `report_schedules`), view table/pdf,
   DomPDF, SimpleXlsxService, CSV BOM + injection guard, print CSS.
9. **Platform Services**: CMS (`CmsService`, sanitizer), White-label runtime (`WhiteLabelService`,
   `BrandService`, custom domain), Support Center, Notification templates/adapters/preferences,
   Backup/Restore (`BackupCrypto` secretstream + legacy CBC, `BackupTenant`, `RestoreTenant`,
   pre-backup migrate), monitoring commands (`saas:health`, `saas:launch-check`, `saas:monitor`).

## Batas produk

- POS Retail adalah aplikasi host existing; produk eksternal (RestO/Bengkel/Laundry/Apotek)
  tetap aplikasi mandiri dengan repo & migration bundle masing-masing. SAAS CORE hanya
  menyediakan registry, kontrak API/event, entitlement, laporan platform, dan adapter.
- Detail: `REPOSITORY_BOUNDARIES.md`, `PRODUCT_INTEGRATION.md`, `PRODUCT_BLUEPRINTS.md`.
