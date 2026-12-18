# 11 — BRANCH & LOCATION ARCHITECTURE

## Identitas cabang

`outlets` (DB tenant/product tenant): `id` immutable (PK), `name`, `code` unik, `address`,
`phone`, `province`, `city`, `district`, `postal_code`, `timezone` (default `Asia/Jakarta`),
`location_notes`, `active`, soft delete. Alamat adalah atribut, **bukan identitas keamanan**.
Mapping produk cabang di `outlet_products` (`outlet_id`, `product_slug`, `active`).

## Lokasi fisik

`warehouses` (DB tenant/product tenant): `outlet_id` FK, `name`, `code` unik, `type`
(`warehouse|work_area|storage`), `address`, `location_notes`, `active`.
UI: `/app/workspace` section Gudang & Area Kerja (owner/admin/manager); API Core:
`GET /api/core/v1/warehouses` (filter `X-Branch-Id`, dibatasi outlet accessible user).
Satu cabang dapat memiliki banyak gudang/area kerja; saldo stok dapat disimpan per gudang.

## Akses & scope

- User non-owner dibatasi pivot `user_outlet` (`User::getAccessibleOutletIds`);
  `EnsureCoreTenant` memvalidasi `X-Branch-Id`; laporan & export memfilter `outlet_id`
  backend, di luar scope → 403.
- Owner melihat semua outlet; manager cabang hanya outlet yang ditugaskan.

## Histori alamat

Dokumen transaksi menyimpan snapshot saat dibuat (`LocationSnapshotService`):
- `orders`, `purchase_orders`: `branch_name_snapshot`, `branch_address_snapshot`,
  `branch_city_snapshot`, `branch_province_snapshot`, `branch_timezone_snapshot`,
  `company_name_snapshot`, `company_address_snapshot`, `company_legal_name_snapshot`,
  `company_tax_id_snapshot`.
- `subscription_invoices` (central): `company_name_snapshot`, `company_legal_name_snapshot`,
  `company_address_snapshot`, `company_tax_id_snapshot`, `company_timezone_snapshot`.
Perubahan alamat cabang/company tidak mengubah snapshot historis (diuji
`LocationHistoryAndRbacTest`).

## Gap

- Dokumen aplikasi POS eksternal (RestO/Bengkel/Laundry/Apotek) belum memiliki kolom snapshot
  sampai migration bundle masing-masing di-mount; pola yang sama wajib diadopsi.
