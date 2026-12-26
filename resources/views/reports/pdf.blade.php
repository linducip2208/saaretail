<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $report['title'] }}</title>
<style>
@page { margin: 16mm 12mm 18mm 12mm; }
body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #111827; }
.header { border-bottom: 2px solid #1d4ed8; padding-bottom: 8px; margin-bottom: 10px; }
.header h1 { margin: 0; font-size: 15px; color: #1d4ed8; }
.header .sub { font-size: 8.5px; color: #4b5563; }
.title { font-size: 13px; font-weight: bold; margin: 8px 0 6px; }
.meta { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 8.5px; }
.meta td { padding: 2px 4px; vertical-align: top; }
table.data { width: 100%; border-collapse: collapse; }
table.data th, table.data td { border: 1px solid #cbd5e1; padding: 3px 5px; text-align: left; vertical-align: top; word-wrap: break-word; }
table.data th { background: #eff6ff; font-size: 8.5px; }
tr { page-break-inside: avoid; }
.totals { margin-top: 10px; width: 60%; border-collapse: collapse; }
.totals td { border: 1px solid #cbd5e1; padding: 3px 6px; }
.footer-note { margin-top: 10px; font-size: 8px; color: #6b7280; }
.signature { margin-top: 28px; width: 100%; }
.signature td { width: 50%; text-align: center; padding-top: 40px; font-size: 8.5px; }
</style>
</head>
<body>
<div class="header" style="border-bottom-color:{{ $brand['primary_color'] ?? '#1d4ed8' }}">
    @if(! empty($brand['logo_url']))<img src="{{ $brand['logo_url'] }}" alt="" style="max-height:34px;margin-bottom:4px"><br>@endif
    <h1 style="color:{{ $brand['primary_color'] ?? '#1d4ed8' }}">{{ $brand['brand_name'] ?? 'SAAS CORE' }}</h1>
    <div class="sub">{{ $brand['tagline'] ?? 'Platform Management Report' }} · {{ $report['meta']['company'] ?? 'Platform' }}</div>
</div>
<div class="title">{{ $report['title'] }}</div>
<table class="meta">
    @foreach($report['meta'] as $k => $v)
    <tr>
        <td style="width:18%"><strong>{{ $k }}</strong></td>
        <td>{{ is_array($v) ? implode(', ', $v) : (is_bool($v) ? ($v ? 'ya' : 'tidak') : ($v ?? '-')) }}</td>
    </tr>
    @endforeach
</table>
<table class="data">
    <thead><tr>@foreach($report['columns'] as $col)<th>{{ $col }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($report['rows'] as $row)
    <tr>@foreach($row as $cell)<td>@if(is_bool($cell)){{ $cell ? 'ya' : 'tidak' }}@elseif(is_array($cell)){{ implode(', ', $cell) }}@else{{ $cell === null ? 'INCOMPLETE' : $cell }}@endif</td>@endforeach</tr>
    @empty
    <tr><td colspan="{{ count($report['columns']) }}">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
</table>
@if(! empty($report['totals']))
<table class="totals">
    <tr><th>Metrik</th><th>Total ({{ $report['meta']['currency'] ?? 'IDR' }})</th><th>Status</th></tr>
    @foreach($report['totals'] as $metric => $value)
    <tr><td>{{ $metric }}</td><td>{{ $value === null ? 'INCOMPLETE' : number_format((float) $value, 2, ',', '.') }}</td><td>{{ ($report['totals_complete'][$metric] ?? false) ? 'complete' : 'incomplete' }}</td></tr>
    @endforeach
</table>
@endif
<div class="footer-note">Generated {{ $report['meta']['generated_at'] ?? now()->toIso8601String() }} · Nilai INCOMPLETE berarti data sumber tidak lengkap (bukan nol). @if(! empty($brand['email_footer'])){{ $brand['email_footer'] }} @endif @if(empty($brand['hide_platform_branding']))· SAAS CORE @endif</div>
<table class="signature">
    <tr><td>Disusun oleh:<br><br><br>____________________</td><td>Disetujui oleh:<br><br><br>____________________</td></tr>
</table>
<script type="text/php">
if (isset($pdf)) {
    $font = $fontMetrics->get_font('DejaVu Sans', 'normal');
    $pdf->page_text($pdf->get_width() - 120, $pdf->get_height() - 20, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 8, [0.42, 0.45, 0.50]);
}
</script>
</body>
</html>
