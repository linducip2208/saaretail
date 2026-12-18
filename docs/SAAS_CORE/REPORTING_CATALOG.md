# REPORTING CATALOG — SAAS CORE + POS ECOSYSTEM

Katalog aktual tersimpan di tabel central `report_definitions` (unique `(scope, report_key)`):
**79 definisi** = **21 platform** + **28 company** + **30 produk POS (`planned`)**.
Implementasi lengkap: `COMPLETE_REPORTING_CATALOG_AND_PRINT_BLUEPRINT.md`.

## 1. Platform (`scope=platform`, 21 tersedia)
Operational: `executive`, `companies`, `products`, `product_tenants`, `subscriptions`,
`renewals`, `provisioning`, `tenant_health`, `integration_health`, `licenses`, `devices`,
`audit_activity`, `plan_adoption`, `plan_quota_pressure`.
Financial: `invoices`, `payments`, `reconciliation`, `refunds`, `revenue_by_product`,
`revenue_by_company`, `mrr_by_plan`.
Filter: `from`, `to`; output: HTML/PDF/XLSX/CSV/print.

## 2. Company (`scope=company`, 28 tersedia)
Consolidated/financial: `consolidated_sales`, `consolidated_expense`, `consolidated_profit_loss`,
`sales_by_product`, `sales_by_outlet`, `expense_by_product`, `expense_by_outlet`,
`product_performance`, `outlet_performance`, `branch_performance`, `purchase_summary`,
`cash_flow`, `tax_summary`, `payment_report`, `reconciliation`, `data_completeness`.
Inventory: `stock_balance`, `stock_card`, `stock_movement`, `stock_transfer`,
`stock_adjustment`, `stock_opname`, `low_stock`, `stock_valuation`, `expired_stock`,
`batch_report`, `warehouse_report`, `branch_stock_comparison`.
Filter: `from,to,currency,product_id,outlet_id,branch_id,warehouse_id,threshold`; scope outlet
user diterapkan backend (`allowedOutletIds`); nilai kosong = `INCOMPLETE`, multi-currency dipisah.
Rekonsiliasi inventory: saldo `stock_balances` vs `stock_movements`, qty × `cost_price`;
teruji qty 120, valuasi 1.800.000 pada 2 outlet (`ReportEngineTest`).

## 3. Produk POS (`status=planned`, 30 definisi)
5 produk × 6 laporan per produk (retail, resto, bengkel, laundry, apotek). Adapter produk
belum di-mount; generate/export/schedule ditolak sampai repo & adapter tersedia.

## 4. Report Engine & Export
- `ReportCatalogService` → katalog; generate via `ReportEngineService` → `report_runs` + audit.
- Export async `report_exports` + `ExportReportJob` (CSV UTF-8 BOM + formula-injection guard,
  XLSX `SimpleXlsxService`, PDF DomPDF), private storage, progress, retry, expiry 24 jam,
  download berotorisasi tenant/user + audit; cross-company 404.
- Scheduler `report_schedules` + `saas:reports:run-scheduled` menyimpan scope user/outlet.
- Template: `resources/views/reports/table.blade.php`, `reports/pdf.blade.php`,
  `saas/report-show.blade.php`, `app/pages/workspace-report-show.blade.php`; halaman index
  menampilkan katalog per kategori.
- Bukti: `ReportEngineTest` (3 test), `EventReportingTest` (regresi), `TenantPlanBillingTest`
  (laporan plan). Gap: laporan produk eksternal, bank reconciliation, kurs otomatis, chunk
  query jutaan baris, page number PDF eksplisit, benchmark/load export.
