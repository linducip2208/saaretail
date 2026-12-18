# SAAS CORE Monorepo — Roadmap

Blueprint utama: `MASTER_SAAS_CORE_MONOREPO_BLUEPRINT.md`.
Laporan implementasi: `docs/SAAS_CORE/FINAL_IMPLEMENTATION_REPORT.md`.

- [x] Phase 0 — Audit referensi legacy (read-only; tanpa merge kode/DB legacy).
- [x] Phase 1 — Master blueprint monorepo (37 bagian, boundary 6 apps, DB isolation, provisioning, test, security, deployment).
- [ ] Phase 2 — Fondasi monorepo: skeleton direktori, shared package contracts, composer path repos, CI, DB registry & provisioning engine nyata.
- [ ] Phase 3 — `apps/saas-core`: marketplace, customer dashboard, katalog, plan, subscription, billing, payment adapter, provisioning otomatis, super admin.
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
