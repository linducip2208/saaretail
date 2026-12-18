# 01 — MASTER ARCHITECTURE & IMPLEMENTATION BLUEPRINT

Versi: 2.34.0 · Status: sumber keputusan implementasi SAAS CORE.

## 1. Visi & batas

SAAS CORE (repo host `linducip2208/saaretail`, Laravel 13) adalah **platform induk**:
Company, Product Registry, Product Tenant + DB terisolasi, Subscription/Billing/License,
RBAC/MFA, API Core, Event Bus, Financial Reporting/Report Center, CMS, White-label, Audit.
Aplikasi POS adalah **produk mandiri** dengan domain bisnis & database operasional sendiri:
POS Retail (`posretail`), POS RestO (`posresto`), POS Bengkel (`bengkel`), POS Laundry
(`laundrypro`, private), POS Apotek (`apotik`). SAAS CORE tidak menggantikan aplikasi POS.

## 2. Keputusan arsitektur inti

- **1 Company Tenant** → banyak **Product Tenant** (`product_tenants` unik
  `(tenant_id, product_id)`) → **1 DB operasional per Product Tenant** (`pt_*`; legacy POS
  Retail memakai DB company `retail_tenant_*` dengan `metadata.legacy_shared_company_db=true`).
- **Central DB** hanya data platform + ledger event/agregasi + CMS/white-label/audit; tidak
  menyimpan data operasional POS sebagai sumber utama.
- **Isolasi**: DB per product tenant; file `pt/{productTenantSlug}/...` vs `t/{companySlug}/...`;
  query/otomisasi backend; client tidak dipercaya untuk company/product/tenant/branch/user id.
- **Integrasi**: API Core v1 (Sanctum + membership + entitlement) dan API key company
  (`X-Api-Key` SHA-256), Event Bus outbox/inbox HMAC, webhook payment adapter.
- **Inventory**: PRODUCT TENANT → BRANCH → WAREHOUSE → STORAGE LOCATION → PRODUCT/BATCH →
  STOCK BALANCE; dua mode (independent stock / central warehouse); semua perubahan lewat
  ledger `stock_movements`; transfer berstatus workflow.
- **Reporting**: satu sumber data `ReportCenterService`; filter backend company +
  allowed outlet; PDF/XLSX/CSV/print identik; laporan platform ≠ omzet POS.
- **White-label**: tenant > reseller > default; custom domain terverifikasi me-resolve
  tenant/DB; branding diterapkan login, chrome UI, PDF, email, API.
- **External blockers**: provisioning RestO/Bengkel/Laundry/Apotek butuh migration bundle
  repo eksternal di-mount; tidak ada klaim integrated tanpa bukti.

## 3. Implementasi aktual (host)

Laravel 13, modul: `ProductTenantProvisioner`, `ProductTenantDatabaseManager`,
`ProductBlueprintService`, `EventBusService`, `FinancialReportService`, `ReportCenterService`,
`WhiteLabelService`, `CmsService`, `TenantRbacService`, `InventoryService`,
`StockTransferService`, `LocationSnapshotService`; migrasi central `database/saas-migrations`
(000001–000010), tenant `database/migrations` termasuk `warehouses` & inventory ledger.
Bukti test: lihat `TEST_EVIDENCE.md` (585+ passed, 0 failed), `ARCHITECTURE_AUDIT.md`.

## 4. Blueprint implementasi bertahap

| Fase | Isi | Status |
|---|---|---|
| A | Repository audit & dokumen arsitektur (36 dok) | selesai di v2.34.0 |
| B | Validasi konsistensi arsitektur | `ARCHITECTURE_AUDIT.md` |
| C | DB/tenantProduct Tenant/provisioning/isolasi | selesai host; app eksternal BLOCKED |
| D | Inventory/branch/warehouse/ledger/transfer | selesai host POS Retail engine |
| E | Integrasi produk eksternal | kontrak + blueprint siap; BLOCKED migration bundle |
| F | Reporting/printing/export | selesai host (18 platform + 16 company) |
| G | Security/isolation hardening | selesai host; pentest eksternal belum |
| H | Automated testing | 585 test hijau; E2E browser baru/load BLOCKED |
| I | UI/UX | fungsional responsif; QA visual halaman baru belum |
| J | Performance/backup | dasar siap; load/APM/MySQL restore BLOCKED |
| K | Final scoring | `FEATURE_SCORING_100.md` |
| L | GitHub sync | commit/push `main` per milestone |
