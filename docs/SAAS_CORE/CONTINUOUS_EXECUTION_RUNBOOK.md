# SAAS CORE — CONTINUOUS EXECUTION & QUALITY GATES

## Working mode

Continuous execution means completing safe, dependency-ready tasks without pausing for approval after each file. It does not authorize skipping tests, hiding blockers, changing customer data, deploying production or claiming work continues after the execution environment stops.

## Loop

DISCOVER → BASELINE → PLAN → IMPLEMENT → TEST → FIX → RE-AUDIT → DOCUMENT → NEXT TASK

## Per-task checklist

1. Inspect source, tests, migrations, API and consumers.
2. Write acceptance criteria and negative cases.
3. Implement the smallest coherent vertical slice.
4. Run focused tests, static checks and formatting.
5. Fix every regression introduced by the change.
6. Run the relevant full suite.
7. Review diff for secrets, unsafe queries, tenant leaks and migration risk.
8. Update API/architecture/runbook docs.
9. Save test output, screenshots, sample PDFs and reconciliation evidence.
10. Mark PASS only when evidence exists.

## Quality gate status

- PASS: acceptance criteria and evidence verified.
- FAIL: test or acceptance criteria failed.
- NOT AUDITED: not tested or no evidence.
- BLOCKED: external dependency or authorization unavailable.

## Stop conditions

Stop only for missing private repo access, external credentials/provider sandbox, production release approval, destructive customer-data migration decision, external outage, or execution budget termination. Record exact blocker, commit, changed files, tests run, failures and deterministic next action.

## Prohibited shortcuts

- Do not merge the five POS codebases into one application.
- Do not use the current single-company-tenant/multi-product DB model as final without converting it to Company → Product Tenant per product.
- Do not use direct live database cross-joins across POS apps.
- Do not trust client tenant IDs, database names or outlet IDs.
- Do not fail open on subscriptions, entitlements, signatures or tenant isolation.
- Do not delete legacy tenant data or rewrite IDs without a rehearsed backfill/rollback.
- Do not deploy, change DNS or enable live payment secrets without release approval.
- Do not delete tests to obtain a green CI.

## Gates

- [ ] G0 current repo and five product repo audit
- [ ] G1 company registry + product tenant model + legacy backfill
- [ ] G2 database-per-product-tenant provisioning and isolation
- [ ] G3 product subscriptions, billing, payment verification and licensing
- [ ] G4 five product adapters + Flutter/API compatibility
- [ ] G5 signed events and consolidated BI/accounting
- [ ] G6 reports, PDF, XLSX, CSV and print QA
- [ ] G7 security, performance, backup/restore and production readiness

Every gate records branch/commit, owner, tests, evidence location, known gaps and release status.
