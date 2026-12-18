# FINAL AUDIT — SAAS CORE v2.36.0 (2026-12-19)

> Update v2.36.0 (Plan Governance + MySQL hardening parsial):
> scheduled plan change per aplikasi (API/web/`saas:billing-cycle`), quota & estimasi
> overage (`000013` fields, `quotaSummary`, API `/{product}/usage`), laporan platform
> `plan_adoption`/`plan_quota_pressure`/`mrr_by_plan`, `saas:launch-check` cek semua
> migration central + tenant DB schema, backup terenkripsi baru terverifikasi decrypt+gunzip
> 107 tabel termasuk `stock_balances`; MySQL 24 migration central + 15 plan + 79 report defs.
> Full suite **595 passed / 0 failed / 3770 assertions**. Sisa gap tetap di `TODO.md`
> (queue worker/scheduler, test/CI MySQL, grant provisioner via root, procedure charset,
> cleanup tabel legacy central, restore import nyata/PITR, env produksi, metered billing/
> prepaid wallet, event alert plan, bundle/reseller hierarchy, external POS blockers).

> Update v2.35.0 (Plan per Aplikasi/Cabang + MySQL 8.4):
> implementasi `TenantPlanService` + 5 tabel central MySQL-compatible (`product_plans`,
> `product_subscriptions`, `product_branch_seats`, `product_invoice_items`,
> `tenant_usage_records`), katalog 15 plan (5 aplikasi × 3 paket), quote/prorasi,
> subscribe 2 aplikasi = 2 subscription, branch seat per aplikasi (outlet tambahan
> berbayar), downgrade guard, cancel, recurring/grace/expired via `saas:billing-cycle`,
> EntitlementService per aplikasi+cabang, middleware `BRANCH_NOT_ENTITLED`, API Core
> `/product-plans` & `/subscription/products*`, UI `/app/workspace/plans` +
> `/saas/product-plans`; full suite **594 passed / 0 failed / 3718 assertions** (4 test baru /
> 129 assertions di `TenantPlanBillingTest`).
> MySQL 8.4.9: 12 migration central pending diterapkan, 6 migration tenant baru diterapkan
> ke `toko_demo` & `asap_uji` dengan pre-backup `.sql.gz.enc`, seed 15 product plan + 76
> report definitions. Gap MySQL tersisa (queue worker/scheduler, test suite MySQL,
> hardening grant provisioner, procedure charset, pembersihan tabel legacy central,
> restore drill, env produksi, launch-check) dicatat di `docs/TODO.md`.
> BLOCKED tetap: provisioning POS eksternal, audit repo eksternal, browser QA visual,
> load test/APM, restore MySQL produksi/off-site teruji, live payment, Flutter device.

> Update v2.34.0 (Report Center Engine + Inventory Ledger):
> **590 passed / 0 failed / 3589 assertions**; 5 test baru (`ReportEngineTest` 3 +
> `InventoryArchitectureTest` 2). 36 dokumen arsitektur-first + addendum
> `COMPLETE_REPORTING_CATALOG_AND_PRINT_BLUEPRINT.md`; Report Catalog (`report_definitions`
> unik scope+report_key, 46 laporan available + 30 produk planned), Report Engine dengan
> `report_runs`/audit, export async CSV/XLSX/PDF (`ExportReportJob`, private storage, expiry
> 24 jam, download berotorisasi), scheduler `saas:reports:run-scheduled`, 12 laporan
> inventory tenant dari ledger + rekonsiliasi; inventory `stock_balances` per outlet/gudang/
> batch/expired, `InventoryService` FEFO, `StockTransferService` workflow 6 tahap, API Core
> `/inventory/balances` & `/inventory/transfers`. BLOCKED tetap: aplikasi POS eksternal
> (migration bundle belum di-mount), audit repo eksternal, browser QA visual halaman baru,
> load test/APM, export async dataset jutaan baris, restore MySQL produksi/off-site, live
> payment sandbox, Flutter runtime/device test. Rencana besar plan-ke-tenant ditambahkan
> sebagai TODO ide (belum diimplementasikan).

