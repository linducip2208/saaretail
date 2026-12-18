# SECURITY AUDIT — SAAS CORE v1.0

Tanggal: 2026-12-18. Metode: review kode + eksekusi test keamanan/isolasi yang ada dan baru.
Tidak ada klaim pemindaian eksternal/pentest yang tidak dijalankan.

## 1. Cakupan yang diaudit

- Autentikasi & sesi: `CentralAuthService`, `CentralAuthController`, `CentralMfaController`,
  `CentralPasswordController`, `CentralVerifyController`, `Api\V1\AuthController`.
- Otorisasi & isolasi: `ResolveTenant`, `EnsureTenantSession`, `EnsureTenantActive`,
  `CheckSubscription`, `EnsureCoreTenant`, `EnsureProductEntitlement`, `EnsureSaasAdmin`.
- Provisioning & kredensial: `TenantProvisioner`, `TenantDatabaseManager`, `MysqlCnf`.
- Billing/webhook: `BillingController`.
- Produk/lisensi baru: `ProductRegistryService`, `ProductLicenseService`, `CoreApiController`,
  `TenantWorkspaceController`.
- Upload/CMS/XSS: `MediaService`, `HtmlSanitizer`, `SvgSanitizer` (test existing).

## 2. Temuan & status

| ID | Temuan | Severity | Status |
|---|---|---|---|
| F-01 | Header `X-Tenant-Slug` diterima di semua path (termasuk web) sebagai hint tenant | Medium | **Fixed** — dibatasi hanya `api/*`; web memakai sesi+cookie; diuji `CorePlatformTest` |
| F-02 | Tidak ada gating entitlement produk di web retail | Medium | **Fixed** — `EnsureTenantSession` cek `hasProduct('pos-retail')` → 403; diuji |
| F-03 | API Core belum memvalidasi membership pusat per request | High (bila API Core ada) | **Fixed** — `EnsureCoreTenant` cek GlobalUser+membership aktif+tenant active+branch; diuji |
| F-04 | Tabel central `products` berpotensi bentrok nama dengan tabel tenant di mode single-DB/test | Low | **Fixed** — dinamai `saas_products`/`saas_product_versions` |
| F-05 | Token lisensi perlu kedaluwarsa pendek & tidak valid setelah revoke | Medium | **Fixed** — HMAC APP_KEY TTL 300s + cek status lisensi live; diuji |
| F-06 | Tenant export/deletion belum ada prosedur hapus fisik terkendali | Info | Dicatat; deletion hanya `deletion_pending` (tidak auto-hapus) |
| F-07 | Sesi web per perangkat belum tersimpan | Low | Dicatat di technical debt (TD-01) |
| F-08 | Pre-backup otomatis sebelum migrasi tenant belum ada | Medium (operasional) | Dicatat (TD-13); runbook backup tersedia |
| F-09 | HA/off-site backup central belum | Medium (infra) | Dicatat (R-12); di luar cakupan kode |
| F-10 | Pentest eksternal & load test konkuren belum dijalankan | Info | BLOCKED environment; tidak diklaim |

Tidak ada temuan **Critical/High** yang terbuka pada kode aplikasi yang diaudit pada sesi ini.

## 2b. Kontrol tambahan v1.1 (terverifikasi)

| Kontrol | Implementasi | Bukti |
|---|---|---|
| RBAC admin granular | `saas_role_permissions` + `EnsureSaasPermission` (`saas.can`) | `CommercialOpsTest::test_staff_roles_permissions_and_login_history` |
| MFA admin TOTP + recovery | `Saas\MfaController`, `saas_users.mfa_*` | `CommercialOpsTest::test_saas_admin_mfa_enable_challenge_and_verify` |
| Lockout login admin | 5 gagal/5 menit per email+IP | `Saas\AuthController` |
| Riwayat login/perangkat | `login_histories` (central + admin) | `test_central_login_and_logout_history_recorded` |
| Isolasi tiket support | cek `tenant_id` + filter pesan internal | `test_support_center_tenant_and_admin_flow` |
| Lampiran support privat | disk `local`, nama UUID, download berotorisasi | route `support.attachment` / `workspace.support.attachment` |
| Kuota API per plan | `EnforceApiQuota` 402 `API_QUOTA_EXCEEDED` | `test_api_quota_enforced_per_plan` |
| Idempotensi pembayaran | verify ulang & webhook paid duplikat tidak double-extend | `test_webhook_duplicate_paid_is_idempotent` |
| Refund berbatas | refund > sisa ditolak validasi | `test_billing_coupon_tax_pdf_export_refund_and_idempotent_verify` |
| Notifikasi rate limit & preferensi | `NotificationService` | `test_notification_preferences_skip_and_unconfigured_adapters` |
| Pre-backup migrasi | backup `.enc` otomatis sebelum migrate tenant | `test_tenant_migrate_creates_pre_backup_by_default` |
| Branding publik | endpoint publik hanya data branding reseller | `test_reseller_referral_commission_and_branding` |

