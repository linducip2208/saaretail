# 12 — INVENTORY & STOCK ARCHITECTURE

## Model

`PRODUCT TENANT → BRANCH (outlet) → WAREHOUSE/WORK AREA → PRODUCT/VARIANT/BATCH → STOCK BALANCE`

- Existing POS Retail: `products.current_stock` (ringkasan), `stock_movements` (ledger
  `type in/out`, `quantity`, `outlet_id`, `reference_type/id`, `batch_number`, `expired_date`,
  `notes`), `stock_opnames` + items, `stock_transfers` + items.
- Implementasi v2.34.0 menambah:
  - `stock_balances`: `outlet_id`, `warehouse_id` nullable, `product_id`,
    `product_variant_id` nullable, `batch_number` nullable, `expired_date` nullable,
    `quantity` decimal(15,2), unique index scope + index product.
  - `stock_movements`: kolom `warehouse_id`, `unit`, `reason`, `created_by`, `movement_type`
    (extended type), tetap kompatibel dengan `type`.
  - `InventoryService` (ledger engine): `recordIn`, `recordOut`, `balance`, `branchStock`,
    `companyStock`, `lowStock`; update `stock_balances` + `products.current_stock` dalam
    transaksi DB; menolak stok negatif kecuali configured allow negative; setiap perubahan
    menghasilkan row `stock_movements` (audit trail).
  - Movement types: `purchase_receipt`, `sales_issue`, `sales_return`, `purchase_return`,
    `transfer_out`, `transfer_in`, `adjustment`, `stock_opname`, `production_consumption`,
    `waste`, `expired_stock`, `opening_balance`.

## Dua mode operasional

- **Independent Stock**: tiap cabang/gudang mengelola stok sendiri; pembelian/penjualan/
  opname sesuai outlet/gudang.
- **Central Warehouse**: gudang pusat mendistribusikan ke cabang via transfer; saldo pusat
  dan cabang tetap terpisah; transfer mencatat keluar (sumber berkurang) dan penerimaan
  (tujuan bertambah) di ledger; status in-transit dilacak di dokumen transfer.
- Mode dapat dikonfigurasi per company/product tenant (config/metadata), tidak memaksa satu
  struktur identik untuk semua industri.

## Integritas & laporan

- Transaksi DB + lock row saldo; cegah stok negatif; tidak ada update saldo tanpa movement.
- Laporan wajib: Stock Balance per Branch/Warehouse, Stock Movement, Stock Card, Stock
  Valuation, Low Stock, Stock Opname, Transfer Report, Expired Stock (produk relevan).
- Laporan konsolidasi menampilkan dimensi cabang & gudang; scope mengikuti user permission.
- Produk eksternal (RestO ingredient/recipe, Bengkel spare part, Laundry material, Apotek
  batch/FEFO) memakai prinsip sama dengan domain-specific implementation; belum diimplementasi
  di host sampai repo di-mount.