> Update v2.33.0 (White-Label Runtime, Lokasi/Histori, RBAC Industri):
> **585 passed / 0 failed / 3462 assertions**; 4 test baru/tambahan (lokasi/histori/RBAC 3 +
> white-label runtime 1). BrandService & login page memakai branding tenant/reseller; host
> custom domain terverifikasi me-resolve tenant + DB; gudang/area kerja + API `/warehouses`;
> snapshot alamat/identitas historis pada order, purchase order, invoice langganan; 11 role
> industri tenant + permission mapping otomatis saat provisioning, command seed, admin
> `/saas/rbac`, API `/rbac/roles`. BLOCKED tetap: aplikasi POS eksternal (migration bundle
> belum di-mount), audit ulang `posretail`/`ciptacms`/`laundrypro` private, browser QA
> visual halaman baru, load test/APM, export async, restore MySQL produksi/off-site, live
> payment sandbox, Flutter runtime/device test.
>
> Update v2.32.0 (Isolasi Media, Company Profile, Branch Scope, API Core Lanjutan):
> **581 passed / 0 failed / 3394 assertions**; 6 test baru (ProductMediaIsolationTest 3 +
> CompanyProfileAndApiTest 3, 126 assertions). Foto/data produk per Product Tenant:
> `pt/{productTenantSlug}/...` vs `t/{companySlug}/...`, path tenant/produk lain ditolak/
> tidak ditampilkan, command isolasi media legacy; company profile + alamat cabang lengkap;
> laporan company dibatasi outlet user (403 di luar scope) + 6 laporan tambahan; API Core
> subscription/branches/users/financial summary/report metadata + API key integration
> (hash SHA-256, revoked, tenant mismatch); 6 aplikasi rencana terdaftar draft di registry.
> Scoring 30 fitur ada di `FEATURE_COMPLETION_MATRIX.md` (aktual, bukan semua 100).
> BLOCKED tetap: provisioning aplikasi POS eksternal (migration bundle belum di-mount),
> audit ulang `posretail`/verifikasi `ciptacms`/`laundrypro` private, live payment, MySQL
> production restore, load test, browser QA visual halaman baru.
>
> Update v2.31.0 (Product Blueprints, CMS besar, White-Label): lihat bagian 4e di bawah.
> Ringkasan: **575 passed / 0 failed / 3238 assertions**; 9 test baru (Blueprint/CMS/
> White-Label). Blueprint 5 produk platform_score 100/100 (kontrak); implementation_score
> tetap 0/100 sampai fitur aplikasi repo eksternal diverifikasi dengan bukti. CMS besar dan
> White-Label + custom domain COMPLETE.
>
> Update v2.30.0 (Multi-Product Platform): lihat bagian 4d di bawah. Ringkasan status:
> **566 passed / 0 failed / 2882 assertions**; 12 test baru (Product Tenant + Event/Report/
> Payment). Status jujur: Product Tenant, event bus, consolidated reporting + Report Center,
> payment adapter, company API key/webhook COMPLETE; integrasi 5 POS eksternal belum penuh
> (POS Retail legacy aktif; POS RestO/Bengkel/Laundry/Apotek BLOCKED menunggu migration
> bundle repo di-mount). Tidak ada klaim integrasi tanpa bukti repo-level.

## 1. Ringkasan eksekusi

Repo `linducip2208/saaretail` (Laravel 13, v2.24.0) diaudit, dievolusi, dan diuji tanpa
rewrite. Baseline 504 test hijau dipertahankan; ditambahkan Product Registry, entitlement
produk, branch mapping, license/device, lifecycle state machine, Tenant Dashboard,
API Core, hardening header/tenant/product, dokumentasi `docs/SAAS_CORE`, dan 16 test baru
(`CorePlatformTest`).

## 2. Yang diimplementasikan sesi ini

### Kode & database
- Migrasi central `2026_12_18_000001_create_saas_core_platform_tables.php`:
  `saas_products`, `saas_product_versions`, `tenant_product_entitlements`,
  `product_licenses`, `license_devices`; kolom `tenants.archived_at/deletion_requested_at/metadata`;
  `plans.price_quarterly/max_products/grace_days`.
- Migrasi tenant `2026_12_18_000001_create_outlet_products_table.php`.
- Model: `Product`, `ProductVersion`, `TenantProductEntitlement`, `ProductLicense`,
  `LicenseDevice`; update `Tenant`, `Plan`.
- Service: `ProductRegistryService`, `TenantLifecycleService`, `ProductLicenseService`;
  perluasan `EntitlementService` (`hasProduct`, `productLimit`), `TenantProvisioner`
  (langkah entitlement + mapping cabang).
