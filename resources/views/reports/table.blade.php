<style media="print">
@page { size: A4 landscape; margin: 12mm; }
@media print {
    .sidebar, .topbar, .no-print, .nav, .tabs { display: none !important; }
    .main { margin-left: 0 !important; }
    .content { padding: 0 !important; max-width: none !important; }
    body { background: #fff !important; }
    .card { border: 0 !important; padding: 0 !important; box-shadow: none !important; overflow: visible !important; }
    table { width: 100%; border-collapse: collapse; font-size: 11px; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; page-break-after: auto; }
    th, td { border: 1px solid #cbd5e1; padding: 4px 6px; }
    .report-meta, .report-title { display: block !important; }
}
</style>
<div class="report-title" style="display:none"><h2>{{ $report['title'] }}</h2></div>
<div class="card report-meta">
    <h2>{{ $report['title'] }}</h2>
    <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
        @foreach($report['meta'] as $k => $v)
        <div><span class="mut">{{ $k }}</span><br><strong>{{ is_array($v) ? implode(', ', $v) : (is_bool($v) ? ($v ? 'ya' : 'tidak') : ($v ?? '-')) }}</strong></div>
        @endforeach
    </div>
    <p class="mut" style="margin-top:8px">Sumber data sama untuk HTML, PDF, XLSX, CSV, dan browser print. Nilai kosong/INCOMPLETE berarti data sumber tidak lengkap (bukan nol).</p>
</div>
<div class="card">
    <div class="table-responsive">
    <table>
        <thead><tr>@foreach($report['columns'] as $col)<th>{{ $col }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($report['rows'] as $row)
        <tr>@foreach($row as $i => $cell)
            <td>@if(is_bool($cell)){{ $cell ? 'ya' : 'tidak' }}@elseif(is_array($cell)){{ implode(', ', $cell) }}@else{{ $cell === null ? 'INCOMPLETE' : $cell }}@endif</td>
        @endforeach</tr>
        @empty
        <tr><td colspan="{{ count($report['columns']) }}" class="mut">Tidak ada data pada filter ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@if(! empty($report['totals']))
<div class="card">
    <h2>Totals ({{ $report['meta']['currency'] ?? 'IDR' }})</h2>
    <div class="table-responsive">
    <table>
        <thead><tr><th>Metrik</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($report['totals'] as $metric => $value)
        <tr><td>{{ $metric }}</td><td><strong>{{ $value === null ? 'INCOMPLETE' : number_format((float) $value, 2, ',', '.') }}</strong></td><td>{{ ($report['totals_complete'][$metric] ?? false) ? 'complete' : 'incomplete' }}</td></tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endif
