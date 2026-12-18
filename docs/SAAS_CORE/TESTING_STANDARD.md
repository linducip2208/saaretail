# TESTING STANDARD & EVIDENCE â€” SAAS CORE v2.32.0

## Perintah

- Full suite: `php artisan test --compact`.
- Test baru v2.32.0: `php artisan test --compact tests/Feature/Saas/ProductMediaIsolationTest.php tests/Feature/Saas/CompanyProfileAndApiTest.php`.
- Static: `php -l` semua file baru/berubah; `php artisan view:cache`; `node --check public/sw.js`.

## Hasil terbaru (nyata)

| Suite | Hasil |
|---|---|
| ProductMediaIsolationTest (3) + CompanyProfileAndApiTest (3) + LocationHistoryAndRbacTest (3) + white-label runtime (1) | **6 passed / 0 failed / 126 assertions** |
| Full regression suite | **585 passed / 0 failed / 3462 assertions** |

Tidak ada test dinonaktifkan/dilewati. Detail per skenario: `TEST_EVIDENCE.md`,
`EXECUTION_LEDGER.md`.

## Cakupan wajib

- Unit/business: entitlement, proration, billing cycle, license, quota, report math.
- Integration: API Core, Product Tenant provisioning, event bus, payment webhook, CMS,
  white-label, API key.
- Isolation: company DB/product tenant DB, files/media `pt/{slug}` & `t/{slug}`, report outlet
  scope, cross-company 404/403, API key tenant mismatch, formula injection CSV/leads.
- Financial: konsolidasi multi-produk/currency, completeness/INCOMPLETE bukan nol,
  reconciliation, PDF/XLSX/CSV konsisten.
- Browser/E2E: QA Product Management 3 viewport sudah PASS (lihat `../BROWSER_QA_REPORT.md`);
  halaman baru (Product Tenant, Report Center, Blueprint, CMS, White-Label) baru feature test.

## Gap / BLOCKED

- E2E browser untuk halaman baru, load/concurrency test, MySQL production restore, live
  payment sandbox, Flutter runtime/device test, dan provisioning end-to-end produk eksternal
  belum dapat dijalankan di host ini. Tidak diklaim lulus.

