# FEATURE COMPLETION MATRIX & SCORING — SAAS CORE v2.36.0

> **Catatan pembaruan v2.59.0 (2026-12-26):** tabel skor di bawah adalah baseline audit v2.36.0.
> Fitur yang selesai setelah baseline ini sudah tersedia dan teruji: grace period lisensi (v2.52),
> rekonsiliasi bank manual + SEO audit CMS + monitoring antrian (v2.52), prepaid wallet + auto-pay (v2.53),
> booking servis online + notifikasi pelanggan vertikal (v2.54), reservasi RestO + reseller multi-tier &
> auto payout (v2.55), harga per outlet (v2.56), QR lokal + email/push pelanggan + CSP nonce (v2.57),
> QR Bengkel/Laundry + push token + sinkron kurs API + laporan lintas kurs (v2.58), CSP strict penuh +
> Web Push VAPID + event alert plan (v2.59). Skor historis tidak diubah; bukti terbaru ada di
> `CHANGELOG.md`, `TEST_EVIDENCE.md`, dan `docs/TODO.md`. Blocker eksternal (repo POS eksternal,
> live sandbox, MySQL prod/PITR, device/Flutter, pentest/load staging) tetap terbuka.

Metode: skor berbasis bukti (implementasi + test + keamanan + dokumentasi). Bobot: functional
25, backend/DB 20, security/isolation 20, automated test 15, UI/UX 10, docs/ops 10.
Tidak ada skor 100 untuk fitur yang belum terverifikasi eksternal. Target 100/100.

## A. Ringkasan skor per aplikasi/platform

| Aplikasi/Platform | Actual | Status | Bukti utama |
|---|---:|---|---|
| SAAS CORE (host) | 92 | PARTIAL (external blockers) | 595 test hijau; Plan per aplikasi+cabang (schedule, quota/overage, laporan plan), Report Center Engine, inventory ledger/transfer, 37 dokumen arsitektur, MySQL 8.4 migration central+tenant + backup terverifikasi; integrasi eksternal/load/browser QA/queue worker/restore import MySQL masih BLOCKED |
| POS Retail | 74 | PARTIAL/BLOCKED verify | legacy Product Tenant + aplikasi host + test retail + event otomatis host; repo `posretail` fresh audit 66/100 WARNING (isolasi/integrasi SAAS CORE belum ada) |
| POS RestO | 35 | BLOCKED verify eksternal | blueprint 100/100 kontrak + adapter/migration bundle host + provisioning async MySQL lokal + event otomatis; repo eksternal audit 66/100 WARNING |
| POS Bengkel | 35 | BLOCKED verify eksternal | blueprint + adapter/bundle host + event otomatis `workshop.service.invoiced`; repo eksternal audit 69/100 WARNING |
| POS Laundry | 28 | BLOCKED verify eksternal | blueprint + adapter/bundle host + event otomatis; repo private NOT AUDITED |
| POS Apotek | 35 | BLOCKED | blueprint + adapter/bundle host + event otomatis; repo eksternal fresh audit **35/100 FAIL** (tree GitHub 0 file) |

## B. Scoring 30 fitur wajib

