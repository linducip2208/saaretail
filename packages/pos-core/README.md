# packages/pos-core

Shared domain POS lintas 5 aplikasi (`InventoryLedger` FEFO multi-branch/warehouse/batch,
`SalesEngine` transaksi penjualan + pembayaran + rollback stok, dan layanan vertikal PDO
`Vertical/RestoService`, `BengkelService`, `LaundryService`, `ApotekService`). Diuji
`PosCoreFoundationTest`, `PosWorkflowsTest`, dan `VerticalDomainRuntimeTest` (di atas skema
Product Tenant hasil migrasi nyata). Status: lapisan domain backend teruji; endpoint HTTP/UI
per aplikasi menyusul.
