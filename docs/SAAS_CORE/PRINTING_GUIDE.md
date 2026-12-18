# PRINTING GUIDE — SAAS CORE v2.36.1

## Template & format
- **HTML/table** `resources/views/reports/table.blade.php` — preview + `window.print()` (CSS
  `@media print`, `.no-print`).
- **PDF** `resources/views/reports/pdf.blade.php` via DomPDF A4 portrait/landscape, branding
  tenant/reseller (`WhiteLabelService`), header/footer, totals/totals completeness.
- **XLSX** `SimpleXlsxService::buildMulti` (sheet Summary + Detail, numeric columns).
- **CSV** UTF-8 BOM `\xEF\xBB\xBF`, formula-injection guard prefix `'` untuk `= + - @`.
- **Print browser** semua halaman laporan/struk retail existing; template dokumen retail
  existing (invoice, struk, PO, surat jalan, transfer, opname) sudah berjalan di modul retail.

## Data wajib pada dokumen laporan
Company identity/legal/alamat (snapshot), branding/logo, judul laporan, periode, filter,
generated_at, generated_by, timezone, tabel detail, subtotal/grand total, completeness
status, halaman/tanda tangan (footer print).

## Ekspor & keamanan
- Export async: `POST .../reports/{report}/export` → `report_exports` → `ExportReportJob`
  (progress 0–100, status queued/processing/completed/failed/expired) → file private
  `report-exports/{platform|tenant_id}/`, expiry 24 jam, download `GET .../exports/{export}/
  download` cek tenant/scope → 404 lintas tenant, audit `report.exported`/`report.downloaded`.
- Print/export tidak boleh memuat data outlet/tenant di luar scope backend.

## Bukti & gap
- Teruji: `EventReportingTest` (PDF starts `%PDF`, CSV BOM/formula guard, XLSX), 
  `ReportEngineTest` (CSV BOM, PDF/XLSX/CSV semua 12 laporan inventory, download scope).
- Gap jujur: nomor halaman PDF eksplisit, styling Excel lanjutan, template cetak thermal
  58/80mm untuk laporan baru, reprint audit trail khusus dokumen retail (existing retail
  punya nomor/audit sendiri), QA visual cetak 3 viewport belum.