- Middleware: `EnsureCoreTenant`, `EnsureProductEntitlement`; perubahan `ResolveTenant`,
  `EnsureTenantSession`, `RedirectAdminToTillora`.
- Controller: `Saas\ProductController`, `Saas\LicenseController`, update `Saas\TenantController`,
  `Saas\PublicController`, `TenantWorkspaceController`, `Api\Core\CoreApiController`.
- Route: `routes/core.php`, tambahan `routes/saas.php`, `/app/workspace` di `routes/web.php`.
- View: `saas/products`, `saas/licenses`, update `saas/layout`, `saas/tenant-show`,
  `app/pages/workspace`, tautan nav Tillora.
- Seeder `SaasSeeder` (produk default, harga kuartalan, max_products); `config/saas.php`
  (versi core, default max_products).
- Versi aplikasi `2.25.0` + `CHANGELOG.md`.

### Dokumentasi
Seluruh dokumen di `docs/SAAS_CORE/` (baseline, inventory, debt, risk, arsitektur lengkap,
runbook DR/backup, manual admin/tenant, guide integrasi/API/auth/billing/subscription/license/
security/backup/deployment/troubleshooting/migration/release, OpenAPI, final audit).

## 3. Bukti pengujian

- Baseline sebelum perubahan: **504 passed / 0 failed / 2157 assertions**.
- Test baru `CorePlatformTest`: **16 passed / 113 assertions**.
- Test SaaS existing: **76 passed**.
- Test v1.1 `CommercialOpsTest`: 13 passed / 162 assertions.
- Test v1.2 `AdvancedPlatformTest`: 10 passed / 83 assertions.
- Test v1.3 `ProductManagementAuditTest`: 11 passed / 177 assertions.
- Full suite v1.3.1: **554 passed / 0 failed / 2719 assertions** (410.541 ms).
- Koreksi repository POS Retail → `posretail`, SAARetail sebagai repository terkait
  (`docs/REPOSITORY_CORRECTION_POS_RETAIL_AUDIT.md`, TODO di `docs/TODO.md`).
- Audit repository nyata: POS RestO 66/100 WARNING, POS Bengkel 69/100 WARNING,
  POS Apotek 66/100 WARNING, SAAS CORE 90/100 PASS, SAARetail 89/100 PASS; POS Retail &
  POS Laundry NOT AUDITED (rate limit/private) tanpa skor palsu.
- `php artisan view:cache` sukses; `node --check public/sw.js` sukses; `php -l` file baru sukses.

## 4b. Tambahan v1.1 (lanjutan "lanjutkan semua")

- Billing: kupon/pajak/refund/credit note/PDF/export/idempoten; `BillingService`.
- Subscription: `SubscriptionService` (prorasi, cancel, lifecycle), command `saas:billing-cycle`,
  `SubscriptionRequest` approve/reject.
- Notifikasi: `NotificationService` (in-app/email/webhook/WA/push adapter, rate limit, preferensi).
- Support Center: `SupportController`, `TenantSupportController`, KB, lampiran privat.
- Reseller: `ResellerController`, `ResellerDashboardController`, `ResellerService`, branding publik.
- Admin RBAC/MFA: `EnsureSaasPermission`, `EnsureReseller`, `StaffController`, `MfaController`,
  `SaasSeeder` role+permission, `login_histories`.
- Kuota API: `EnforceApiQuota`, `plans.api_quota_monthly`.
- Pre-backup migrasi tenant + dashboard monitoring/metrik.
- Migrasi central `2026_12_18_000002_saas_core_commercial_ops_tables.php`.
- Test `CommercialOpsTest` (13 test, 162 assertions).

## 4c. Tambahan v1.2 (eksekusi kontinu lanjutan)

- Auto-recurring invoice + dunning + scheduled plan change + marketplace checkout
  (`SubscriptionService`, `ProcessBillingCycle`).
- Add-on (`PlanAddon`, `TenantAddon`, integrasi `EntitlementService`).
- Template notifikasi + retry worker (`NotificationService`, `RetryNotifications`).
- Backup admin (`BackupController`, `/saas/backups`).
- CMS & leads central (`CmsController`, `/saas/cms`, API publik CMS/leads).
- Monitoring (`MonitorSystem`, `saas:monitor`).
- Migrasi central `2026_12_18_000003_saas_core_recurring_addons_cms_tables.php`.
- Test `AdvancedPlatformTest` (10 test, 83 assertions).

## 4d. Tambahan v2.30.0 — Multi-Product Platform

