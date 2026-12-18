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