| # | Fitur | Target | Actual | Status | Implementasi | Bukti test | Limitasi / remaining | Evidence |
|---:|---|---:|---:|---|---|---|---|---|
| 1 | SAAS CORE | 100 | 92 | PARTIAL | platform inti, registry, tenant, billing, event, report engine, inventory ledger/transfer, plan per aplikasi+cabang (schedule/quota/overage), CMS, white-label runtime, lokasi/histori, RBAC industri, API, 37 dokumen arsitektur, MySQL migration applied | 595 passed / 3770 assertions | integration eksternal, load, MySQL worker/test suite/restore import, browser QA baru | `TEST_EVIDENCE.md`, `FINAL_AUDIT.md` |
| 2 | Company Management | 100 | 90 | COMPLETE host | profil legal/tax/bisnis/alamat/kontak/billing/timezone, admin + workspace, audit | `CompanyProfileAndApiTest` | dokumen legal upload/verifikasi belum | `TENANT_ARCHITECTURE.md` |
| 3 | Product Management | 100 | 92 | COMPLETE host | CRUD registry, versi, status, repo sync read-only, integrasi, 13 produk (6 rencana), blueprint, audit 13 kategori | `ProductManagementAuditTest`, `ProductBlueprintTest` | audit repo eksternal penuh belum | `PRODUCT_REGISTRY.md` |
| 4 | Tenant Management | 100 | 88 | COMPLETE host | lifecycle, provisioning async, suspend/reactivate/archive/deletion request, retry, UI/API | `TenantLifecycleTest`, `ProductTenantTest` | hapus fisik terkendali belum; MySQL prod belum | `TENANT_ARCHITECTURE.md` |
| 5 | Application Management | 100 | 82 | PARTIAL | Product Tenant DB terisolasi, health, suspend/reactivate, adapter registry, UI/API | `ProductTenantTest`, `ProductMediaIsolationTest` | 4 app eksternal BLOCKED migration bundle | `PRODUCT_TENANT_ARCHITECTURE.md` |
| 6 | Subscription | 100 | 93 | COMPLETE host | plan/trial/cycle/prorasi/scheduled/recurring/dunning/addon/checkout + subscriber per aplikasi (product_plans, branch seat, quote, downgrade guard, recurring per aplikasi) | `CommercialOpsTest`, `AdvancedPlatformTest`, `TenantPlanBillingTest` | metered overage/prepaid wallet, bundle/reseller plan, live payment eksternal BLOCKED | `TENANT_PLAN_AND_BRANCH_BILLING.md` |
| 7 | License | 100 | 84 | COMPLETE host | issue/renew/suspend/revoke/device/token HMAC pendek/validate | `CorePlatformTest` | grace period offline belum | `SUBSCRIPTION_BILLING.md` |
| 8 | Billing | 100 | 88 | PARTIAL | invoice, coupon, tax, refund, credit note, PDF, CSV, recurring | `CommercialOpsTest`, `AdvancedPlatformTest` | rekonsiliasi bank & laporan pajak detail belum | `SUBSCRIPTION_BILLING.md` |
| 9 | Payment | 100 | 82 | PARTIAL | adapter HMAC generic + Midtrans, currency, replay/duplicate, notifications | `EventReportingTest` | sandbox/live BLOCKED; provider lain belum | `PAYMENT_ADAPTERS.md` |
| 10 | User Management | 100 | 85 | PARTIAL | identitas pusat, register/verify/login/reset/MFA/invite/membership, API users | `CentralSecurityTest`, `CommercialOpsTest`, `CompanyProfileAndApiTest` | UI riwayat login tenant belum | `RBAC_PERMISSION_MATRIX.md` |
| 11 | RBAC | 100 | 90 | COMPLETE host | role/permission platform + tenant + outlet scope + middleware; 11 template role industri terpetakan ke permission tenant; matrix/doc/UI/API | `CommercialOpsTest`, `CompanyProfileAndApiTest`, `LocationHistoryAndRbacTest` | pemetaan endpoint app eksternal menunggu repo | `RBAC_PERMISSION_MATRIX.md` |
| 12 | Branch Management | 100 | 88 | COMPLETE host | outlet CRUD/add, product mapping, alamat/lokasi/timezone, scope laporan | `CompanyProfileAndApiTest`, `CorePlatformTest` | edit/hapus cabang UI existing belum lengkap diaudit | `TENANT_ARCHITECTURE.md` |
| 13 | Location Management | 100 | 88 | COMPLETE host | provinsi/kota/kecamatan/kodepos/timezone/catatan lokasi di company & outlet; gudang/work area per outlet (DB/UI/API); snapshot alamat historis order/PO/invoice | `CompanyProfileAndApiTest`, `LocationHistoryAndRbacTest` | integrasi lokasi fisik app eksternal belum | `SAAS_CORE_ISOLATION_STANDARD.md` |
| 14 | Integration API | 100 | 88 | COMPLETE host | API Core v1 endpoints + API key integration + errors + throttle + OpenAPI/ref | `EventReportingTest`, `CompanyProfileAndApiTest`, `CorePlatformTest` | product registration eksternal/live sync repo belum | `API_CONTRACT.md` |
| 15 | Event Bus | 100 | 92 | COMPLETE host | inbox/outbox, HMAC, idempotent, retry backoff, DLQ, replay, audit, scheduler, domain events | `EventReportingTest`, `ProductBlueprintTest` | rotasi secret per-produk belum; live webhook BLOCKED | `EVENT_BUS.md` |
| 16 | Dashboard | 100 | 85 | COMPLETE host | platform dashboard, product dashboard, workspace company, API health | feature test render/aksi; browser QA product | QA visual halaman baru belum | `TESTING_STANDARD.md` |
| 17 | Financial Reporting | 100 | 88 | COMPLETE host | consolidated multi-product/currency/completeness/reconciliation, 16 report company + 18 platform | `EventReportingTest`, `CompanyProfileAndApiTest` | bank reconciliation & konversi kurs belum | `FINANCIAL_REPORTING.md` |
| 18 | Report Center | 100 | 93 | COMPLETE host | single data source, katalog `report_definitions` per scope, 46 laporan available (18 platform/16 company/12 inventory) + 30 produk planned, filter/outlet scope, export async CSV/XLSX/PDF, scheduler, run/audit history | `ReportEngineTest`, `EventReportingTest`, `CompanyProfileAndApiTest` | adapter 30 laporan produk eksternal butuh repo; export dataset jutaan baris/bank recon belum | `COMPLETE_REPORTING_CATALOG_AND_PRINT_BLUEPRINT.md` |
| 19 | Print & Export | 100 | 91 | COMPLETE host | HTML/PDF DomPDF/XLSX/CSV/print, branding, totals, formula-injection guard, async export progress + expiry 24 jam + authorized download | `EventReportingTest`, `WhiteLabelPlatformTest`, `CompanyProfileAndApiTest`, `ReportEngineTest` | page number PDF explicit, chunk query jutaan baris, load test belum | `REPORT_PRINT_EXPORT_STANDARD.md` |
| 20 | CMS | 100 | 90 | COMPLETE host | pages/posts/categories/banners/FAQ/testimonial/menu/media/settings/leads/export + public API + XSS sanitize | `CmsPlatformTest` | browser QA visual baru belum | `CMS_GUIDE.md` |
| 21 | White-Label | 100 | 92 | COMPLETE host | reseller/tenant branding, custom domain TXT verify + host routing tenant, well-known, login runtime brand, BrandService chrome/API, PDF/email, public API | `WhiteLabelPlatformTest` | login page produk eksternal relay via host; browser QA visual belum | `WHITE_LABEL_STANDARD.md` |
| 22 | Security | 100 | 88 | PARTIAL | authz, CSRF, XSS, upload allowlist, signature, replay, hash/encrypt, audit, rate limit, white-label host verified-only | `SECURITY_AUDIT.md` + test keamanan | pentest eksternal/dependency scan belum | `SECURITY_AUDIT.md` |
| 23 | Data Isolation | 100 | 92 | COMPLETE host | DB product tenant, file `pt/`/`t/`, media guard, outlet report scope, cross-company, API key | `ProductTenantTest`, `ProductMediaIsolationTest`, `CompanyProfileAndApiTest` | external app e2e/queue context product tenant belum | `SAAS_CORE_ISOLATION_STANDARD.md` |
| 24 | Backup & Recovery | 100 | 78 | PARTIAL | backup/restore tenant SQLite+encrypted, pre-backup migrate, admin panel | `AdvancedPlatformTest` | restore MySQL produksi/off-site/RPO-RTO belum | `BACKUP_DISASTER_RECOVERY.md` |
| 25 | Performance | 100 | 70 | PARTIAL | index, pagination, queue, connection cleanup, streaming CSV, lock | static review + suite | load test/APM/profiling/async export belum | `PERFORMANCE_AUDIT.md` |
| 26 | POS Retail | 100 | 74 | PARTIAL/BLOCKED verify | legacy Product Tenant, app host, event otomatis host (sale/payment/refund/expense/PO), accounting, media isolation, API Core | suite retail + `ProductEventConnectivityTest` + `ProductMediaIsolationTest` | repo eksternal `posretail` audit fresh 66 WARNING (isolasi/integrasi SAAS CORE belum ada) | `POS_RETAIL_INTEGRATION.md` |
| 27 | POS RestO | 100 | 35 | BLOCKED verify eksternal | blueprint kontrak 100/100, adapter + migration bundle host, provisioning async MySQL lokal, event otomatis `resto.order.completed` | `ProductBlueprintTest`, `VerticalApiTest`, `VerticalWorkspaceUiTest` | repo eksternal audit fresh 66 WARNING; `implementation_score` 0/100 | `POS_RESTO_INTEGRATION.md` |
| 28 | POS Bengkel | 100 | 35 | BLOCKED verify eksternal | blueprint kontrak, adapter + migration bundle host, event otomatis `workshop.service.invoiced` (+COGS sparepart) | `ProductBlueprintTest`, `VerticalApiTest`, `ProductMediaIsolationTest` | repo eksternal audit fresh 69 WARNING; `implementation_score` 0/100 | `POS_BENGKEL_INTEGRATION.md` |
| 29 | POS Laundry | 100 | 28 | BLOCKED verify eksternal | blueprint kontrak, adapter + migration bundle host, event otomatis `laundry.order.completed` | `ProductBlueprintTest`, `VerticalApiTest`, `ProductMediaIsolationTest` | repo private NOT AUDITED; `implementation_score` 0/100 | `POS_LAUNDRY_INTEGRATION.md` |
| 30 | POS Apotek | 100 | 35 | BLOCKED | blueprint kontrak, adapter + migration bundle host, event otomatis `pharmacy.sale.dispensed` (+COGS FEFO) | `ProductBlueprintTest`, `VerticalApiTest`, `ProductMediaIsolationTest` | repo eksternal audit fresh **35 FAIL** (tree GitHub 0 file); `implementation_score` 0/100 | `POS_APOTEK_INTEGRATION.md` |
| 31 | Inventory & Stock Transfer | 100 | 88 | COMPLETE host | ledger `stock_balances`/`stock_movements` per outlet-gudang-produk-varian-batch, FEFO, expired, `InventoryService`, transfer workflow 6 tahap + selisih, 12 laporan inventory, API Core `/inventory/*`, rekonsiliasi ledger | `InventoryArchitectureTest`, `ReportEngineTest` | UI transfer/approval detail, opname workflow lengkap, load test belum; adapter app eksternal BLOCKED | `INVENTORY_STOCK_ARCHITECTURE.md`, `CENTRAL_WAREHOUSE_AND_STOCK_TRANSFER.md` |
| 32 | Plan per Aplikasi & Cabang | 100 | 90 | COMPLETE host | `product_plans` 15 default + quota/overage fields, `product_subscriptions`, `product_branch_seats`, `product_invoice_items`, `tenant_usage_records`; quote/prorasi, subscribe, branch seat, sync outlet, downgrade guard, cancel, recurring/grace lifecycle, scheduled plan change + command, quotaSummary + overage estimate, laporan platform `plan_adoption`/`plan_quota_pressure`/`mrr_by_plan`, entitlement per aplikasi+cabang, middleware BRANCH_NOT_ENTITLED, API Core + UI, MySQL applied | `TenantPlanBillingTest` (5 test / 178 assertions); MySQL 8.4 migrate central 24 migration + tenant 107 tabel | metered billing/prepaid wallet otomatis, event alert plan, bundle/reseller hierarchy, MySQL test suite/worker, restore import | `TENANT_PLAN_AND_BRANCH_BILLING.md` |

