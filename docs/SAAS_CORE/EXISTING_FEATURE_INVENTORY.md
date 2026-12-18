# EXISTING FEATURE INVENTORY

Inventaris fitur berdasarkan kode & test yang ada di repo per 2026-12-18.

## A. POS Retail (dipertahankan penuh)

| Modul | Bukti kode | Bukti test |
|---|---|---|
| Checkout idempoten + harga server | `CheckoutService`, `Order` `client_uuid` | `OrderIdempotencyTest` |
| Split bill | `OrderController::split`, `SplitBillTest` | `SplitBillTest` |
| Produk, kategori, brand, unit, varian, barcode | `ProductController`, `MasterDataController` | `ProductAppTest`, `MasterDataApiTest` |
| Inventory, gudang, transfer, opname, write-off, serial, bin | `SupplyController`, `InventoryController` | `Supply*Test` |
| Purchasing, supplier, PO, kontrak, rating | `PurchaseOrderController`, `SupplierController` | `SupplyPoNotificationTest`, `SupplierRatingTest` |
| Pelanggan, loyalitas, promo, bundle, voucher | `CustomerController`, `PromoController`, `LoyaltyController` | `PromoCrudTest`, `PromoVariantLoyaltyTest` |
| Kasir, shift, cash drawer, refund, retur | `PosController`, `PosExtraController`, `ReturController` | `RefundShiftTest`, `SalesReturnTest` |
| Keuangan: akun, jurnal, biaya, anggaran, aset, bank statement, kurs, cicilan | `FinanceController`, `FinanceExtraController`, `JournalService` | `Finance*Test` |
| Laporan & export (PDF/XLSX) | `ReportExportController`, `AdvancedReportService` | `ReportExportTest` |
| Multi-outlet (row-level) | `OutletScope`, `OrderPolicy`, `user_outlet` | `ApiOutletIsolationTest`, `ExportOutletIsolationTest` |
| CMS, blog, brand white-label | `WebsiteController`, `Public\CmsController`, `BrandService` | `CmsTest`, `BrandUploadTest` |
| API mobile Flutter v1 | `routes/api.php` (~121 route) | `MobileParityApiTest`, `ApiSecurityTest` |
| PWA + UI Tillora | `public/sw.js`, `public/manifest.json`, `resources/views/app` | `PwaFontTest`, `tests/Browser/tillora-qa.js` |
| Portal pelanggan | `Portal\*Controller` | `PortalTest` |
| Public SEO / landing / blog | `ProgrammaticSeoController`, `SitemapController` | `LandingCmsTest`, `CrawlCheckTest` |

## B. SaaS Core (sudah ada sebelum sesi)

| Fitur | Lokasi |
|---|---|
| Central DB schema & migrasi | `database/saas-migrations` |
| Provisioning async + retry + cleanup | `TenantProvisioner`, `ProvisionTenantJob`, `saas:provision-tenant` |
| Resolusi tenant (subdomain/domain/header API/cookie) | `ResolveTenant` |
| Otoritas sesi tenant | `EnsureTenantSession` |
| Enforcement status & langganan | `EnsureTenantActive`, `CheckSubscription`, `EntitlementService` |
| Identitas pusat + membership + undangan | `CentralAuthService`, `Central*Controller`, `TeamInvitationController` |
| MFA TOTP + recovery | `CentralMfaController`, `Totp` |
| Lockout brute-force | `CentralAuthService` |
| Panel `/saas` (dashboard/tenant/server/plan/billing/audit) | `app/Http/Controllers/Saas/*`, `resources/views/saas/*` |
| Billing manual + webhook HMAC/Midtrans | `BillingController` |
| Backup/restore tenant terenkripsi | `saas:backup-tenant`, `saas:restore-tenant`, `BackupCrypto` |
| Migrasi per tenant + pelacakan | `saas:tenant-migrate`, `tenant_migration_statuses` |
| Rotasi kredensial & pindah server | `saas:rotate-tenant-credentials`, `saas:move-tenant` |
| Usage snapshot & kuota transaksi/storage | `saas:collect-usage`, `EntitlementService` |
| Health/launch check | `saas:health`, `saas:launch-check` |

## C. SaaS Core (ditambahkan sesi ini)

| Fitur | Lokasi |
|---|---|
| Product Registry + versioning + status machine | `saas_products`, `saas_product_versions`, `ProductRegistryService`, `/saas/products` |
| Entitlement produk per tenant + limit `max_products` | `tenant_product_entitlements`, `ProductRegistryService::activate/deactivate` |
| Branch → product mapping | tabel tenant `outlet_products`, `/app/workspace` |
| License produk + perangkat + token HMAC pendek | `product_licenses`, `license_devices`, `ProductLicenseService`, `/saas/licenses` |
| Tenant lifecycle state machine + archive/deletion | `TenantLifecycleService`, route archive/deletion |
| Tenant Dashboard SaaS `/app/workspace` | `TenantWorkspaceController`, `resources/views/app/pages/workspace.blade.php` |
| API Core v1 `/api/core/v1/*` | `routes/core.php`, `Api\Core\CoreApiController`, `EnsureCoreTenant`, `EnsureProductEntitlement` |
| Gating produk retail pada sesi web | `EnsureTenantSession` |
| Alias `/admin/platform/*` → `/saas/*` | `RedirectAdminToTillora` |
| Test suite Core Platform | `tests/Feature/Saas/CorePlatformTest.php` |