- **Product Tenant** (`2026_12_18_000006_create_product_tenants_tables.php`):
  `product_tenants`, provisioning jobs/logs, migration statuses; `ProductTenantProvisioner`,
  `ProductTenantDatabaseManager`, `ProductAdapterRegistry`, `ProductTenantContext`,
  `ProvisionProductTenantJob`, command `saas:product-tenants:backfill`.
  Satu Company + satu Produk = database terisolasi; POS Retail legacy didaftarkan sebagai
  `legacy_shared_company_db`; adapter produk tidak tersedia gagal aman tanpa skema palsu.
  Admin `/saas/product-tenants`, workspace company, API Core `GET/POST product-tenants`.
- **Event bus** (`2026_12_18_000007_events_financial_reports_integration.php`):
  `event_inbox` (idempoten), `event_outbox` (webhook company HMAC-SHA256, retry backoff,
  dead-letter, replay), `company_webhooks`, `company_api_keys`, `payment_webhook_events`,
  `financial_entries`, `financial_source_status`; `EventBusService`, command
  `saas:events:process` (scheduler tiap menit), endpoint `POST /api/core/v1/events`.
- **Consolidated reporting + Report Center**: `FinancialReportService` (multi-currency,
  completeness/INCOMPLETE bukan nol, reconciliation), `ReportCenterService` (18 laporan
  platform + 10 laporan company, HTML/PDF/XLSX/CSV/print, proteksi formula injection CSV).
- **Payment adapter**: `PaymentProviderAdapter`, `ManualPaymentAdapter` (HMAC generic),
  `MidtransPaymentAdapter` (SHA512), `PaymentGatewayManager`; validasi nominal + currency +
  replay/duplicate event key pada `BillingController::webhook`.
- **Company workspace**: bagian Product Tenant, API Keys (hash SHA-256, plaintext sekali),
  Webhooks (secret terenkripsi, filter event, toggle/hapus, cross-company 404), tautan
  Report Center.
- **RBAC**: permission `reports.view` ditambahkan ke role seeder; route admin
  `/saas/reports` dilindungi `saas.can:reports.view`.
- **Dokumentasi**: `EXECUTION_LEDGER.md`, `TEST_EVIDENCE.md`,
  `PRODUCT_TENANT_ARCHITECTURE.md`, `EVENT_BUS.md`, `FINANCIAL_REPORTING.md`,
  `PAYMENT_ADAPTERS.md`.
- **Test**: `ProductTenantTest` 6 test / 48 assertion; `EventReportingTest` 6 test / 114
  assertion; full suite **566 passed / 0 failed / 2882 assertions**.
- **BLOCKED (jujur)**: provisioning end-to-end POS RestO/Bengkel/Laundry/Apotek menunggu
  migration bundle repo masing-masing; webhook sandbox live; restore MySQL produksi; load
  test; browser QA visual halaman baru belum dijalankan pada rilis ini.

## 4e. Tambahan v2.31.0 — Product Blueprints, CMS besar, White-Label

- **Product Domain Blueprint 5 POS**: migrasi `2026_12_18_000008_product_blueprints_cms_whitelabel.php`
  (`product_domain_blueprints`, `product_feature_blueprints`, `product_readiness_snapshots`);
  `ProductBlueprintService` mendefinisikan entitas, workflow, area akuntansi, event contract,
  dan fitur wajib POS Retail, POS RestO, POS Bengkel, POS Laundry, POS Apotek sesuai scope
  masing-masing. Readiness dipisah jujur: `platform_score` (kontrak/blueprint) dan
  `implementation_score` (fitur verified + bukti repo aplikasi). UI `/saas/product-blueprints`
  + detail/update fitur/snapshot; workspace company; API Core blueprint endpoints.
- **Event domain-specific**: 13 event baru terdaftar di `EventBusService` dan dipetakan ke
  `FinancialReportService`; test end-to-end 5 produk masuk laporan konsolidasi IDR complete.
- **CMS besar**: `CmsService`, `CmsController` diperluas, model `SaasCmsCategory`,
  `SaasCmsPost`, `SaasCmsFaq`, `SaasCmsTestimonial`, `SaasCmsMenu`, `SaasCmsMenuItem`,
  `SaasCmsMedia`, `SaasCmsSetting`; kolom tambahan halaman & lead pipeline; view `saas/cms`
  terpadu; public API CMS (posts/detail+views/categories/faqs/testimonials/menu/settings/
  sitemap); sanitasi HTML XSS; upload media allowlist MIME; export leads CSV anti formula
  injection.
