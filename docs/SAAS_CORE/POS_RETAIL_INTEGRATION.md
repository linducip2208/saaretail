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
- Bukti host: `CorePlatformTest`, `ProductTenantTest`, `TenantFileIsolationTest`,
  `ProductMediaIsolationTest`, `ProductImageApiTest`, `ProductImageFilamentReproTest`.
- Status jujur: aplikasi POS Retail berjalan di host (legacy); verifikasi repo `posretail`
  eksternal + audit ulang repository BELUM dilakukan di sesi ini (rate limit GitHub).
