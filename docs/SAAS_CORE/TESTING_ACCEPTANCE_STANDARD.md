# 30 — TESTING & ACCEPTANCE STANDARD

## Piramida & perintah

- Unit/business: perhitungan prorasi, billing cycle, license, entitlement, quota, report,
  inventory ledger/transfer, snapshot.
- Feature/Integration: API Core, Product Tenant provisioning, event bus, payment webhook,
  CMS, white-label, API key, laporan PDF/XLSX/CSV/print.
- Isolation: lintas company, lintas product tenant, lintas outlet, media/file, export,
  cache/API key, manipulasi ID.
- Browser/E2E: `tests/Browser/saas-product-qa.js` (3 viewport, PASS untuk Product
  Management); halaman baru belum di-QA visual.
- Perintah: `php artisan test --compact`; per file test; `php -l`; `php artisan view:cache`;
  `node --check public/sw.js`.

## Kriteria acceptance fitur

1. Implementasi fungsional nyata (bukan tombol/angka dummy) + validasi.
2. Backend & DB: migrasi aditif, model/relasi, transaksi, index/unique, audit.
3. Keamanan: auth/RBAC, CSRF/XSS/SQLi/upload, scope backend, signature/replay, tidak ada
   secret bocor, test negatif.
4. Test: positive + negative + isolation + regresi; tidak ada test dinonaktifkan.
5. UI/UX: responsif, loading/empty/error/success, konfirmasi destructive, aset lokal.
6. Dokumentasi/ops: dokumen arsitektur/operasi/runbook diperbarui.

## Bukti aktual

- v2.33.0: 585 passed / 0 failed / 3462 assertions.
- v2.34.0: lihat `TEST_EVIDENCE.md` (test inventory baru ditambahkan).
- Blade/WEB QA: Product Management 3 viewport PASS; halaman SaaS baru feature test.
- BLOCKED: browser QA halaman baru, load test, live payment, MySQL production restore,
  Flutter runtime/device, E2E produk eksternal.
