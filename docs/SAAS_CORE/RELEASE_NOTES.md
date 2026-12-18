# RELEASE NOTES — SAAS CORE v1.2 (app v2.27.0)

Tanggal: 2026-12-18

## Ditambahkan (v1.2)
- **Auto-recurring & dunning**: invoice perpanjangan otomatis H-3 (idempoten `period_key`),
  pengingat `payment.reminder` harian (`dunning_attempts`), `auto_renew`.
- **Scheduled plan change**: `scheduled_plan_id/at` dieksekusi oleh `saas:billing-cycle`.
- **Marketplace checkout**: invoice `purpose=plan_checkout` + target plan/siklus; plan aktif
  setelah lunas (verifikasi admin/webhook) + prorasi kredit.
- **Add-on**: `plan_addons`/`tenant_addons` menambah kuota atau mengaktifkan fitur; admin
  `/saas/plans` + tenant `/app/workspace` + request approval.
- **Template & retry notifikasi**: `saas_notification_templates`, `saas:notifications:retry`
  (terjadwal 5 menit, maks 3 percobaan), tombol retry di `/saas/notifications`.
- **Backup admin**: `/saas/backups` (daftar, backup terenkripsi, restore dengan konfirmasi slug).
- **CMS & leads**: `/saas/cms`, API publik halaman/banner/leads.
- **Monitoring**: `saas:monitor` (DB, failed jobs, provisioning, maintenance) terjadwal 15 menit.
- **Workspace**: counter pemakaian API bulanan + riwayat usage metrics + add-on aktif.
- **Test**: `AdvancedPlatformTest` (10 test).

---

# RELEASE NOTES — SAAS CORE v1.1 (app v2.26.0)

Tanggal: 2026-12-18

## Ditambahkan (v1.1)
- **Billing lanjutan**: kupon (`billing_coupons`), pajak, subtotal/diskon/total, invoice PDF,
  export CSV, refund + credit note (`billing_credit_notes`), verifikasi & webhook idempoten,
  ringkasan MRR/ARR/outstanding.
- **Subscription otomatis**: command `saas:billing-cycle` (harian 00:30) untuk pengingat trial,
  trial expired, active→past_due+grace, grace→expired + notifikasi; prorasi upgrade/downgrade
  via `SubscriptionService`; `subscription_requests` + approve/reject admin.
- **Notifikasi pusat**: `saas_notifications`, `saas_notification_preferences`, channel
  in-app/email/webhook HMAC/WhatsApp/push adapter, rate limit, preferensi, `/saas/notifications`.
- **Support Center**: tiket tenant/admin, balasan publik/internal, lampiran aman, status/prioritas/
  assignee, knowledge base, `/saas/support`, `/app/workspace/support`.
- **Reseller & white-label**: `resellers`, `reseller_commissions`, `reseller_payouts`,
  atribusi `ref` saat registrasi, komisi otomatis saat lunas, `/saas/resellers`, `/reseller`,
  `GET /api/core/v1/branding/{code}`.
- **Admin RBAC + MFA**: `saas_role_permissions`, middleware `saas.can`, role administrator/
  finance/support/sales/technical_ops/auditor/reseller, `/saas/staff`, MFA TOTP admin
  (`/saas/keamanan`, `/saas/mfa`), lockout admin, riwayat login `login_histories`.
- **Marketplace/plan**: `GET /api/core/v1/plans`, perbandingan plan + request di `/app/workspace`.
- **Kuota API**: `plans.api_quota_monthly` + middleware `EnforceApiQuota` (402 API_QUOTA_EXCEEDED).
- **Pre-backup migrasi tenant**: backup terenkripsi otomatis sebelum `saas:tenant-migrate`.
- **Dashboard admin**: metrik lengkap + monitoring queue/failed jobs/keamanan/maintenance.
- **Test**: `CommercialOpsTest` (13 test).

## Belum termasuk (lihat ROADMAP)
- Auto-recurring/dunning job, rekonsiliasi bank, add-on & scheduled plan change.
- Template notifikasi terpusat + retry worker otomatis.
- Checkout marketplace otomatis dengan payment gateway.
- CMS admin SaaS, UI backup/restore, analitik tenant lanjutan.
- Integrasi aplikasi POS Resto (repo terpisah), HA/off-site backup, uji beban konkuren.

---

# RELEASE NOTES — SAAS CORE v1.0 (app v2.25.0)

Tanggal: 2026-12-18

## Ditambahkan
- **Product Registry** (`saas_products`, `saas_product_versions`) dengan katalog default
  8 produk (POS Retail, POS Resto, POS Laundry, POS Apotek, POS Grosir, POS Salon,
  POS Bengkel, ERP), versioning, status lifecycle tervalidasi, panel `/saas/products`.
- **Entitlement produk per tenant** (`tenant_product_entitlements`) + limit plan
  `max_products` + aktivasi/deaktivasi via admin & tenant dashboard & API Core.
- **Branch–product mapping** tabel tenant `outlet_products` + UI di `/app/workspace`.
- **License Engine produk** (`product_licenses`, `license_devices`) + token HMAC pendek,
  device limit, renew/suspend/revoke, panel `/saas/licenses`.
- **Tenant lifecycle state machine** (`TenantLifecycleService`) + archive & deletion request
  + validasi transisi.
- **Tenant Dashboard SaaS** `/app/workspace` (company, usage, produk, cabang, invoice).
- **API Core v1** `/api/core/v1/*` (contract, context, products, activate/deactivate,
  health, licenses/validate) + middleware `EnsureCoreTenant`, `EnsureProductEntitlement`.
- **Plan**: kolom `price_quarterly`, `max_products`, `grace_days`; siklus `quarterly` di admin.
- **Dokumentasi** `docs/SAAS_CORE/*` lengkap (arsitektur, runbook, manual, audit).
- **Test** `tests/Feature/Saas/CorePlatformTest.php` (16 test).

## Diubah
- `ResolveTenant`: header `X-Tenant-Slug` hanya diterima di jalur `api/*`; jalur web
  memakai sesi + cookie httpOnly.
- `EnsureTenantSession`: menolak tenant tanpa entitlement `pos-retail` (403).
- `TenantProvisioner`: langkah `entitlements` + mapping outlet PUSAT → `pos-retail`.
- `TenantController`: suspend/reactivate via state machine; archive/deletion/produk.
- `RedirectAdminToTillora`: alias `/admin/platform/*` → `/saas/*`.
- Nav Tillora: tautan Tenant Dashboard.
- `SaasSeeder`: produk default + harga kuartalan + `max_products`.

## Kompatibilitas
- Seluruh fitur POS Retail & API `/api/v1/*` dipertahankan; test regresi existing tetap hijau.
- Instalasi single-DB legacy (tanpa tenant) tetap berjalan dengan lisensi v3.

## Belum termasuk (lihat ROADMAP)
- Billing otomatis/dunning, kupon/prorasi/refund, notifikasi WA/push, marketplace/reseller,
  support center, integrasi aplikasi POS Resto (repo terpisah), HA/off-site backup.
