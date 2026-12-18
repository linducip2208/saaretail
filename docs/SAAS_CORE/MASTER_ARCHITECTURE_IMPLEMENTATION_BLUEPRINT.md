# MASTER ARCHITECTURE & IMPLEMENTATION BLUEPRINT — SAAS CORE

**Target:** Commercial multi-product SaaS  
**Current implementation host:** linducip2208/saaretail (SAAS CORE v1.3.1 is embedded with the related SAARetail application)  
**Canonical POS Retail repository:** linducip2208/posretail  
**Working branch:** feat/saas-core-commercial-finalization  
**Date:** 2026-12-18

> This blueprint supersedes the older company-tenant/multi-product-database assumption. Required model: one company may subscribe to multiple POS products; each subscribed POS product gets its own Product Tenant and isolated database; each Product Tenant may contain multiple outlets. Do not merge product databases.

## 1. Executive architecture decision

SAAS CORE is the central control plane for five independent POS products. It is not a POS and is not a tenant product.

### 1.1 Six systems

| System | Repository | Role |
|---|---|---|
| SAAS CORE | Currently hosted in saaretail; extraction target is a dedicated core repository after safe boundary work | Central identity, company, catalog, subscription, payment, provisioning, license, CMS, reporting |
| POS Retail | linducip2208/posretail | Retail operations |
| POS RestO | linducip2208/posresto | Restaurant operations |
| POS Bengkel | linducip2208/bengkel | Workshop operations |
| POS Laundry | linducip2208/laundrypro | Laundry operations |
| POS Apotek | linducip2208/apotik | Pharmacy operations |

The saaretail repository currently hosts SaaS Core and is a related/evolution repository. Its Product Registry records POS Retail's canonical repository as posretail and marks saaretail as related. Do not treat SAARetail as a sixth POS or create a duplicate Retail product.

### 1.2 Non-negotiable tenancy model

- A Company is the commercial customer account in SAAS CORE.
- A company can subscribe to one or more products.
- Every company + subscribed product pair receives its own Product Tenant.
- Every Product Tenant owns its own isolated operational database.
- Each Product Tenant can contain multiple outlets/branches for that business and product.
- A company using Retail and RestO has two Product Tenants and two separate operational databases, linked to one central Company account.
- A company with five Retail outlets has one Retail Product Tenant/database containing those five outlets.
- Company identity, billing profile and central memberships live in SAAS CORE; POS transactions stay in the relevant product database.
- Product tenant identity is resolved from authenticated central membership/product binding, not a client-supplied database name or arbitrary tenant ID.
- No store-code login. No mandatory subdomain-per-tenant. Use the configured product app/domain and a verified authenticated company/product selection.

The existing SAARetail v1.3 architecture uses one tenant/company database with multiple product entitlements. That is not the final target for this request. It must be evolved additively into Company → Product Tenant(s), without destructive migration or loss of current POS Retail data.

## 2. Current implementation baseline

The saaretail repository contains a substantial SAAS CORE v1.3.1 implementation:
- central identity, global users, memberships, invitations, MFA and login lockout;
- tenant database-per-company provisioning and encrypted database credentials;
- tenant lifecycle, backup/restore, migration tracking and health checks;
- product registry, product entitlements and branch-to-product mapping;
- subscription engine, billing, manual/provider payment, recurring billing, dunning, coupons, refunds and credit notes;
- product licenses/devices and short-lived HMAC validation;
- Super Admin /saas, tenant workspace /app/workspace, Core API /api/core/v1;
- notifications, support center, reseller/white-label, central CMS/leads and product audit dashboard.

Repository documentation reports v1.3.1 full suite 554 passed / 0 failed / 2,719 assertions and SAAS CORE audit score 90/100 PASS. These are historical repository-reported results; this branch must re-run tests and verify current HEAD. They do not prove product integrations or production readiness.

### 2.1 Repository correction and product status

- POS Retail canonical repo is posretail; saaretail is a related repository containing SaaS Core and Retail evolution code.
- POS RestO license rules currently describe one domain/installation/brand with multiple outlets, explicitly not SaaS or multi-tenant.
- POS Apotek license rules currently describe the same single-installation model, explicitly not SaaS or multi-tenant.
- POS Laundry has a SaaS/shared-tenant implementation with BelongsToTenant, TenantGuard and subscription middleware; it is not yet proven to use a separate database per company/product tenant.
- POS Bengkel has robust branch isolation and a license client; database-per-product-tenant provisioning compatibility must be audited.
- POS Retail's canonical posretail repository must be audited independently; SAARetail is not a substitute for that audit.

All product integrations remain NOT AUDITED until the exact canonical repository, branch, API, database schema, Flutter client and regression tests have been inspected.

