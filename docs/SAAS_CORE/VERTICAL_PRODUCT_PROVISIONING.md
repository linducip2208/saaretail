# Vertical Product Provisioning (POS RestO, Bengkel, Laundry, Apotek)

Tanggal: 2026-12-19 — v2.42.0

## Ringkasan
Registrasi publik `POST /daftar` dengan `product_slug` salah satu produk vertikal kini:

1. membuat tenant company + DB retail (alur existing),
2. membuat `ProductSubscription` trial per produk (`TenantPlanService::subscribe`, siklus billing sesuai form),
3. mengaktifkan `TenantProductEntitlement`,
4. memprovisioning `ProductTenant` dengan database terisolasi (`pt_<produk>_<hash>`) berisi skema domain nyata,
5. bootstrap outlet/cabang `PUSAT` + akun owner di DB produk,
6. health check tabel wajib + mencatat audit `tenant.product_provisioned`.

Jika adapter/migrasi produk belum tersedia atau provisioning gagal, registrasi tetap tersimpan,
`ProductSubscription` tetap dibuat, kegagalan dicatat sebagai audit `tenant.product_provisioning_failed`
dan dapat di-retry dari panel `/saas/product-tenants`.

## Sumber migrasi produk (`config('saas.product_adapters')`)
| Produk | Direktori migrasi | Tabel wajib health | Tabel domain |
|---|---|---|---|
| `pos-resto` | `database/product-migrations/pos-resto` | `users`, `outlets` | `resto_tables`, `menu_categories`, `menu_items`, `reservations`, `resto_orders`, `resto_order_items`, `kitchen_tickets` |
| `pos-bengkel` | `database/product-migrations/pos-bengkel` | `users`, `branches` (outlet table) | `customers`, `vehicles`, `spare_parts`, `work_orders`, `work_order_items`, `work_order_status_histories` |
| `pos-laundry` | `database/product-migrations/pos-laundry` | `users`, `outlets` | `customers`, `laundry_services`, `laundry_orders`, `laundry_order_items`, `laundry_status_histories`, `laundry_pickups` |
| `pos-apotek` | `database/product-migrations/pos-apotek` | `users`, `outlets` | `medicines`, `medicine_batches`, `prescriptions`, `prescription_items`, `dispensing_logs` |

Override path tetap didukung lewat env:
`POS_RESTO_MIGRATIONS_PATH`, `POS_BENGKEL_MIGRATIONS_PATH`, `POS_LAUNDRY_MIGRATIONS_PATH`,
`POS_APOTEK_MIGRATIONS_PATH`.

## Bukti otomatis
- `tests/Feature/Saas/VerticalProductProvisioningTest.php` (2 test):
  - registrasi `/daftar` untuk keempat produk: `ProductSubscription` trial + siklus yearly,
    entitlement enabled, `ProductTenant` active/health ok, DB unik & terpisah dari DB company,
    seluruh tabel domain ada, owner + outlet/cabang `PUSAT` ter-seed, tulis data domain nyata
    (order RestO, batch Apotek) tidak bocor ke DB retail.
  - kegagalan adapter (`pos-bengkel.migrations_path=null`) tidak membatalkan registrasi,
    tetap membuat `ProductSubscription`, tidak membuat `ProductTenant`, audit gagal tercatat.
- Targeted suite: `VerticalProductProvisioningTest`, `ProductTenantTest`, `SaasLandingPricingTest`,
  `TenantPlanBillingTest`, `SubscriptionBillingTest` — **29 passed / 493 assertions**.

## Registrasi `/daftar` (v2.42.0) & API operasional (v2.45.0)
- `/daftar` produk vertikal kini otomatis membuat `ProductSubscription` trial + `ProductTenant` DB terisolasi
  (lihat `docs/SAAS_CORE/VERTICAL_PRODUCT_PROVISIONING.md`).
- API operasional `/api/v1/vertical/{product}/...` telah tersedia untuk seluruh alur inti 4 produk
  (lihat `docs/SAAS_CORE/VERTICAL_DOMAIN_SERVICES.md`); UI aplikasi khusus tetap TODO.
- Test terkait: `VerticalProductProvisioningTest` (2 test / 155 assertion) dan `VerticalApiTest` (3 test / 134 assertion).

## Batas jujur (belum)
- Endpoint HTTP/API runtime dan UI operasional untuk RestO/Bengkel/Laundry/Apotek (CRUD order,
  kitchen display, work order, tahap laundry, resep/FEFO) **belum** ada di host/repo aplikasi;
  batch ini menyelesaikan database terisolasi + provisioning + subscription, belum aplikasi frontend/API.
- Uji isolasi MySQL nyata (bukan SQLite test) dan provisioning async queue worker produksi belum dijalankan.
