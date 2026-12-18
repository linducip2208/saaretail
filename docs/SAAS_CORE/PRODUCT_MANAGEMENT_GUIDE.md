# PRODUCT MANAGEMENT & APPLICATION AUDIT GUIDE

## Tujuan
Pusat pengelolaan seluruh produk POS di SAAS CORE tanpa menggabungkan source code aplikasi POS.
Setiap produk tetap memiliki repository, database, tenant, dan siklus rilis sendiri.

## 6 produk terdaftar + 1 repository terkait (koreksi 2026-12-18)
`SAAS CORE` (platform induk, bukan tenant POS), `POS Retail` (`pos-retail`, repo utama
`linducip2208/posretail`), `POS RestO` (`pos-resto`), `POS Bengkel` (`pos-bengkel`),
`POS Laundry` (`pos-laundry`, private), `POS Apotek` (`pos-apotek`), dan `SAARetail`
(`saaretail`, repository terkait `is_related_repository=true`, `related_to_product_id=pos-retail`,
bukan produk tenant POS sampai keputusan final). Masing-masing memiliki `product_code`,
`repository_url`, `repository_visibility`, `framework`, `tech_stack`, `development_status`,
`production_status`, `integration_status`, `flutter_repo_url`, metadata audit, dan field relasi.

## Halaman
- `/saas/products` — Dashboard Produk: KPI, grafik skor per produk & per kategori,
  tabel perbandingan seluruh produk, aktivitas audit terbaru.
- `/saas/products/list` — Daftar Produk: cari/filter/sort/pagination + tambah produk.
- `/saas/products/{product}` — Detail Produk dengan tab Ringkasan, Repository Management,
  Product Version, Integration Status, Audit History.
- `/saas/audits` — Audit History; `/saas/audits/create` — buat audit manual;
  `/saas/audits/{audit}` — detail audit & bukti.

## Repository management (read-only)
- `POST /saas/products/{product}/sync-repository` — membaca metadata repo, commit, release/tag,
  tree, manifest via GitHub API (read-only). Token opsional `GITHUB_TOKEN` (env, tidak
  di-hardcode). Kegagalan 404/private/rate limit disimpan jujur, tanpa data palsu.
- Command: `php artisan saas:products:sync [--product=slug]`.

## Application audit (13 kategori)
Architecture & Code Quality; Database Architecture; Multi-Tenant Isolation; Multi-Outlet
Management; API Compatibility; Flutter Compatibility; Authentication & Authorization;
Security; Transaction & Financial Accuracy; Automated Testing; Browser & Mobile QA;
Production Readiness; SAAS CORE Integration Readiness.

Aturan skor:
- `NOT AUDITED` → skor null (tidak dihitung).
- `PASS` ≥ 80, `WARNING` 60-79, `FAIL` < 60; kategori ber-skor wajib bukti (evidence).
- Overall = rata-rata kategori ber-skor; tanpa kategori ber-skor → `NOT AUDITED`.
- Audit repository otomatis: `POST /saas/products/{product}/run-audit` atau
  `php artisan saas:products:audit [--product=slug] [--local-only]`.
- Audit lokal untuk SAAS CORE/SAARetail memakai bukti file/konfigurasi/test lokal.

## RBAC
- `products.view`: lihat dashboard/daftar/detail/audit history.
- `products.manage`: tambah/ubah produk, sync repo, versi, integrasi.
- `products.audit`: buat audit manual & jalankan audit repository.
Role: superadmin (*), product_manager (view+manage+audit), auditor (view+audit),
viewer (view), administrator/technical_ops (manage implisit view+audit).
Semua aktivitas penting tercatat di `saas_audit_logs`.

## Environment
`GITHUB_TOKEN` (opsional), `GITHUB_API_URL` (default `https://api.github.com`),
`GITHUB_TIMEOUT` (default 20). Jangan pernah menaruh token di source code.
