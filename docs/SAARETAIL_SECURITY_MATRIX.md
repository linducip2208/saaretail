# SAARETAIL SECURITY MATRIX

| Kontrol | Status | Bukti |
|---|---|---|
| Auth+MFA+lockout+reset | VERIFIED | CentralSecurityTest, CommercialOpsTest |
| RBAC platform+tenant+branch | VERIFIED host | LocationHistoryAndRbacTest, PermissionMatrix unit |
| Tenant isolation DB/file/export/queue | VERIFIED test host; MySQL E2E/restore drill belum | TenantIsolationTest, ReportEngineTest, ProductTenantTest |
| Webhook signature/idempotency/currency | VERIFIED logic; live sandbox BLOCKED | EventReportingTest, BillingEngineTest |
| Secret/credential handling | PARTIAL: grant provisioner hardening butuh root | TODO.md MYSQL |
| Pentest/dependency scan | BELUM | TODO |
- Two-level isolation (app + tenant): unit/feature tests lulus; uji MySQL nyata 10 skenario BELUM -> status PARTIAL (tidak 100/100).
