# 13 — CENTRAL WAREHOUSE & STOCK TRANSFER

## Workflow status

`DRAFT → REQUESTED → APPROVED → IN_TRANSIT → RECEIVED → COMPLETED`; `CANCELLED` diizinkan
sebelum `IN_TRANSIT` (setelah dikirim tidak dihapus; koreksi lewat retur/rekonsiliasi).

Implementasi `StockTransferService` (DB tenant/product tenant):
- `createDraft(fromOutletId, toOutletId, items, userId, fromWarehouseId?, toWarehouseId?)`
  → nomor transfer unik, status `draft`, item tervalidasi.
- `request(transfer)` → `requested` (+ requested_by/at); `approve` → `approved`;
  `ship` → `in_transit`, kurangi saldo sumber via `InventoryService` movement
  `transfer_out` (ledger mencatat referensi transfer); `receive(receivedItems?)` →
  `received`, tambah saldo tujuan `transfer_in`, catat selisih bila qty diterima berbeda
  (`discrepancy_notes`); `complete` → `completed`; `cancel` hanya sebelum in_transit.
- Semua transisi dalam DB transaction + lock; validasi outlet asal/tujuan milik tenant yang
  sama dan user berwenang; tidak boleh transfer ke outlet tak dikenal.
- Gudang pusat = outlet/warehouse dengan `warehouses.type=warehouse`; saldo gudang pusat dan
  cabang terpisah (`stock_balances.warehouse_id`).

## Kolom tambahan `stock_transfers`

`from_warehouse_id`, `to_warehouse_id`, `requested_by/at`, `approved_by/at`,
`in_transit_at`, `received_by/at`, `completed_at`, `discrepancy_notes`.

## API/UI/Bukti

- Engine dapat dipanggil controller/API produk; API Core menyediakan `GET /inventory/balances`
  dan `GET /inventory/transfers` (scope outlet user). UI transfer existing POS Retail
  dipertahankan; test engine mencakup alur lengkap draft→completed, validasi stok kurang,
  selisih penerimaan, dan pembatalan setelah in-transit ditolak.
- Bukti: `tests/Feature/Saas/InventoryArchitectureTest.php`.

## Gap

Endpoint/controller transfer di aplikasi eksternal serta laporan inventory lintas produk
menunggu migration bundle/repo produk di-mount.
