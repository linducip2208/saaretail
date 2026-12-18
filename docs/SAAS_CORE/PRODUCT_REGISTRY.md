# PRODUCT REGISTRY — SAAS CORE v2.32.0

Sumber kode: `App\Services\Saas\ProductRegistryService::defaults()` (`saas_products`).

## Produk terdaftar (13)

| Slug | Nama | Tipe | Status | Integrasi |
|---|---|---|---|---|
| `saas-core` | SAAS CORE | platform induk | published | internal |
| `pos-retail` | POS Retail | tenant product | published | repository utama `linducip2208/posretail`; legacy Product Tenant + kontrak API/event |
| `saaretail` | SAARetail | repository terkait (`is_related_repository`) | published | bukan produk tenant sampai keputusan final |
| `pos-resto` | POS RestO | tenant product | published | kontrak siap; provisioning BLOCKED (migration bundle belum di-mount) |
| `pos-bengkel` | POS Bengkel | tenant product | published | kontrak siap; provisioning BLOCKED |
| `pos-laundry` | POS Laundry | tenant product | published (repo private) | kontrak siap; provisioning BLOCKED |
| `pos-apotek` | POS Apotek | tenant product | published | kontrak siap; provisioning BLOCKED |
| `goerp` | GOERP | rencana aplikasi (`draft`) | draft | `not_integrated` (repo belum ditemukan) |
| `multivendor` | MULTIVENDOR | rencana aplikasi (`draft`) | draft | `not_integrated` |
| `topup` | TOPUP | rencana aplikasi (`draft`) | draft | `not_integrated` |
| `hospital` | HOSPITAL | rencana aplikasi (`draft`) | draft | `not_integrated` |
| `message` | MESSAGE | rencana aplikasi (`draft`) | draft | `not_integrated` |
| `jodohku` | JODOHKU | rencana aplikasi (`draft`) | draft | `not_integrated` |

- Enam aplikasi rencana terdaftar extensible di registry namun `is_tenant_product=false` dan
  status `draft`, sehingga tidak muncul di `availableProducts()` dan tidak bisa
  diaktifkan/diprovisioning. Tidak ada klaim integrasi.
- Product Management `/saas/products*` mendukung CRUD registry, versi, status transition,
  repository sync read-only, integration status, audit aplikasi 13 kategori berbasis bukti.
- Test: `ProductManagementAuditTest` (13 products, 5 available), `CorePlatformTest`,
  `ProductBlueprintTest`.
