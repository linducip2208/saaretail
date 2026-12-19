# SAARETAIL FEATURE MATRIX

| Area | Status | Bukti |
|---|---|---|
| Identity/MFA/RBAC | VERIFIED host | CentralSecurityTest, LocationHistoryAndRbacTest |
| Tenant isolation DB | VERIFIED host; MySQL restore/CI belum | TenantIsolationTest, launch-check |
| POS transaction engine | PARTIAL (shared SalesEngine/InventoryLedger unit-tested; HTTP UI belum) | PosCoreFoundationTest |
| Accounting finance | PARTIAL (JournalLedger unit-tested; COA/bank recon/period close UI belum) | AccountingEngineTest |
| Reports/print/export | VERIFIED host report center; produk eksternal planned | ReportEngineTest, EventReportingTest |
| CMS/white-label | PARTIAL (runtime host; CMS workflow unit-tested; visual builder belum) | CmsPlatformTest, AnalyticsAndCmsEngineTest |
| Billing/subscription/provisioning | VERIFIED host control-plane + unit tests; live payment sandbox BLOCKED | TenantPlanBillingTest, ControlPlaneFoundationTest |
| Shared engines | VERIFIED unit | unit suite 56 passed / 280 assertions |
| Flutter/mobile | BLOCKED toolchain/device | API contract docs |
| Production deploy/CI/load/restore | PARTIAL/BLOCKED | TODO.md, EXECUTION_STATUS.md |
