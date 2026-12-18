# 21 — FINANCIAL REPORTING ARCHITECTURE

## Dua sumber terpisah

- **Laporan bisnis POS** (`FinancialReportService`): dari `financial_entries` (event POS)
  dengan `company_tenant_id`, `product_id`, `outlet_id`, `currency`, `period`, `occurred_on`,
  `entry_type`, `amount`, `entry_key` unik. Tidak mencampur pendapatan subscription platform.
- **Laporan platform** (`ReportCenterService::platformReport`): tabel central (tenant,
  subscription, invoice, payment, refund, license, product tenant, audit).

## Aturan perhitungan

- Multi-currency: laporan per currency; currency lain di `meta.excluded_currencies`; tidak
  menjumlah mata uang berbeda tanpa kurs.
- Completeness: nilai sumber tidak ada = `null` / `INCOMPLETE` (bukan nol); total hanya
  dihitung bila semua baris lengkap; `data_completeness` `complete|partial|no_data`;
  `reconciliation_status` `reconciled_by_source_events|unreconciled_incomplete_sources`.
- Profit: gross profit = net sales − COGS; net profit = gross profit − operating expense;
  cash = payment_received/cash_collected − cash_refunded; selalu null bila komponen hilang.
- Mapping event: `sale.completed`, `sale.refunded`, `payment.received/refunded`,
  `expense.recorded`, `purchase.received`, `inventory.summary`, plus domain `resto.*`,
  `workshop.*`, `laundry.*`, `pharmacy.*` (termasuk `pharmacy.expiry.writeoff` → opex).
- Filter: company (dari auth), `from`, `to`, `currency`, `product_id`, `outlet_id/branch_id`;
  `allowedOutletIds` backend untuk non-owner.
- Meta: company legal/address/tax/timezone, outlet scope, generated_at/by, last_sync.

## Laporan company (16)

consolidated_sales, consolidated_expense, consolidated_profit_loss, sales_by_product,
sales_by_outlet, expense_by_product, expense_by_outlet, product_performance,
outlet_performance, branch_performance, purchase_summary, cash_flow, tax_summary,
payment_report, reconciliation, data_completeness.

## Gap

Rekonsiliasi bank eksternal, konversi kurs otomatis, dan laporan inventory valuation lintas
cabang dari `stock_balances` (di luar event) belum dihubungkan ke Report Center.
Bukti: `EventReportingTest`, `CompanyProfileAndApiTest`.
