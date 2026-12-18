# SAAS CORE â€” Platform Induk Multi-Produk POS

Versi: 2.33.0 Â· Laravel 13 Â· PHP 8.3 Â· MySQL 8 / SQLite test harness Â· Blade + Tailwind/Tabler assets lokal.

## Peran

SAAS CORE mengelola identitas pusat, company/tenant, Product Registry, Product Tenant &
database terisolasi, subscription/billing, lisensi, RBAC/MFA, API Core, Event Bus,
Financial Reporting & Report Center, CMS, dan White-label. Aplikasi POS (Retail, RestO,
Bengkel, Laundry, Apotek) memiliki domain bisnis, backend, transaksi, dan database
operasional masing-masing.

## Status aktual

- Full suite: **585 passed / 0 failed / 3462 assertions** (`docs/SAAS_CORE/TEST_EVIDENCE.md`).
- Internal platform: Product Tenant, Event Bus, consolidated reporting, Report Center,
  CMS besar, White-Label + custom domain, Company profile, Branch scope, API key integration
  â€” COMPLETE dengan bukti test.
- Integrasi aplikasi POS eksternal: kontrak/blueprint siap; provisioning end-to-end BLOCKED
  sampai migration bundle repo produk di-mount di host. Tidak ada klaim integrated palsu.
- Lihat: `EXECUTION_LEDGER.md`, `FEATURE_COMPLETION_MATRIX.md`, `FINAL_AUDIT.md`,
  `TEST_EVIDENCE.md`, dan `../SAAS_CORE_ISOLATION_STANDARD.md`.

## Dokumen

`MASTER_ARCHITECTURE.md`, `SYSTEM_CONTEXT.md`, `DATABASE_ARCHITECTURE.md`,
`TENANT_ARCHITECTURE.md`, `SAAS_CORE_ISOLATION_STANDARD.md`, `PRODUCT_REGISTRY.md`,
`PRODUCT_BLUEPRINTS.md`, `PRODUCT_INTEGRATION_STANDARD.md`, `API_CONTRACT.md`,
`API_REFERENCE.md`, `EVENT_BUS.md`, `RBAC_PERMISSION_MATRIX.md`, `SUBSCRIPTION_BILLING.md`,
`FINANCIAL_REPORTING.md`, `REPORT_PRINT_STANDARD.md`, `WHITE_LABEL_STANDARD.md`,
`WHITELABEL_GUIDE.md`, `CMS_GUIDE.md`, `SECURITY_AUDIT.md`, `PERFORMANCE_AUDIT.md`,
`BACKUP_DISASTER_RECOVERY.md`, `TESTING_STANDARD.md`, `DEPLOYMENT_GUIDE.md`,
`OPERATIONS_GUIDE.md`, `FEATURE_COMPLETION_MATRIX.md`, `TECHNICAL_DEBT.md`, `FINAL_AUDIT.md`.