## C. Status lama (v1.0–v2.31.0)

Seluruh modul v1.0–v1.3 (identity, RBAC/MFA, product registry, entitlement, subscription,
billing, notification, support, reseller, CMS, backup, monitoring, Product Management &
Audit Dashboard), v2.30.0 (Product Tenant, event bus, consolidated reporting, Report Center,
payment adapter, company API key/webhook), dan v2.31.0 (blueprint 5 POS, CMS besar,
white-label + custom domain) tercatat COMPLETE dengan bukti test di `EXECUTION_LEDGER.md`.

## D. Bukti regression terbaru (v2.36.0)

- Full suite: **595 passed / 0 failed / 3770 assertions**.
- Test v2.36.0: `TenantPlanBillingTest` bertambah 1 test (total 5 test / 178 assertions):
  scheduled plan change API/web/`saas:billing-cycle`, quota soft/hard/ok + estimasi overage,
  laporan platform plan, katalog API, jadwal web + batal.
- MySQL: migration `000013` diterapkan (24 migration central), seed 15 plan + 79 report
  definitions; `saas:launch-check` cek pending migration central & tenant DB; backup
  `.sql.gz.enc` diverifikasi decrypt+gunzip 107 tabel termasuk `stock_balances`.
- Tidak ada test dinonaktifkan/dilewati.