## 2c. Kontrol tambahan v1.2 (terverifikasi)

| Kontrol | Implementasi | Bukti |
|---|---|---|
| Recurring invoice idempoten | `period_key` unik per subscription+periode | `AdvancedPlatformTest::test_billing_cycle_generates_recurring_invoice_idempotently` |
| Checkout plan aktif hanya setelah lunas | `purpose=plan_checkout` + verifikasi/webhook | `test_workspace_checkout_creates_invoice_and_activates_plan_after_payment` |
| Restore backup berkonfirmasi | wajib slug tenant + audit | `test_admin_backup_panel_run_and_restore_confirm` |
| CMS draft tidak publik | filter status published + published_at | `test_cms_admin_and_public_endpoints_with_leads` |
| Lead endpoint rate limited | throttle 10/menit + validasi | route `api/core/v1/leads` |
| Retry notifikasi terbatas | maks 3 percobaan | `test_notification_template_rendering_and_retry_failed` |
| Alert monitoring | `saas:monitor` + notifikasi `system.alert` | `test_monitor_command_reports_checks` |

## 2d. Kontrol tambahan v2.30.0 (Multi-Product Platform, terverifikasi)

| Kontrol | Implementasi | Bukti |
|---|---|---|
| Isolasi database Product Tenant | `ProductTenantDatabaseManager` + `ProductTenantProvisioner`; DB `pt_*` terpisah dari DB company | `ProductTenantTest::test_second_product_gets_its_own_isolated_database` |
| Adapter produk tidak tersedia gagal aman | `ProductAdapterRegistry::available` → `ValidationException`, tanpa skema palsu | `test_unavailable_product_adapter_fails_safely_without_fake_schema` |
| RBAC Product Tenant | route admin `saas.can:tenants.manage`; API provisioning owner/admin; workspace manager | `test_product_tenant_rbac_requires_tenants_manage`, `test_company_workspace_and_core_api_expose_product_tenants` |
| Signature event masuk | HMAC-SHA256 raw body `X-Core-Signature`, `hash_equals`, 401 generik | `test_event_ingest_idempotent_signed_and_consolidated_report` |
| Idempotensi event/payment | inbox unik `(consumer,event_id)`, `financial_entries.entry_key` unik, `payment_webhook_events` unik `(provider,event_key)` | `test_event_ingest_*`, `test_payment_webhook_currency_and_replay_protection` |
| Webhook keluar bertanda tangan | `X-Core-Signature` HMAC secret webhook; secret terenkripsi `APP_KEY` | `test_company_webhook_delivery_signature_retry_dead_letter_and_replay` |
| Retry/backoff/dead-letter/replay | outbox attempts < 3, backoff, dead_letter, replay teraudit | test yang sama |
| API key company | hash SHA-256, plaintext hanya sekali, revoke, cross-company 404 | `test_company_workspace_webhook_and_api_key_management` |
| Currency webhook payment | currency harus sama dengan invoice; beda 422, invoice tidak berubah | `test_payment_webhook_currency_and_replay_protection` |
| CSV formula injection | prefix `'` untuk sel berawalan `= + - @` | `test_platform_and_company_report_center_exports` |
| Isolasi laporan company | filter `company_tenant_id` tenant aktif; company B `no_data` | test yang sama |
| Kredensial DB tidak bocor | hanya `database_name` yang diekspos di UI/API; kredensial `enc` | `ProductTenantTest`, `test_company_workspace_and_core_api_expose_product_tenants` |