- **White-Label besar**: kolom branding lengkap reseller + `tenant_branding_profiles`;
  `WhiteLabelService` resolusi tenant > reseller > default; custom domain token + verifikasi
  DNS TXT (`DomainVerificationResolver` / `DnsDomainVerificationResolver`); endpoint
  `/.well-known/saas-domain-verification/{token}`; API publik branding by code/domain/resolve;
  UI reseller & workspace company; branding diterapkan ke invoice PDF, report PDF, dan report
  company PDF.
- **Test**: 9 test baru / 356 assertion (`ProductBlueprintTest`, `CmsPlatformTest`,
  `WhiteLabelPlatformTest`); full suite **575 passed / 0 failed / 3238 assertions**.
- **BLOCKED (jujur)**: implementasi aplikasi POS eksternal tetap di repo masing-masing
  (`implementation_score` 0/100 tanpa bukti repo); migration bundle belum di-mount; browser
  QA visual halaman baru, webhook live, restore MySQL produksi, load test belum dijalankan.

## 4f. Tambahan v2.32.0 — Isolasi Media & Data per Product Tenant, Company Profile, Branch Scope, API Core Lanjutan

- **Isolasi foto/media produk**: `TenantFiles` scope `pt/{productTenantSlug}/...` untuk
  produk non-legacy, `t/{companySlug}/...` untuk company/legacy POS Retail; `Product` dan
  `ProductVariant` menyimpan guard path + `image_url` menolak path asing; `deleteOwned` hanya
  menghapus file milik scope; controller upload/hapus memakai guard; view produk memakai
  `image_url`; `MediaService` CMS mengikuti scope; command `saas:products:isolate-media`
  menyalin foto legacy per tenant secara idempoten tanpa menyalin path tenant lain.
- **Company profile**: kolom legal/tax/business/phone/website/alamat lengkap/timezone/
  billing; form admin `/saas/tenants/{id}` dan workspace company; audit.
- **Branch/location**: kolom alamat/lokasi/timezone/catatan di `outlets` tenant DB; form
  tambah cabang workspace; API `/branches`.
- **Report scope**: `TenantReportController` membatasi outlet non-owner (403 di luar scope);
  `FinancialReportService`/`ReportCenterService` memfilter `allowedOutletIds` backend;
  6 laporan baru (`purchase_summary`, `cash_flow`, `tax_summary`, `payment_report`,
  `reconciliation`, `branch_performance`); meta laporan memuat legal/address/tax/timezone/
  generated_by/outlet_scope.
- **API Core**: `/subscription`, `/branches`, `/users`, `/financial/summary`,
  `/reports/metadata`, `/integration/context` (middleware API key `X-Api-Key` hash SHA-256,
  revoked, tenant mismatch, last_used_at).
- **Product Registry**: 6 aplikasi rencana (`goerp`, `multivendor`, `topup`, `hospital`,
  `message`, `jodohku`) draft/not_integrated; 13 produk total, 5 tenant product tersedia.
- **Dokumentasi**: `docs/SAAS_CORE_ISOLATION_STANDARD.md`, `README.md`, `SYSTEM_CONTEXT.md`,
  `PRODUCT_REGISTRY.md`, `PRODUCT_INTEGRATION_STANDARD.md`, `API_CONTRACT.md`,
  `RBAC_PERMISSION_MATRIX.md`, `SUBSCRIPTION_BILLING.md`, `REPORT_PRINT_STANDARD.md`,
  `WHITE_LABEL_STANDARD.md`, `PERFORMANCE_AUDIT.md`, `BACKUP_DISASTER_RECOVERY.md`,
  `TESTING_STANDARD.md`, `OPERATIONS_GUIDE.md`, `MASTER_EXECUTION_PROMPT.md`, 5 dokumen
  integrasi POS, scoring 30 fitur di `FEATURE_COMPLETION_MATRIX.md`.
- **Test**: 6 test baru / 126 assertion; full suite **581 passed / 0 failed / 3394 assertions**.
- **BLOCKED (jujur)**: aplikasi POS eksternal belum di-mount, audit ulang `posretail`
  (rate limit), `ciptacms` belum diverifikasi, `laundrypro` private, live payment sandbox,
  MySQL production restore, load test, browser QA visual halaman baru.

