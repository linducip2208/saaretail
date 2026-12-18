# 06 — PRODUCT REGISTRY ARCHITECTURE

Implementasi: tabel `saas_products` + `saas_product_versions`, model `App\Models\Saas\Product`,
service `App\Services\Saas\ProductRegistryService`, UI `/saas/products*`, API Core
`/products`, blueprint `ProductBlueprintService`.

## Katalog saat ini (13 produk)

- Platform: `saas-core` (`is_platform=true`, bukan tenant product).
- Produk tenant POS (5, tersedia di `availableProducts()`): `pos-retail` (repo utama
  `posretail`), `pos-resto`, `pos-bengkel`, `pos-laundry` (repo private), `pos-apotek`.
- Repository terkait: `saaretail` (`is_related_repository=true`, `related_to_product_id=pos-retail`,
  `is_tenant_product=false`).
- Rencana aplikasi (6, status `draft`, `integration_status=not_integrated`,
  `is_tenant_product=false`): `goerp`, `multivendor`, `topup`, `hospital`, `message`, `jodohku`.

## Aturan

- Slug unik `^[a-z0-9][a-z0-9_-]{1,48}$`; status lifecycle `draft→development/published→active→
  maintenance/deprecated→archived` dengan transisi tervalidasi (`Product::TRANSITIONS`).
- Produk platform/related tidak dapat diaktifkan sebagai entitlement/provisioning tenant.
- Produk `draft`/tidak tersedia tidak bisa diaktifkan; `pos-retail` legacy tidak dapat
  dinonaktifkan dari workspace.
- Entitlement per tenant di `tenant_product_entitlements` (`status enabled/disabled`, source,
  expires_at); limit plan `max_products` ditegakkan `EntitlementService::productLimit`.
- Versioning di `saas_product_versions`; audit aplikasi 13 kategori (`ProductAudit*`) berbasis
  bukti repository/test; repository sync read-only (GitHub API/token env, tidak di-log).
- Blueprint fitur/workflow/akuntansi/event + readiness evidence-based per produk
  (`product_domain_blueprints`, `product_feature_blueprints`, `product_readiness_snapshots`).
  `platform_score` = kontrak, `implementation_score` = fitur `verified` dengan bukti.
- Menambah aplikasi baru cukup menambah data registry + adapter/blueprint; tidak mengubah
  fundamental SAAS CORE.
- Bukti: `ProductManagementAuditTest` (13 produk, 5 available, 6 planned), `CorePlatformTest`,
  `ProductBlueprintTest`.