Tidak ada temuan Critical/High baru pada kode yang diaudit di rilis v2.30.0.

## 2e. Kontrol tambahan v2.31.0 (Product Blueprints, CMS besar, White-Label, terverifikasi)

| Kontrol | Implementasi | Bukti |
|---|---|---|
| Sanitasi HTML CMS (XSS) | `CmsService::sanitize` hapus script, atribut `on*`, URL `javascript:`/`data:`/`vbscript:` | `CmsPlatformTest::test_admin_cms_crud_sanitization_and_audit` |
| Slug unik otomatis | `CmsService::uniqueSlug` untuk page/post/category | test yang sama |
| Menu URL aman | validasi relatif `/...` atau `http(s)://`; `javascript:` ditolak; parent harus satu menu | test yang sama |
| Upload media allowlist | MIME jpg/jpeg/png/webp/pdf → ekstensi ditentukan server, nama acak, maks 5MB | `CmsController::mediaStore` |
| Lead export formula injection | prefix `'` untuk sel `= + - @` | `CmsPlatformTest::test_leads_pipeline_export_formula_protection_and_rbac` |
| Settings CMS allowlist publik | endpoint `/cms/settings` hanya key publik; key internal tidak bocor | `CmsPlatformTest::test_public_cms_api_filters_visibility_views_and_sitemap` |
| RBAC CMS & Blueprint | `cms.manage` (viewer 403); `products.view/manage` untuk blueprint | `CmsPlatformTest`, `ProductBlueprintTest` |
| Evidence wajib verified | `ProductBlueprintService::updateFeature` menolak `verified` tanpa bukti | `ProductBlueprintTest::test_admin_blueprint_pages_and_feature_evidence_rules` |
| Validasi custom domain | regex domain valid; token baru + reset verifikasi saat domain berubah | `WhiteLabelPlatformTest::test_reseller_white_label_crud_domain_verification_and_public_branding` |
| Verifikasi domain ketat | hanya TXT `saas-verify=<token>` cocok; domain belum verified tidak di-resolve | `WhiteLabelPlatformTest` |
| Isolasi branding company | profil tenant di-scope tenant aktif; company lain tidak berubah | `WhiteLabelPlatformTest::test_tenant_branding_override_fallback_cross_company_and_pdf` |
| Non-manager ditolak | update/verify branding workspace 403 untuk role cashier | test yang sama |
| Audit log | `cms.*`, `product_blueprint.*`, `reseller.domain_verify`, `company.branding_updated/domain_verify` | test terkait |

Tidak ada temuan Critical/High baru pada kode yang diaudit di rilis v2.31.0.

## 2f. Kontrol tambahan v2.32.0 (Isolasi Media, Company/Branch, API Key)

| Kontrol | Implementasi | Bukti |
|---|---|---|
| Isolasi folder foto per Product Tenant | `pt/{productTenantSlug}/...` vs `t/{companySlug}/...` | `ProductMediaIsolationTest` |
| Tolak path foto tenant/produk lain | guard `Product`/`ProductVariant` saving + `TenantFiles::pathAllowed` + `image_url` null | test yang sama |
| Hapus file hanya milik scope | `TenantFiles::deleteOwned` cek `ownsPath` | test yang sama |
| Migrasi media legacy aman | command `saas:products:isolate-media`: salin hanya legacy global milik tenant, `foreign` tidak disalin, idempoten | test yang sama |
| Scope outlet laporan backend | `TenantReportController` 403 outlet luar scope; `FinancialReportService` whereIn allowed outlets; export sama | `CompanyProfileAndApiTest` |
| API key integration | hash SHA-256, revoked check, tenant mismatch 403, `last_used_at` | test yang sama |
| Company profile & branch | validasi field + RBAC manager + audit | test yang sama |
| Product Registry rencana | 6 aplikasi draft/not_integrated tidak dapat diaktifkan/diprovisioning | `ProductManagementAuditTest` |