## 3. Target system boundaries

**SAAS CORE owns:** central users, companies, company memberships, invitations, product catalog, product versions, plans, product subscriptions, invoices, payment attempts, verified payments, refunds, reconciliation, Product Tenant registry, database server registry, encrypted DB references, provisioning jobs, product entitlements, license/device grants, product app routing, white-label settings, central audit, notification preferences, support, CMS, reseller/marketplace, event inbox/outbox and consolidated analytics.

**Each POS owns:** its operational database and domain models; outlets/branches, staff permissions, inventory, sales, purchases, service orders, prescriptions, workshop jobs, laundry orders and accounting detail; product Flutter/web app and product-specific reports/receipts; product-side adapter and event publisher.

SAAS CORE must not directly query or join live product databases. Use versioned APIs and signed, idempotent events.

## 4. Target architecture

    PUBLIC WEBSITE / CMS
             |
          SAAS CORE
    +----------------------------------------------+
    | Global Identity | Companies | Company RBAC  |
    | Product Catalog | Product Subscriptions     |
    | Billing | Payments | License / Entitlement  |
    | Product Tenant Registry | Provisioning      |
    | CMS / White Label / Support / Audit          |
    | Event Inbox | Consolidated BI | PDF/Exports |
    +----------------------------------------------+
         | versioned API + signed event contracts
       Retail  RestO  Bengkel  Laundry  Apotek
         |       |      |        |       |
       DB A    DB A   DB A     DB A    DB A
       DB B    DB B   DB B     DB B    DB B
    Each DB belongs to one Company + Product Tenant.
    Multiple outlets live inside that product tenant.

### 4.1 Stack baseline

Keep the current proven Laravel 13 / PHP 8.3+ SAAS CORE codebase and avoid a rewrite. Product APIs may remain on their existing Laravel versions; integrate through HTTP contracts, not Composer code sharing.

- Core backend: Laravel 13, PHP 8.3+.
- Core metadata DB: MySQL 8.
- Product tenant DB: isolated MySQL database per Company + Product Tenant.
- Queue/cache/locks: Redis in production; database queue only for small deployments.
- UI: existing local Tabler/Tillora assets; no CDN runtime dependency.
- API: versioned REST JSON + OpenAPI.
- Auth: central identity with short-lived signed token or OAuth2-compatible exchange; product-side authorization enforced locally.
- Files: private storage, expiring signed download URLs.
- Observability: correlation IDs, structured logs, queue/provisioning health and payment webhook metrics.

## 5. Central data model — target

Logical entities; reconcile with existing schema before migrations.

**Company and identity**
- companies
- company_members
- company_invitations
- global_users
- central_sessions / login_histories

**Product catalog**
- saas_products
- saas_product_versions
- product_capabilities
- product_api_contracts

**Product tenancy and provisioning**
- product_tenants (company_id, product_id, status, stable UUID, owner reference)
- product_tenant_database_connections (server, database name, encrypted credential reference)
- product_tenant_domains / app bindings (optional, verified; not mandatory for tenant identity)
- product_tenant_provisioning_jobs
- product_tenant_provisioning_logs
- product_tenant_migration_statuses
- product_tenant_health_checks

Unique invariant: one active Product Tenant per Company + Product unless an explicit multi-instance commercial feature is introduced.

**Subscription and finance**
- product_subscriptions (product_tenant_id, plan_id, billing cycle, lifecycle state)
- subscription_items / add-ons
- invoices / invoice_lines
- payment_attempts / verified_payments
- payment_webhook_inbox
- refunds / credit_notes
- reconciliation_runs
- billing_events

A company-level invoice may contain several product subscription line items. Subscription state remains product-specific so suspending one POS does not automatically suspend other products unless company-level account-risk policy requires it.

**Entitlement and license**
- product_entitlements
- product_licenses
- license_devices
- entitlement_usage
- signed_grant_issues / revocations

**Reporting and integration**
- integration_credentials
- webhook_endpoints / deliveries
- integration_event_inbox / outbox
- product_event_facts
- consolidated_daily_facts
- report_definitions / report_jobs / report_exports
- audit_logs / report_access_logs

## 6. Product Tenant provisioning lifecycle

1. Company registers centrally and verifies its owner identity.
2. Company chooses one or more POS products.
3. SAAS CORE creates a Product Tenant for each chosen product (idempotent Company + Product key).
4. Subscription/invoice/payment policy is evaluated.
5. On verified payment or approved trial, a provisioning job creates an isolated product database and least-privilege database user.
6. The product adapter runs the product's own migration/seed process against that database.
7. Adapter creates the product-side owner and default branch/outlet.
8. Health check and schema-version check pass.
9. SAAS CORE issues product entitlement and license grant.
10. Product Tenant becomes ACTIVE and its launch URL is shown in Company Dashboard.
11. Additional outlets are created inside that Product Tenant, not as new Product Tenants.
12. Retry, suspend, reactivate, backup, restore and offboarding are auditable and idempotent.

