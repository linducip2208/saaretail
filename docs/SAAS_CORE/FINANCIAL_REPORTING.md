# FINANCIAL REPORTING & REPORT CENTER — SAAS CORE v2.30.0

## 1. Prinsip

- Laporan dibangun dari query nyata; tidak ada data dummy/angka fabrikasi.
- **Multi-currency**: laporan per currency; event dengan currency berbeda tidak dijumlahkan.
  Currency lain dicantumkan di `meta.excluded_currencies`.
- **Completeness**: nilai yang sumbernya tidak ada = `null` / tampil `INCOMPLETE`, bukan nol.
  Total suatu metrik hanya dihitung bila semua baris memiliki nilai metrik tersebut
  (`totals_complete[metric] = true`); jika ada produk tanpa event, total menjadi `null`
  dan `data_completeness = partial` (atau `no_data` bila tidak ada entry sama sekali).
- **Reconciliation**: `reconciled_by_source_events` bila seluruh baris lengkap; selain itu
  `unreconciled_incomplete_sources`. `last_synchronization` diambil dari
  `financial_source_status.last_event_at`.
- **Profit**: gross profit = net sales − COGS; net profit = gross profit − operating expense;
  hanya dihitung bila komponen tersedia (jika tidak → `null`).
- **Cash**: `payment_received` diutamakan; fallback `cash_collected`; dikurangi
  `cash_refunded`; jika tidak ada sumber kas → `null`.

## 2. Pemetaan event ke entry (`FinancialReportService::EVENT_MAP`)

| Event | Entry types |
|---|---|
| `sale.completed` | `gross_sales`, `discounts`, `tax`, `net_sales`, `cogs`, `cash_collected`, `receivable`, `inventory_value` (alias field didukung) |
| `sale.refunded` | `refunds` |
| `payment.received` | `payment_received` |
| `payment.refunded` | `cash_refunded` |
| `expense.recorded` | `operating_expense` |
| `purchase.received` | `purchase_cost` |
| `inventory.summary` | `inventory_value`, `cogs` |

`financial_entries.entry_key = event_id:entry_type:outlet` unik → idempoten. `occurred_on`
disimpan `Y-m-d` dan `period` `Y-m`.

## 3. Report Center

Service: `App\Services\Saas\ReportCenterService`. Satu sumber array laporan
(`key`, `title`, `columns`, `rows`, `numeric_columns`, `meta`, `orientation`, opsional
`totals`/`totals_complete`) dipakai untuk semua format:

| Format | Implementasi |
|---|---|
| HTML | `resources/views/saas/report-show.blade.php` / `resources/views/app/pages/workspace-report-show.blade.php` + `resources/views/reports/table.blade.php` |
| PDF | `resources/views/reports/pdf.blade.php` via DomPDF (A4, header/footer, tanda tangan) |
| XLSX | `SimpleXlsxService::downloadMulti` — sheet Summary (meta + total) + Detail (angka sebagai numeric) |
| CSV | stream download UTF-8 BOM; string berawalan `= + - @` diberi prefix `'` (formula injection); total disertakan |
| Print | CSS `@media print` (sembunyikan navigasi, ulangi header tabel, page-break) + tombol `window.print()` |

### Laporan platform (`/saas/reports`, permission `reports.view`)

18 laporan: `executive`, `companies`, `products`, `product_tenants`, `subscriptions`,
`renewals`, `invoices`, `payments`, `reconciliation`, `refunds`, `revenue_by_product`,
`revenue_by_company`, `licenses`, `devices`, `provisioning`, `tenant_health`,
`integration_health`, `audit_activity`.

### Laporan company (`/app/workspace/reports`)

10 laporan: `consolidated_sales`, `consolidated_expense`, `consolidated_profit_loss`,
`sales_by_product`, `sales_by_outlet`, `expense_by_product`, `expense_by_outlet`,
`product_performance`, `outlet_performance`, `data_completeness`.

Filter: `from`, `to`, `currency` (3 huruf), `product_id`, `outlet_id`. Semua laporan company
dibatasi `company_tenant_id = tenant aktif`; company lain tidak dapat melihat entry company
ini (teruji).

## 4. Migrasi

`2026_12_18_000007_events_financial_reports_integration.php` (aditif):
kolom `currency` pada `subscription_invoices` dan `subscription_payments`; tabel
`event_outbox`, `event_inbox`, `financial_entries`, `financial_source_status`,
`company_webhooks`, `company_api_keys`, `payment_webhook_events`.

## 5. Bukti test

`EventReportingTest`:
- konsolidasi IDR lengkap (gross/discount/net/COGS/gross profit/opex/net profit/cash) +
  pengecualian currency USD;
- produk tanpa event → partial, total null, missing `no_events`;
- 18 laporan platform + 10 laporan company render; CSV formula injection; XLSX; PDF `%PDF`;
- isolasi company B.
