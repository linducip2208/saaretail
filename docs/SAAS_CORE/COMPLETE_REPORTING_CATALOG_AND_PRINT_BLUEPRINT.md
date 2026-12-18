# COMPLETE REPORTING CATALOG & PRINT BLUEPRINT — SAAS CORE v2.34.0

Dokumen ini adalah sumber katalog & arsitektur Report Center (target 100/100). Implementasi
aktual: `ReportCatalogService` (`report_definitions`), `ReportEngineService`, `ReportCenterService`,
`InventoryReportService`, `ReportController`, `TenantReportController`, `ExportReportJob`,
`RunScheduledReports`, views `reports/table|pdf`, `saas/report*`, `app/pages/workspace-report*`.
Status jujur: laporan platform/company/inventory tersedia & teruji di host; laporan produk
eksternal berstatus `planned` sampai adapter repo produk di-mount.

## 1. Report Engine Standard

Komponen wajib: catalog (`report_definitions`), categories, definitions, permissions
(`reports.view`/RBAC), filters, query services (per domain, bukan satu query generik),
templates (HTML/PDF/XLSX/CSV), preview, scheduling (`report_schedules`), export async
(`report_exports` + `ExportReportJob`), printing (CSS print), history (`report_runs`), audit
(`SaasAuditLog` action `report.*`). Adapter per produk: `data_source = product_adapter:<slug>`
dengan definisi domain masing-masing; produk eksternal belum diimplementasi di host.

## 2. Protokol katalog & field wajib

Setiap definisi memiliki: **Report ID** (`report_key`), **Report name**, **Description**,
**Product** (`saas-core` / POS slug / company), **Category**, **Data source**, **Permission**,
**Available filters**, **Calculation rules**, **Output formats**, **Branch scope**,
**Tenant scope**, **Reconciliation method**, **Test case**. Semua definisi tersimpan di
`report_definitions` dan diekspos via `GET /api/core/v1/reports/catalog` & halaman
`/saas/reports` / `/app/workspace/reports`.

Format standar: `html, pdf, xlsx, csv, print`. Filter umum financial: `from, to, currency,
product_id, outlet_id/branch_id`; inventory tambah `warehouse_id, threshold`.

## 3. Katalog SAAS CORE Operational Reports (18, status `available`)

Semua: Product `saas-core`, Data source `central`, Permission `reports.view`, Branch scope
`false`, Tenant scope `false`, Reconciliation `platform_consistency`, Output `html,pdf,xlsx,
csv,print`; Test case: render + export PDF/XLSX/CSV via `ReportEngineTest`/`EventReportingTest`.

| Report ID | Report Name | Category | Filters | Calculation / Test case |
|---|---|---|---|---|
| `executive` | Executive Dashboard | operational | from,to | hitung count/revenue table platform; test render+export |
| `companies` | Company Register | operational | from,to | daftar tenant + subscription/plan; test CSV injection & PDF |
| `products` | Product Register | operational | from,to | registry 13 produk + status/integrasi; test render |
| `product_tenants` | Product Tenant Register | operational | from,to | daftar product tenant + DB status/health; test render |
| `subscriptions` | Subscription Register | operational | from,to | subscription + plan + periode; test render |
| `renewals` | Renewal Forecast | operational | from,to | subscription trial/active/past_due jatuh tempo ≤ to; test render |
| `provisioning` | Provisioning Report | operational | from,to | job provisioning 200 terbaru; test render |
| `tenant_health` | Tenant Health Report | operational | from,to | product tenant status/health/error; test render |
| `integration_health` | Integration Health Report | operational | from,to | produk integrasi/repo/audit; test render |
| `licenses` | License Report | operational | from,to | license + device terpakai/limit; test render |
| `devices` | Device Activation Report | operational | from,to | device lisensi + status; test render |
| `audit_activity` | Audit Activity Report | audit_security | from,to | audit log periode (limit 200); test render + permission `audit.view`/`reports.view` |

## 4. Katalog SAAS CORE Financial Reports (6, status `available`)

| Report ID | Nama | Category | Filters | Calculation / Reconciliation |
|---|---|---|---|---|
| `invoices` | Invoice Register | financial | from,to | invoice central periode (amount/currency/status); rekon dengan invoice table |
| `payments` | Payment Collection | financial | from,to | payment + refunded + currency + status; rekon dengan `subscription_payments` |
| `reconciliation` | Payment Reconciliation | financial | from,to | verified sum vs invoice amount → match/pending/review |
| `refunds` | Refund Report | financial | from,to | credit note periode; rekon dengan `billing_credit_notes` |
| `revenue_by_product` | Revenue by Product | financial | from,to | financial_entries per product/currency (omzet POS, bukan subscription) |
| `revenue_by_company` | Revenue by Company | financial | from,to | invoice paid per tenant/currency; rekon invoice paid |

Test case: `EventReportingTest::test_platform_and_company_report_center_exports`,
`ReportEngineTest`.

## 5. Katalog Laporan Company Consolidated & Financial (16, status `available`)

