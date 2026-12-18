# MASTER EXECUTION PROMPT — SAAS CORE ECOSYSTEM (v2.32.0)

Prompt induk "SAAS CORE — FULL ECOSYSTEM ARCHITECTURE, DEVELOPMENT & FINALIZATION"
(continuous execution, target 100/100, audit → architect → implement → integrate → test →
security audit → repair → re-test → finalize) dieksekusi bertahap. Status aktual dicatat
di `EXECUTION_LEDGER.md`, `FEATURE_COMPLETION_MATRIX.md`, `FINAL_AUDIT.md`, `TEST_EVIDENCE.md`.

## Prinsip yang diterapkan

- Audit dulu, pertahankan fitur existing, aditif, tanpa data dummy, tanpa klaim tanpa bukti.
- External dependency → kontrak + adapter + test mock; tandai BLOCKED.
- Isolasi ketat: Company → Product → Product Tenant (DB sendiri) → Branch/Outlet → User scope
  → Transaction → Report; file `pt/{productTenantSlug}/...` / `t/{companySlug}/...`.
- Server-side authorization; client tidak dipercaya untuk tenant/branch/user scope.
- Git: commit/push `main` hanya setelah full suite hijau.

## Status fase

| Fase | Status | Bukti / Catatan |
|---|---|---|
| 1 Repository Discovery | COMPLETE untuk host `saaretail` + audit repo eksternal yang dapat diakses | `PRODUCT_REGISTRY.md`; `posretail` audit ulang tertunda rate limit; `ciptacms` belum diverifikasi |
| 2 Architecture Audit | COMPLETE | `MASTER_ARCHITECTURE.md`, `SYSTEM_CONTEXT.md` |
| 3 Master Design | COMPLETE | `SAAS_CORE_ISOLATION_STANDARD.md`, `TENANT_ARCHITECTURE.md` |
| 4 SAAS CORE Implementation | COMPLETE untuk modul host (company profile, product registry + 6 rencana, tenant/product tenant, API Core, event bus, reporting, CMS, white-label, API key) | full suite 581 passed / 3394 assertions |
| 5 Product Integration (5 POS) | PARTIAL/BLOCKED | POS Retail legacy aktif; 4 produk lain blueprint + kontrak + isolasi media siap, provisioning BLOCKED migration bundle |
| 6 Reporting Implementation | COMPLETE host (18 platform + 16 company report, PDF/XLSX/CSV/print, scope outlet, multi-currency, completeness/reconciliation) | `FINANCIAL_REPORTING.md`, `REPORT_PRINT_STANDARD.md` |
| 7 Security & Isolation Hardening | COMPLETE untuk kode host yang diaudit | `SECURITY_AUDIT.md`, `ProductMediaIsolationTest`, `CompanyProfileAndApiTest` |
| 8 Automated Testing | PARTIAL | 581 test hijau + browser QA Product Management 3 viewport; browser QA halaman baru, load test, external repo test BLOCKED |
| 9 UI/UX Finalization | PARTIAL | halaman fungsional responsif; login runtime white-label & halaman baru sudah feature test; QA visual halaman baru belum dijalankan |
| 10 Performance & Operations | PARTIAL | `PERFORMANCE_AUDIT.md`, `OPERATIONS_GUIDE.md`; load/APM/MySQL production belum |
| 11 Final Audit | COMPLETE untuk cakupan host (v2.33.0: 585 passed / 3462 assertions) | `FINAL_AUDIT.md`, `FEATURE_COMPLETION_MATRIX.md` |
| 12 Repair Loop | BERJALAN selama ada temuan internal | setiap test gagal diperbaiki + regression test |

## Blocker eksternal (tidak boleh diklaim selesai)

1. Migration bundle aplikasi RestO/Bengkel/Laundry/Apotek belum di-mount → provisioning
   end-to-end & `implementation_score` aplikasi eksternal BLOCKED.
2. Repo `ciptacms` belum diverifikasi; `posretail` belum diaudit ulang (rate limit GitHub);
   `laundrypro` private.
3. Kredensial live payment gateway, restore MySQL produksi, load test konkuren, Flutter
   runtime/device test belum tersedia.
4. Browser QA visual untuk halaman baru (Product Tenant, Report Center, Blueprint, CMS,
   White-Label) belum dijalankan; baru feature test render/aksi.
