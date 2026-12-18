# REPORT & PRINT STANDARD — SAAS CORE v2.32.0

## Prinsip

Satu sumber array laporan (`ReportCenterService`) dipakai identik untuk HTML, PDF, XLSX,
CSV, dan browser print. Laporan bisnis berasal dari `financial_entries` (event POS);
laporan platform berasal dari tabel platform (subscription, invoice, lisensi, product
tenant, audit). Keduanya tidak dicampur.

## Laporan platform (`/saas/reports`, permission `reports.view`) — 18

`executive`, `companies`, `products`, `product_tenants`, `subscriptions`, `renewals`,
`invoices`, `payments`, `reconciliation`, `refunds`, `revenue_by_product`,
`revenue_by_company`, `licenses`, `devices`, `provisioning`, `tenant_health`,
`integration_health`, `audit_activity`.

## Laporan company (`/app/workspace/reports`) — 16

`consolidated_sales`, `consolidated_expense`, `consolidated_profit_loss`, `sales_by_product`,
`sales_by_outlet`, `expense_by_product`, `expense_by_outlet`, `product_performance`,
`outlet_performance`, `branch_performance`, `purchase_summary`, `cash_flow`, `tax_summary`,
`payment_report`, `reconciliation`, `data_completeness`.

Filter: `from`, `to`, `currency`, `product_id`, `outlet_id`/`branch_id`.
- Multi-currency: laporan per currency; currency lain di `meta.excluded_currencies`.
- Completeness: nilai sumber tidak ada = `null`/`INCOMPLETE` (bukan nol); total hanya dihitung
  jika semua baris lengkap; reconciliation `reconciled_by_source_events` vs
  `unreconciled_incomplete_sources`.
- Scope outlet: non-owner hanya outlet assigned; request outlet di luar scope → 403;
  query backend difilter `whereIn outlet_id`. Export memakai data scope yang sama.
- Meta laporan: company (legal_name/address/tax_id/timezone), outlet scope, period,
  currency, generated_at, generated_by, data_completeness, reconciliation_status,
  last_synchronization.

## Format output

| Format | Implementasi |
|---|---|
| HTML | `reports/table.blade.php` (header meta, tabel, totals) |
| PDF | `reports/pdf.blade.php` + DomPDF; branding white-label (logo, nama, tagline, warna, footer, hide platform branding) |
| XLSX | `SimpleXlsxService::downloadMulti` (Summary meta+total, Detail numeric columns) |
| CSV | stream UTF-8 BOM, prefix `'` untuk sel berawalan `= + - @` (formula injection) |
| Print | CSS `@media print` A4 landscape, header tabel berulang, tombol `window.print()` |

Bukti: `EventReportingTest::test_platform_and_company_report_center_exports`,
`WhiteLabelPlatformTest::test_tenant_branding_override_fallback_cross_company_and_pdf`,
`CompanyProfileAndApiTest::test_company_reports_are_scoped_to_accessible_outlets_for_cashier`.

## Keterbatasan jujur

- Nomor halaman PDF belum eksplisit (footer memuat meta & disclaimer); styling Excel minimal.
- Export async/chunked untuk dataset sangat besar belum diimplementasikan (sinkron stream).
- Rekonsiliasi bank eksternal & laporan pajak detail (PPN/PPh) belum.