Product `saas-core` (company scope), Data source `central_financial_entries`, Permission
`reports.view`, Tenant scope `true`, Branch scope `true` (filter backend `allowedOutletIds`),
Output `html,pdf,xlsx,csv,print`, Reconciliation `financial_entries_event_reconciliation`.
Definisi metrik (berlaku semua produk agar istilah konsisten):
- Gross Sales = sum entry `gross_sales`; Discounts = `discounts`; Refunds = `refunds`;
  Tax = `tax`; Net Sales = `net_sales` atau Gross−Discounts−Refunds.
- COGS = `cogs`; Gross Profit = Net Sales−COGS; Operating Expense = `operating_expense`;
  Net Profit = Gross Profit−Operating Expense.
- Cash Collected = `payment_received` (atau `cash_collected`) − `cash_refunded`.
- Receivables = `receivable`; Purchase Cost = `purchase_cost`; Inventory Value = `inventory_value`.
- Nilai sumber tidak ada = `null`/`INCOMPLETE` (bukan nol); total hanya jika semua baris
  lengkap; currency dipisah (`excluded_currencies`).

| Report ID | Nama | Category | Filters | Calculation / Test case |
|---|---|---|---|---|
| `consolidated_sales` | Consolidated Sales | financial | from,to,currency,product_id,outlet_id | semua metrik penjualan; test EventReporting + CompanyProfile |
| `consolidated_expense` | Consolidated Expense | financial | sama | opex+purchase cost; test |
| `consolidated_profit_loss` | Consolidated P&L | financial | sama | net sales, COGS, gross/net profit, complete/missing; test |
| `sales_by_product` | Sales by Product | sales_expense | sama | agregasi product; test |
| `sales_by_outlet` | Sales by Outlet | branch | sama | agregasi outlet; test |
| `expense_by_product` | Expense by Product | sales_expense | sama | agregasi product; test |
| `expense_by_outlet` | Expense by Outlet | branch | sama | agregasi outlet; test |
| `product_performance` | Product Performance | sales_expense | sama | performa + completeness; test |
| `outlet_performance` | Outlet Performance | branch | sama | performa outlet; test |
| `branch_performance` | Branch Performance | branch | sama | alias performa branch; test |
| `purchase_summary` | Purchase Summary | financial | sama | purchase cost, cash, receivable; test |
| `cash_flow` | Cash Flow Report | financial | sama | cash (− opex) per baris; test |
| `tax_summary` | Tax Summary | financial | sama | tax, net/gross sales; test |
| `payment_report` | Payment Collection | financial | sama | cash collected, receivable, refunds; test |
| `reconciliation` | Financial Reconciliation | financial | sama | entries/complete/missing; test |
| `data_completeness` | Data Completeness | financial | sama | status per produk/outlet; test |

## 6. Katalog Inventory Reports (12, status `available`, sumber tenant ledger)

Data source `tenant_inventory_ledger`, Category `inventory`, Permission `reports.view`,
tenant scope `true`, branch scope `true` (`allowedOutletIds` + `outlet_id`/`X-Branch-Id`),
filters `product_id,outlet_id,branch_id,warehouse_id` (+ `threshold`), Reconciliation
`stock_balances_vs_stock_movements`. Sumber: `stock_balances`, `stock_movements`,
`stock_transfers`, `stock_opnames`, `warehouses`, `products.cost_price`.

| Report ID | Nama | Calculation | Test case |
|---|---|---|---|
| `stock_balance` | Stock Balance | saldo per outlet/gudang/produk/batch/expired; nilai qty*cost | `ReportEngineTest::test_inventory_reports_*` |
| `stock_card` | Stock Card | riwayat movement per produk | test render |
| `stock_movement` | Stock Movement | 500 movement terbaru + tipe/referensi/alasan | test render |
| `stock_transfer` | Stock Transfer | transfer + status + item + discrepancy | test reconcile transfer |
| `stock_adjustment` | Stock Adjustment | movement adjustment/opname/waste/expired | test render |
| `stock_opname` | Stock Opname | opname + jumlah item + status | test render |
| `low_stock` | Low Stock | saldo ≤ threshold (default 5) | test render |
| `stock_valuation` | Stock Valuation | qty × cost per produk/outlet/gudang | test sum 120 qty = 1.800.000 |
| `expired_stock` | Expired Stock | batch expired_date ≤ hari ini | test batch B1 tampil |
| `batch_report` | Batch/Lot Report | saldo ber-batch + expired + nilai | test render |
| `warehouse_report` | Warehouse Report | rekap per outlet/gudang: SKU/qty/nilai | test render |
| `branch_stock_comparison` | Branch Stock Comparison | qty & nilai per outlet/produk | test render |

## 7. Katalog Laporan Produk POS (status `planned`, adapter produk belum di-mount)

Lima produk memiliki definisi katalog tersimpan (`scope=product`, `status=planned`,
`data_source=product_adapter:<slug>`, permission `reports.view`, branch+tenant scope, format
standar, reconciliation `product_ledger_reconciliation`); tidak dapat digenerate sampai
adapter/repo di-mount (`ReportEngineService` menolak status non-available).