Do not provision from an unverified browser redirect. Do not mark a Product Tenant active before DB migration, seed and health check succeed. Provisioning failure leaves it pending/failed and supports retry/compensation.

## 7. Product adapter contract

Every POS implements:
- GET /api/integration/v1/health
- POST /api/integration/v1/provision (idempotent service command)
- POST /api/integration/v1/suspend
- POST /api/integration/v1/reactivate
- POST /api/integration/v1/entitlement/validate or signed-grant verification
- POST /api/integration/v1/events or product-to-core outbox delivery
- schema/API version endpoint
- owner bootstrap and branch/outlet provisioning
- safe backup/restore hooks where product supports it

The adapter receives a signed, scoped provisioning context. It must not receive unrestricted central DB credentials. Tenant and database identity are resolved server-side.

## 8. Cross-product reporting and accounting

POS remains source of truth for operational transactions. Each product publishes signed events or period summaries:
- sale.completed / sale.refunded
- payment.received / payment.refunded
- expense.recorded
- purchase.received
- inventory.summary
- outlet.created / outlet.updated
- financial.period.closed

Required event envelope: event_id, event_type, schema_version, occurred_at UTC, product_slug, company_ref, product_tenant_ref, outlet_ref, currency, source_record_ref, payload, correlation_id.

Core validates signature, timestamp and schema; de-duplicates by event_id; uses retry/dead-letter/replay; stores immutable source refs. Financial aggregation uses canonical account mapping. Never sum currencies without an explicit FX source/date. Revenue, cash collected, gross profit and net profit must remain distinct. Missing product feeds or account mappings make a report visibly INCOMPLETE, never silently zero.

## 9. UI modules

**Super Admin**
- platform KPI, MRR/ARR, active companies/product tenants, renewals, churn, overdue invoices;
- companies, members, products, versions and integrations;
- product tenant registry, provisioning, DB servers, health and schema versions;
- plans, product subscriptions, add-ons and entitlements;
- invoices, payments, refunds, reconciliation;
- licenses/devices and revocation;
- reports, exports, audit trail;
- CMS, domains, white-label, support, reseller, notification templates;
- system health, queue failures, backup/restore.

**Company Dashboard**
- company profile and members;
- active products and their independent Product Tenant statuses;
- launch each POS app;
- outlets and users per product;
- billing profile, consolidated invoices and payment history;
- product subscriptions, renewals, licenses and usage;
- consolidated reports across products, with data completeness indicators;
- branding, API/webhook settings and support.

## 10. Reporting and print

See REPORTING_PRINT_SPEC.md. Required outputs include platform revenue and subscription reports, product tenant register, payment reconciliation, license/device report, provisioning report, audit report, company consolidated revenue/expense/P&L, product/outlet performance, invoices and receipts.

PDF/print standards: A4 portrait/landscape, logo, report title, filters/date range, generated timestamp/timezone, currency, source completeness, page numbering, totals and signature/approval area. XLSX and CSV exports must match PDF totals and filters. Thermal receipts remain owned by each POS.

## 11. Implementation phases and quality gates

### G0 — Architecture and baseline
Confirm product-tenant-per-company+product model. Audit current SAARetail SaaS Core and all five canonical product repos. Record branch/commit, API, migrations, DB tenancy model, Flutter contract and existing feature tests. Identify how legacy SAARetail tenant data maps to Company + POS Retail Product Tenant.
**Exit:** signed architecture decision record and zero destructive migration assumptions.

### G1 — Central company and product-tenant registry
Add companies/company_members and product_tenants. Link current tenant/subscription/entitlement models compatibly. Create a backfill plan mapping existing SAARetail tenant to company + pos-retail Product Tenant. Add unique Company + Product constraint and lifecycle state machine.
**Exit:** migrations pass on empty and copied legacy DB; rollback/recovery plan; isolation tests.

### G2 — Product-specific provisioning
Adapt TenantDatabaseManager/TenantProvisioner into ProductTenantDatabaseManager/ProductTenantProvisioner. Provision independent DB per Company + Product. Add adapter contract, signed service auth, retry, compensation and schema health.
**Exit:** all five product adapters pass isolated provisioning tests or remain explicitly BLOCKED with exact repo gaps.

