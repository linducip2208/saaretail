# SAAS CORE â€” Platform Induk Multi-Produk POS

Versi: 2.33.0 Â· Laravel 13 Â· PHP 8.3 Â· MySQL 8 / SQLite test harness Â· Blade + Tailwind/Tabler assets lokal.

## Peran

SAAS CORE mengelola identitas pusat, company/tenant, Product Registry, Product Tenant &
database terisolasi, subscription/billing, lisensi, RBAC/MFA, API Core, Event Bus,
Financial Reporting & Report Center, CMS, dan White-label. Aplikasi POS (Retail, RestO,
Bengkel, Laundry, Apotek) memiliki domain bisnis, backend, transaksi, dan database
operasional masing-masing.

## Status aktual

- Full suite `tests/Feature` terakhir: **636 passed / 0 failed / 6531 assertions** (v2.51.0);
  termasuk `ProductEventConnectivityTest` + assertion event vertikal.
- Internal platform: Product Tenant, Event Bus, consolidated reporting, Report Center,
  CMS besar, White-Label + custom domain, Company profile, Branch scope, API key integration
  - COMPLETE dengan bukti test.
- Host adapter 4 vertikal + event otomatis transaksi host → Event Bus sudah aktif (v2.51.0).
- Integrasi repo aplikasi POS eksternal: audit 13 kategori fresh 2026-12-20 — POS Retail 66
  WARNING, POS RestO 66 WARNING, POS Bengkel 69 WARNING, POS Laundry NOT AUDITED, POS Apotek
  35 FAIL (tree GitHub 0 file); `implementation_score` blueprint 0/100. Tidak ada klaim
  integrated palsu.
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