Tidak ada temuan Critical/High baru pada kode yang diaudit v2.32.0.

## 2g. Kontrol tambahan v2.33.0 (White-Label Runtime, Snapshot Alamat, RBAC Industri)

| Kontrol | Implementasi | Bukti |
|---|---|---|
| Custom domain tenant terverifikasi | `ResolveTenant` hanya resolve `TenantBrandingProfile` dengan `domain_verified_at` + active | `WhiteLabelPlatformTest::test_white_label_runtime_*` |
| Brand runtime tidak bocor ke default | override hanya untuk source tenant/reseller; login page memakai brand host/tenant | test yang sama |
| Snapshot alamat historis | order/PO/invoice menyimpan alamat saat transaksi; perubahan alamat tidak mengubah dokumen | `LocationHistoryAndRbacTest::test_historical_address_snapshots_*` |
| Lokasi fisik terisolasi cabang | `warehouses` per outlet; API `/warehouses` dibatasi outlet accessible user | `LocationHistoryAndRbacTest::test_warehouse_*` |
| Role industri least privilege | template role tenant (mechanic/cashier/pharmacist dll) mapping permission teruji; cashier tidak dapat view-finance | `LocationHistoryAndRbacTest::test_industry_roles_*` |
| RBAC API/admin | `/rbac/roles` hanya owner/admin/manager; `/saas/rbac` butuh `staff.manage` | test yang sama |

Tidak ada temuan Critical/High baru pada kode yang diaudit v2.33.0.

## 2h. Kontrol tambahan v2.34.0 (Report Engine & Inventory Ledger)

| Kontrol | Implementasi | Bukti |
|---|---|---|
| Katalog laporan unik per scope | `report_definitions` unique `(scope, report_key)`, lookup `definition($key, $scope)`; produk `planned` ditolak generate/export/schedule | `ReportEngineTest` |
| Isolasi data laporan | `tenant_id` dari sesi/token; `_allowed_outlet_ids`/outlet scope ditentukan server; parameter client diabaikan; API Core `reports/catalog` butuh token+tenant | `ReportEngineTest`, `CompanyProfileAndApiTest` |
| Export async berotorisasi | `report_exports` terikat tenant/user/scope; file private storage; download cek scope tenant → 404 lintas company; expiry 24 jam; audit `report.exported`/`report.downloaded` | `ReportEngineTest` |
| Scheduler aman | `report_schedules` menyimpan tenant/user/filter; command memproses due schedule, restore koneksi di `finally`, audit `report.schedule_run` | `ReportEngineTest` |
| Ledger inventory konsisten | `stock_balances` per outlet/gudang/produk/varian/batch; `InventoryService` validasi stok cukup & FEFO; transaksi DB; transfer state machine + selisih; API Core ter-scope tenant/outlet | `InventoryArchitectureTest`, `ReportEngineTest` |
| Integritas nilai laporan | Rekonsiliasi qty 120 = saldo ledger = `companyStock`; valuasi 120 × 15.000 = 1.800.000; multi-currency dipisah; nilai kosong = INCOMPLETE (bukan nol) | `ReportEngineTest`, `EventReportingTest` |

Tidak ada temuan Critical/High baru pada kode yang diaudit v2.34.0.

## 2i. Kontrol tambahan v2.35.0 (Plan per Aplikasi/Cabang + MySQL)

| Kontrol | Implementasi | Bukti |
|---|---|---|
| Otorisasi mutasi langganan | `CoreApiController::requirePlanManager` + `TenantPlanController::isManager` hanya owner/admin/manager; kasir 403 | `TenantPlanBillingTest` |
| Isolasi tenant & branch seat | `product_subscriptions`/`product_branch_seats` selalu filter `tenant_id` dari sesi/token; `X-Branch-Id` + `X-Product` di luar seat → 403 `BRANCH_NOT_ENTITLED`; API list hanya milik tenant | `TenantPlanBillingTest` |
| Validasi outlet milik tenant | `TenantPlanService::outletMeta` query DB tenant (switch + restore `finally`); outlet tenant lain/nonaktif ditolak 422 | `TenantPlanBillingTest` |
| Billing & prorasi tervalidasi | Invoice dibuat via `BillingService` (audit `billing.invoice_created`); format/plan/cycle divalidasi; `item_type` line item & credit note tercatat; downgrade guard menolak plan tanpa outlet add-on bila cabang melebihi jatah | `TenantPlanBillingTest` |
| MySQL topology & grant | Central/provisioning connection OK; procedure execute grant ada. Temuan: grant pola `retail_tenant\_%.* WITH GRANT OPTION` ke provisioner masih ada → dicatat TODO hardening (butuh root) | audit grant `SHOW GRANTS` |

