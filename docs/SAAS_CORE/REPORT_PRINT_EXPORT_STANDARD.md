# 22 — REPORT PRINT & EXPORT STANDARD

## Satu sumber data

`ReportCenterService` menghasilkan array `{key,title,columns,rows,numeric_columns,meta,
orientation,totals,totals_complete}`; format HTML/PDF/XLSX/CSV/print memakai array yang sama
sehingga angka identik.

| Format | Implementasi | Catatan |
|---|---|---|
| HTML | `reports/table.blade.php` + `saas/report-show` / `app/pages/workspace-report-show` | filter, totals, INCOMPLETE |
| PDF | `reports/pdf.blade.php` + DomPDF A4 | header company/brand, meta, tabel, total, tanda tangan, footer branding |
| XLSX | `SimpleXlsxService::downloadMulti` | sheet Summary (meta+total) + Detail (numeric columns) |
| CSV | streamDownload UTF-8 BOM | prefix `'` untuk sel `= + - @` (formula injection) |
| Print | `@media print` A4 landscape | nav/no-print disembunyikan, header tabel berulang, `window.print()` |

## Header & isi dokumen

Company name/brand/logo (white-label), product/application context (meta), branch/outlet
scope, full address (company address), report title, period, filter, generated_at/by,
timezone, page/footer, summary, detail table, total, signature area (PDF).
Nilai kosong ditampilkan `INCOMPLETE`/`-`, bukan nol. Angka format Indonesia pada PDF/HTML
(`number_format(..., '.', ',')`).

## Scope & keamanan export

- Non-owner hanya outlet accessible; `outlet_id` di luar scope → 403 sebelum data dibuat.
- Export PDF/XLSX/CSV memakai `allowedOutletIds` yang sama dengan HTML.
- Laporan platform `/saas/reports` butuh `reports.view`; laporan company `/app/workspace/reports`
  di tenant session + scope outlet.
- Branding white-label diterapkan pada PDF invoice/report & email; `hide_platform_branding`
  menghilangkan teks platform.

## Gap

Nomor halaman PDF eksplisit belum, styling Excel minimal, export async/chunked dataset
sangat besar belum. Bukti: `EventReportingTest`, `WhiteLabelPlatformTest`,
`CompanyProfileAndApiTest`.