## 4g. Tambahan v2.33.0 — White-Label Runtime, Lokasi/Histori, RBAC Industri

- **White-label runtime**: `BrandService` resolve brand dari custom domain terverifikasi /
  TenantContext (tenant profile > reseller > default); override nama, logo, favicon, warna,
  API brand `toApiArray`; halaman `/login` memakai logo/nama/warna brand; `ResolveTenant`
  me-resolve host `TenantBrandingProfile` terverifikasi ke tenant + DB.
- **Lokasi & histori**: tabel `warehouses` (warehouse/work_area/storage) per outlet + UI
  workspace + API Core `/warehouses`; `LocationSnapshotService` mengisi snapshot
  cabang/company pada `orders`, `purchase_orders`, dan snapshot company pada
  `subscription_invoices`; perubahan alamat setelah transaksi tidak mengubah snapshot.
- **RBAC industri**: `config/saas_industry_roles.php` + `TenantRbacService` (11 role:
  company_admin, finance_manager, branch_manager, branch_supervisor, cashier,
  operational_staff, mechanic, laundry_operator, pharmacist, auditor, read_only_user) +
  mapping permission tenant; auto-seed saat provisioning; command
  `saas:rbac:seed-industry`; admin `/saas/rbac`; API Core `/rbac/roles`.
- **Test**: 4 test tambahan; full suite **585 passed / 0 failed / 3462 assertions**.

## 5. Klasifikasi akhir

Lihat `FEATURE_COMPLETION_MATRIX.md` (scoring 30 fitur aktual):
- COMPLETE host: modul internal platform (identity, RBAC, registry, tenant/product tenant,
  billing/payment adapter, event bus, reporting/report center, CMS, white-label, isolasi media).
- PARTIAL: sejumlah fitur dengan gap terdokumentasi (payment live, backup MySQL, performance,
  white-label runtime login/CSS, location warehouse & snapshot alamat historis, browser QA baru).
- BLOCKED: integrasi aplikasi POS eksternal (migration bundle belum di-mount + repo private/
  rate limit) dan verifikasi eksternal MySQL/webhook/load/Flutter.
- Verdict keseluruhan: **READY WITH EXTERNAL BLOCKERS** — bukan PRODUCTION READY penuh.

## 5. Pemenuhan kriteria penerimaan (ringkas)

| Kriteria | Status |
|---|---|
| POS Retail tetap operasional | Terpenuhi (regresi hijau) |
| Admin Platform berfungsi | Terpenuhi (`/saas`, alias `/admin/platform`) |
| Tenant Dashboard berfungsi | Terpenuhi (`/app/workspace`) |
| Auth pusat (login/verifikasi/MFA/reset/token) | Terpenuhi |
| Registrasi & provisioning tenant | Terpenuhi |
| Satu tenant = satu DB terisolasi | Terpenuhi |
| Multi cabang + mapping produk | Terpenuhi |
| Multi produk per tenant | Terpenuhi (registry + entitlement + limit plan) |
| Product/Subscription/Billing/License/Entitlement engine | Product/Entitlement/License inti terpenuhi; Subscription/Billing parsial (lihat matrix) |
| Kontrak integrasi produk terdokumentasi & diuji | Terpenuhi (API Core + docs + test) |
| POS Retail integration | Sebagian besar terpenuhi; license UI retail belum |
| POS Resto readiness | Terblokir (repo terpisah) — kontrak siap |
| Domain tetap saat tambah tenant | Terpenuhi (satu domain, tanpa DNS per tenant) |
| Test isolasi & otorisasi | Terpenuhi |
| Migrasi aman | Aditif + tracking; pre-backup otomatis belum |
| Security audit tanpa critical/high terbuka | Terpenuhi pada kode yang diaudit (F-01..F-05 fixed) |
| Backup/restore teruji | SQLite roundtrip teruji; MySQL produksi BLOCKED |
| Automated tests | Terpenuhi (lihat TEST_REPORT) |
| Browser QA | Sebagian (retail existing; halaman SaaS baru belum) |
| Dokumentasi lengkap | Terpenuhi |
| Tidak ada blocker produksi kritis diketahui | Tidak ada blocker kritis pada kode; item eksternal terdokumentasi |

## 6. Catatan git

Perubahan **belum di-commit/push** (menunggu otorisasi). Checkpoint branch
`checkpoint/saas-core-baseline` dibuat dari HEAD `4a98ceb` sebelum perubahan.
