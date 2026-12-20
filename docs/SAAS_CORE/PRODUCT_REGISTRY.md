# PRODUCT REGISTRY — SAAS CORE v2.32.0

Sumber kode: `App\Services\Saas\ProductRegistryService::defaults()` (`saas_products`).

## Produk terdaftar (13)

| Slug | Nama | Tipe | Status | Integrasi |
|---|---|---|---|---|
| `saas-core` | SAAS CORE | platform induk | published | internal |
| `pos-retail` | POS Retail | tenant product | published | host legacy aktif + event otomatis ke Event Bus; repo eksternal `linducip2208/posretail` audit 66 WARNING (isolasi/integrasi SAAS CORE belum ada) |
| `saaretail` | SAARetail | repository terkait (`is_related_repository`) | published | bukan produk tenant sampai keputusan final |
| `pos-resto` | POS RestO | tenant product | published | host adapter + migration bundle siap; provisioning async MySQL lokal terverifikasi; event `resto.order.completed` otomatis; repo eksternal audit 66 WARNING |
| `pos-bengkel` | POS Bengkel | tenant product | published | host adapter + migration bundle siap; event `workshop.service.invoiced` otomatis; repo eksternal audit 69 WARNING |
| `pos-laundry` | POS Laundry | tenant product | published (repo private) | host adapter + migration bundle siap; event `laundry.order.completed` otomatis; repo eksternal private/404 NOT AUDITED |
| `pos-apotek` | POS Apotek | tenant product | published | host adapter + migration bundle siap; event `pharmacy.sale.dispensed` otomatis; repo eksternal audit 35 FAIL (tree GitHub 0 file - perlu perbaikan repo) |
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
  `ProductBlueprintTest`, `ProductEventConnectivityTest`.
- Audit 2026-12-20 (fresh, 13 kategori): SAAS CORE 90 PASS; SAARetail 89 PASS; POS Retail 66
  WARNING (multi-tenant isolation 20, SAAS CORE integration 25); POS RestO 66 WARNING; POS
  Bengkel 69 WARNING; POS Laundry NOT AUDITED; POS Apotek 35 FAIL. Blueprint 5 POS = 100%
  kontrak (154 fitur `contracted`), `implementation_score` tetap 0/100 sampai bukti repo
  aplikasi eksternal diverifikasi.
- Host POS Retail dan 4 vertikal host sudah otomatis mengirim event transaksi ke Event Bus
  (`ProductEventPublisher` / `VerticalEventPublisher`); ini konektivitas host/adapter, bukan
  bukti implementasi repo aplikasi eksternal.
