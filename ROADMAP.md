# SAAS CORE Monorepo — Roadmap

> **Catatan status v2.59.0 (2026-12-26):** fase di bawah adalah arsip rencana awal monorepo.
> Fitur host (control plane SaaS, POS Retail `/app`, 4 vertikal di `/app/workspace/vertical/*`,
> provisioning produk, event bus, report center, CMS, white-label, billing, dll.) sudah berjalan
> dan teruji di repo `saaretail`. Yang benar-benar belum: aplikasi standalone di `apps/*` (baru
> README + 2 file control-plane) dan integrasi runtime repo POS eksternal.

Blueprint utama: `MASTER_SAAS_CORE_MONOREPO_BLUEPRINT.md`.
Laporan implementasi: `docs/SAAS_CORE/FINAL_IMPLEMENTATION_REPORT.md`.

- [x] Phase 0 — Audit referensi legacy (read-only; tanpa merge kode/DB legacy).
- [x] Phase 1 — Master blueprint monorepo (37 bagian, boundary 6 apps, DB isolation, provisioning, test, security, deployment).
- [~] Phase 2 — Fondasi monorepo (IN PROGRESS): skeleton direktori, 4 shared package class +
  manifest, 8 unit test (36 assertions) lulus, master SQL schema, procedure provisioning,
  skrip backup/restore, CI workflow. Berikutnya: skeleton Laravel 13 per app + path repo.
- [~] Phase 2 fondasi shared POS: `packages/pos-core` (`InventoryLedger` FEFO +
  `SalesEngine` rollback stok/payment + workflow Resto/Bengkel/Laundry/Apotek) teruji unit;
  42 unit test / 168 assertions hijau.
- [~] Phase 3 — `apps/saas-core`: domain control-plane awal (`BillingEngine` idempotent
  webhook + `TenantProvisioner` idempotent/rollback/retry) teruji unit; HTTP Laravel app,
  marketplace UI, auth, admin, queue job & MySQL registry nyata belum.
- [ ] Phase 4 — `apps/pos-retail`: modul lengkap + migration + test.
- [ ] Phase 5 — `apps/pos-resto`: modul lengkap + migration + test.
- [ ] Phase 6 — `apps/pos-bengkel`: modul lengkap + migration + test.
- [ ] Phase 7 — `apps/pos-laundry`: modul lengkap + migration + test.
- [ ] Phase 8 — `apps/pos-apotek`: modul lengkap + migration + test.
- [ ] Phase 9 — Integrasi lintas aplikasi (provisioning, SSO, event, billing lifecycle, isolation).
- [ ] Phase 10 — Reporting & printing engine semua aplikasi.
- [ ] Phase 11 — Security, backup/restore drill, performance, load test, browser QA.
- [ ] Phase 12 — Production readiness, deployment guide, CI hijau, rilis.

Blocker eksternal saat ini: repo `https://github.com/linducip2208/saas-core` 404/tidak ada
(remote target belum bisa dibuat/di-push); infrastruktur MySQL/Redis tersedia lokal tetapi
deployment produksi, payment gateway sandbox/live, domain/TLS belum dikonfigurasi.
- [~] Phase 6 awal: `packages/accounting` JournalLedger double-entry + test; legacy parity matrix di `docs/SAAS_CORE/LEGACY_FEATURE_PARITY.md`.
- [~] Shared engines v2: `audit-engine` AuditTrail, `document-engine` DocumentSequence, `notification-engine` NotificationDispatcher + tests (total unit 51 passed / 233 assertions).
- [~] Shared entitlement engine: `packages/entitlement-engine` EntitlementResolver (limits+addon+feature+lifecycle) + tests; unit suite 52 passed / 242 assertions.
- [~] Shared workflow engine: `packages/workflow-engine` WorkflowEngine generic transitions + history; unit suite 52 passed / 238 assertions.
- [~] Analytics & CMS engines awal: MetricsCalculator + CmsWorkflow + tests (unit 56 passed / 280 assertions).