- **POS Retail** (`pos-retail`): `retail_sales_summary` (Sales Summary), `retail_purchase_summary`
  (Purchase Summary), `retail_stock_movement` (Stock Movement), `retail_stock_card` (Stock Card),
  `retail_profit_loss` (Profit & Loss), `retail_outlet_performance` (Outlet Performance) —
  category sales/purchasing/inventory/financial/branch; calculation domain retail
  (`orders`, `purchase_orders`, stock ledger).
- **POS RestO** (`pos-resto`): `resto_sales_by_menu`, `resto_kitchen_performance`,
  `resto_food_cost`, `resto_recipe_usage`, `resto_table_turnover`, `resto_profit_loss`.
- **POS Bengkel** (`pos-bengkel`): `bengkel_service_revenue`, `bengkel_work_order_status`,
  `bengkel_mechanic_performance`, `bengkel_sparepart_stock`, `bengkel_profit_loss`,
  `bengkel_vehicle_history`.
- **POS Laundry** (`pos-laundry`): `laundry_order_status`, `laundry_processing_stage`,
  `laundry_revenue`, `laundry_material_usage`, `laundry_pickup_delivery`, `laundry_profit_loss`.
- **POS Apotek** (`pos-apotek`): `apotek_sales_by_medicine`, `apotek_batch_expiry`,
  `apotek_fefo_consumption`, `apotek_prescription_report`, `apotek_stock_valuation`,
  `apotek_profit_loss`.

Setiap laporan produk wajib adapter query domain sendiri (tidak digabung ke query generik),
permission, filter branch/outlet/warehouse, test case calculation + isolation + export
consistency sebelum status menjadi `available`.

## 8. Report Isolation Standard (semua format & scheduler)

Scope ditentukan server dari authenticated context: `tenant_id`/`company_tenant_id` dari
session/token; `allowedOutletIds` dari `User::getAccessibleOutletIds`; `outlet_id/branch_id`
request di luar scope → 403; `warehouse_id` divalidasi dalam outlet scope; parameter
`company_id/product_tenant_id/user_id` client diabaikan. Isolasi diterapkan identik pada
query, preview, PDF, XLSX, CSV, print, scheduled report (`report_schedules` menyimpan
tenant/user/filters termasuk `_allowed_outlet_ids`), background export (`ExportReportJob`
memulihkan tenant context + `finally restore`), download URL (cek `tenant_id`/scope + expiry
24 jam + audit `report.downloaded`), API report (token + membership), dan report cache.
Bukti: `CompanyProfileAndApiTest` (kasir outlet scope/403), `ReportEngineTest` (export
company B 404, delete/access), `EventReportingTest` (isolasi company).

## 9. Print Template & Export Performance

Template formal wajib: company header (nama/legal/logo), product branding (white-label),
branch identity + full address, report title, period, filters, generated timestamp,
generated by, timezone, detail table, subtotal/grand total, page number/footer, signature
section. Implementasi `reports/table.blade.php` (HTML/print) & `reports/pdf.blade.php`
(DomPDF A4 portrait/landscape, page-break, header table berulang, branding, tanda tangan).
XLSX `SimpleXlsxService::buildMulti` (Summary + Detail numeric), CSV UTF-8 BOM + formula
injection guard. Export besar: queue `ExportReportJob` (`tries=3`), progress
(`queued→processing→completed/failed`, 0–100%), file private storage, expiry 24 jam,
authorized download + audit; CSV ditulis streaming ke php://temp; retries via queue. Catatan
jujur: data laporan masih di-generate sebagai array per request/job (belum chunk query
database untuk jutaan baris); load test/benchmark belum dijalankan.

## 10. Testing & Scoring per Report

Automated tests wajib: calculation accuracy (gross/net/discount/tax/refund/COGS/gross profit/
opex/net profit/cash/receivable/payable/inventory valuation), tenant isolation, branch
isolation, product isolation, permission enforcement, export consistency, print data
consistency, PDF/XLSX/CSV consistency, background job isolation, cache isolation, historical
data/snapshot, empty reports, large reports, multi-currency. Bukti saat ini:
`ReportEngineTest` (katalog, export async+schedule+isolasi+inventory reconcile),
`EventReportingTest`, `CompanyProfileAndApiTest`, `InventoryArchitectureTest`.

Scoring tiap laporan: Correctness, Completeness, Security, Isolation, Export accuracy,
Print quality, Performance, Test evidence. **Skor saat ini**:
- Platform (18) & Company financial/consolidated (16): rerata 88/100 — benar & terisolasi,
  export konsisten; kurang: bank reconciliation, kurs, print page-number eksplisit.
- Inventory (12): 90/100 — reconcile dengan ledger & scope outlet; kurang: filter API/UI
  lengkap warehouse di semua laporan, UI stock card drill-down, load test.
- Produk eksternal (30 definisi planned): **0/100 implementasi** (katalog/blueprint tersedia;
  adapter & repo belum di-mount). Tidak ada nilai 100 tanpa rekonsiliasi sumber transaksi.
