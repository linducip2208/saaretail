# TESTING EVIDENCE — SAAS CORE v2.37.0

Ringkasan bukti pengujian otomatis host; detail lengkap per rilis ada di `TEST_EVIDENCE.md`.

## Hasil
- Full suite host v2.36.0: **595 passed / 0 failed / 3770 assertions** (durasi 641.979 ms).
- v2.36.1 menambah `BackfillProductEntitlementTest` (1 test): full suite final
  **596 passed / 0 failed / 3777 assertions** (durasi 587.660 ms).
- v2.37.0 menambah `FinalizationReadinessTest` (2 test / 19 assertions): full suite final
  **598 passed / 0 failed / 3796 assertions** (durasi 608.196 ms).
- Targeted v2.36.1: `BackfillProductEntitlementTest` + `LocationHistoryAndRbacTest`
  → **4 passed / 0 failed / 66 assertions** (20.105 ms).
- Targeted v2.36.0: `TenantPlanBillingTest` **5 passed / 178 assertions**.
- Targeted v2.35.0: `TenantPlanBillingTest` **4 passed / 129 assertions**;
  `ReportEngineTest` + `InventoryArchitectureTest` **5 passed / 115 assertions**.

## Jenis test yang tersedia di repo
Unit/Feature (Laravel PHPUnit, 112 file test): auth pusat/MFA, tenant isolation, provisioning,
subscription/billing/payment webhook, API Core, RBAC/roles, product registry/blueprint,
event bus/financial reporting, report/export, inventory ledger/transfer, plan per aplikasi/
cabang, backup streaming, security/upload/IDOR, dsb.

## Yang belum dijalankan / blocker (jujur)
- Test suite terhadap MySQL (suite otomatis memakai SQLite in-memory; MySQL hanya diverifikasi
  lewat migration, seeder, command, health/launch-check, backup integrity).
- Restore import drill MySQL (akses `CREATE DATABASE` ditolak 1044 untuk `saas_provisioner`).
- Browser QA ulang 3 viewport untuk halaman plan/report/CMS/white-label terbaru (log QA
  Product Management existing ada di `tests/Browser/`).
- Load/concurrency/performance benchmark & APM.
- Flutter/mobile build & device test (repo/toolchain tidak tersedia).
- Integration test 4 aplikasi POS eksternal (repo/migration bundle belum di-mount).
- Pentest/dependency audit eksternal.