### G3 — Commercial platform
Product-specific subscription, consolidated invoice line items, payment verification, recurring billing, dunning, refund/credit note and reconciliation. Suspending one product must not break other subscribed products by default.
**Exit:** end-to-end purchase → verified payment → Product Tenant provision → entitlement → POS access; duplicate webhook tests pass.

### G4 — Integrate five POS products
- Retail canonical repo: posretail (do not treat saaretail as canonical).
- RestO: add SaaS adapter and isolated tenant DB while preserving restaurant features.
- Bengkel: add Product Tenant DB provisioning while preserving branch isolation/workshop workflow.
- Laundry: adapt current shared-tenant isolation to Product Tenant DB isolation or provide an approved migration plan.
- Apotek: add SaaS adapter and isolated tenant DB while preserving FEFO, prescription and compounding controls.
- Preserve Flutter API compatibility and mobile release workflow.
**Exit:** product-by-product API parity, regression and tenant isolation tests.

### G5 — Event integration and consolidated BI
Event inbox/outbox, signatures, idempotency, replay, canonical financial mapping. Consolidated revenue, expenses, P&L, outlet/product performance and data completeness.
**Exit:** reconciliation against source POS reports for each product and period.

### G6 — Reports, PDF, XLSX, CSV and print
Super Admin reports and Company Dashboard reports. Invoice, payment receipt, subscription, tenant, product, license, provisioning, audit, revenue and P&L. Browser print and PDF visual QA, export access control.
**Exit:** same filters/totals across PDF/XLSX/CSV/print; permission and cross-company IDOR tests.

### G7 — Commercial release
Security/pentest, performance/load, MySQL backup/restore drills, queue and DB failover, production webhook tests, deployment runbook and monitoring.
**Exit:** no open P0/P1, release evidence complete, production approval recorded.

## 12. Mandatory 100/100 acceptance

1. All relevant legacy POS features inventoried and mapped to preserve/integrate/approved replace.
2. One company can hold multiple independent Product Tenants.
3. Each Product Tenant has an isolated database and least-privilege credentials.
4. Each Product Tenant supports multiple outlets.
5. No cross-company or cross-product data leakage.
6. Product access denied without valid subscription/entitlement/license.
7. Suspending one product does not unintentionally suspend another.
8. Provisioning/retry/restore is idempotent and auditable.
9. Payment callbacks signed, replay-protected and amount/currency/reference checked.
10. Duplicate payment/event cannot duplicate financial effects.
11. Product Flutter/API contracts remain backward compatible or versioned.
12. Reports reconcile to source POS data and disclose missing feeds.
13. PDF/XLSX/CSV/print totals and filters match.
14. Desktop/tablet/mobile critical workflows pass browser QA.
15. Database migrations and backup/restore tested on isolated copies.
16. Security, performance, monitoring and deployment evidence attached.
17. No P0/P1 defect remains at release.

No score without evidence. Missing tests = NOT AUDITED, not PASS. External production checks remain BLOCKED until environment and credentials are available.

## 13. Continuous execution protocol

AUDIT → PLAN → IMPLEMENT → TEST → FIX → RE-AUDIT → DOCUMENT → NEXT TASK

- Proceed through safe dependency-ready tasks without asking after each file.
- Preserve current data and existing product workflows.
- Run focused tests then full relevant suite.
- Inspect diff, secrets and migration safety before each commit.
- Keep an evidence ledger and update status after every gate.
- Stop only for real blockers: missing private repo access, external credentials, production approval, destructive data decision or execution budget.
- Never deploy, alter DNS, rotate production keys or run destructive production migrations without explicit release approval.
- On interruption, record exact commit, files changed, tests, failures, blocker and deterministic next task.

## 14. Current baseline and first backlog

Current repository docs report SAAS CORE v1.3.1, 554 passed / 0 failed / 2,719 assertions, and SAAS CORE audit 90/100 PASS. This is the last recorded local baseline, not a fresh verification by this branch.

- [ ] Re-run current full test suite and saas:launch-check.
- [ ] Audit product registry and correct product/app repository metadata.
- [ ] Design additive Company + Product Tenant migrations and legacy backfill.
- [ ] Audit actual MySQL provisioning grants and restore path.
- [ ] Audit canonical POS Retail repo posretail and Flutter repo.
- [ ] Audit RestO, Bengkel, Laundry and Apotek tenancy/API/Flutter independently.
- [ ] Build Product Tenant provisioning vertical slice.
- [ ] Integrate each POS one at a time.
- [ ] Implement consolidated reports and print/export.
- [ ] Complete external production readiness.

**Status at branch creation:** existing SAAS CORE code is present; product-tenant-per-product target architecture and integration work are not yet implemented or certified.