## D1. Bukti regression sebelumnya (v2.35.0)

- Full suite: **594 passed / 0 failed / 3718 assertions**.
- Test baru v2.35.0: `TenantPlanBillingTest` (4 test / 129 assertions).
- Cakupan: katalog plan per aplikasi + admin CRUD; quote harga beda per aplikasi + outlet
  tambahan + prorasi; subscribe 2 aplikasi = 2 subscription + invoice line item; branch
  seat add/remove/rebalance/sync; isolasi tenant/role/branch API; alur web workspace;
  downgrade guard; upgrade+trial+recurring lifecycle via `saas:billing-cycle`.
- MySQL: 12 migration central + 6 migration tenant baru diterapkan pada MySQL 8.4.9
  (`saas:migrate-central`, `saas:tenant-migrate`); gap lanjutan di `TODO.md`.
- Tidak ada test dinonaktifkan/dilewati.

## D1. Bukti regression sebelumnya (v2.34.0)

- Full suite: **590 passed / 0 failed / 3589 assertions**.
- Test baru v2.34.0: `ReportEngineTest` (3) + `InventoryArchitectureTest` (2) → 5 test / 115
  assertions; regresi `EventReportingTest` 6 test / 132 assertions.
- Cakupan: katalog 46 laporan available + 30 planned, API Core `/reports/catalog`, `report_runs`
  + audit, export async CSV/XLSX/PDF + download berotorisasi + cross-company 404, scheduler
  command, 12 laporan inventory, ledger FEFO/batch + rekonsiliasi qty/nilai, transfer workflow.
- Tidak ada test dinonaktifkan/dilewati.

## D1. Bukti regression sebelumnya (v2.33.0)

- Full suite: **585 passed / 0 failed / 3462 assertions**.
- Test baru v2.33.0: `LocationHistoryAndRbacTest` (3) + method white-label runtime di
  `WhiteLabelPlatformTest` (1) — total 6 test dijalankan bersama file WhiteLabel (148 assertions).
- Riwayat v2.32.0: 581 passed / 3394 assertions; test media + company/API 6 test / 126 assertions.
- Tidak ada test dinonaktifkan/dilewati.
