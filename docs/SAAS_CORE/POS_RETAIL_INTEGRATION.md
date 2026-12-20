# POS RETAIL — Integration & Isolation

- Repository utama: `https://github.com/linducip2208/posretail`
- Repo terkait: `saaretail` (bukan sumber POS Retail utama; menunggu keputusan final).
- Product Registry: `pos-retail` (`POSRETAIL`), `is_tenant_product=true`.
- Product Tenant: legacy `legacy_shared_company_db=true` memakai DB company tenant yang ada;
  media/upload `t/{companySlug}/...` (kompatibel data lama). Isolasi dari produk lain karena
  produk lain memakai DB `pt_*` terpisah dan folder `pt/{productTenantSlug}/...`.
- Fitur dipertahankan (blueprint 100/100 kontrak): inventory, purchasing, sales, returns,
  stock management, outlets/shifts, financial reports. Event: `sale.completed`,
  `sale.refunded`, `payment.received/refunded`, `expense.recorded`, `purchase.received`,
  `inventory.summary`, `outlet.created/updated`, `financial.period.closed`.
- API Core: token + `X-Tenant-Slug`/`X-Product`, event bertanda tangan, license validate.
- Media isolation: `TenantFiles` path guard + `Products:isolate-media` command; foreign path
  ditolak/tidak ditampilkan.
- Event otomatis host (v2.51.0): checkout → `sale.completed`, payment → `payment.received`,
  cancel/retur → `sale.refunded` & `payment.refunded`, beban → `expense.recorded`, PO diterima →
  `purchase.received` lewat `ProductEventPublisher` (idempoten, hanya saat konteks tenant) →
  inbox → `FinancialReportService` → ledger konsolidasi + outbox webhook.
- Bukti host: `CorePlatformTest`, `ProductTenantTest`, `TenantFileIsolationTest`,
  `ProductMediaIsolationTest`, `ProductImageApiTest`, `ProductImageFilamentReproTest`,
  `ProductEventConnectivityTest`, `FeatureConnectivityTest`.
- Status jujur: aplikasi POS Retail berjalan di host (legacy) dan event host sudah tersambung;
  audit repo eksternal `posretail` fresh 2026-12-20 = **66/100 WARNING** (`126278c`) —
  `multi_tenant_isolation` 20 & `saas_core_integration_readiness` 25 (kontrak API Core v1/
  TenantDatabaseManager belum ada di repo eksternal). `implementation_score` blueprint 0/100.