Tidak ada temuan Critical/High baru pada kode yang diaudit v2.35.0; temuan grant provisioner
dicatat sebagai TODO MySQL (bukan kode aplikasi, butuh akses root server).

## 2j. Kontrol tambahan v2.36.0 (Schedule, Quota, Reports, Backup)

| Kontrol | Implementasi | Bukti |
|---|---|---|
| Jadwal plan tervalidasi | `effective_at` wajib setelah sekarang, plan harus aktif & milik aplikasi, role owner/admin/manager; penerapan di command cek ulang guard downgrade, audit sukses/gagal | `TenantPlanBillingTest` |
| Quota read-only terisolasi | `quotaSummary` hanya membaca subscription/usage tenant sendiri; POS Retail hitung `orders` via switch DB tenant + restore `finally`; tidak menerima input tenant dari client | `TenantPlanBillingTest` |
| Laporan platform plan | Laporan `plan_adoption`/`plan_quota_pressure`/`mrr_by_plan` hanya di scope platform (permission `reports.view`/admin), definisi tersimpan di katalog | `TenantPlanBillingTest`, `ReportEngineTest` |
| Backup integrity | Backup `.sql.gz.enc` diverifikasi: decrypt sodium secretstream + gunzip + parses 107 CREATE TABLE termasuk tabel baru; file temp dihapus | verifikasi manual 2026-12-19 |
| Launch check | Cek migration central vs file `database/saas-migrations`, koneksi & tabel inti+baru tenant DB; fail=0 warn=3 di MySQL | `LaunchCheckTest`, output live |

Tidak ada temuan Critical/High baru pada kode yang diaudit v2.36.0; grant provisioner &
restore import/PITR tetap TODO MySQL (butuh akses root/scratch DB).

## 3. Kontrol terverifikasi lewat test

- `tests/Feature/Saas/TenantIsolationTest.php` — isolasi DB A≠B, `tenant_id` client diabaikan.
- `tests/Feature/Saas/CentralSecurityTest.php` — verifikasi, MFA, reset password, sesi tamper, undangan.
- `tests/Feature/Saas/TenantWebLoginTest.php` — lockout, akun suspended, generic error.
- `tests/Feature/Saas/CentralApiAuthTest.php` — multi-tenant 409, header asing 403.
- `tests/Feature/Saas/SubscriptionBillingTest.php` — webhook HMAC & Midtrans, customer tak bisa suspend.
- `tests/Feature/Saas/CorePlatformTest.php` — membership, branch, entitlement, license/device,
  gating produk retail, header web diabaikan.
- `tests/Feature/Saas/CommercialOpsTest.php` — RBAC admin, MFA admin, kuota API, isolasi tiket
  support, lampiran privat, idempotensi pembayaran/webhook, refund berbatas, notifikasi rate
  limit/preferensi, pre-backup migrasi.
- `tests/Feature/Saas/UploadSecurityTest.php`, `TenantFileIsolationTest.php`,
  `ApiSecurityTest.php`, `SecurityHardeningTest.php`, `SecurityRegressionTest.php`,
  `PaymentSecurityTest.php`, `WebhookSecurityTest.php` — test keamanan existing tetap hijau.

## 4. Rekomendasi lanjutan

1. Jalankan pentest eksternal + dependency audit (`composer audit`, `npm audit`) di pipeline.
2. Implementasikan pre-backup otomatis + verifikasi restore MySQL berkala.
3. Tambahkan session/device tracking web dan notifikasi login mencurigakan.
4. Terapkan rate limit/kuota API per plan.
