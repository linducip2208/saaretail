@extends('saas.layout')
@section('title', $report['title'])
@section('content')
<div class="top no-print">
    <div style="flex:1">
        <h1 style="margin:0">{{ $report['title'] }}</h1>
        <p class="mut" style="margin:2px 0 0">Report Center Platform · {{ $report['key'] }}</p>
    </div>
    <a class="btn sec" href="{{ route('saas.reports') }}">← Report Center</a>
    <a class="btn sec" href="{{ $exportBase }}?{{ http_build_query(array_merge(request()->query(), ['format' => 'pdf'])) }}">PDF</a>
    <a class="btn sec" href="{{ $exportBase }}?{{ http_build_query(array_merge(request()->query(), ['format' => 'xlsx'])) }}">XLSX</a>
    <a class="btn sec" href="{{ $exportBase }}?{{ http_build_query(array_merge(request()->query(), ['format' => 'csv'])) }}">CSV</a>
    <button class="btn" type="button" onclick="window.print()">Print</button>
</div>
<div class="card no-print">
<div class="grid-2">
<div>
<h3>Export Async &amp; Jadwal</h3>
<form class="inline" method="POST" action="{{ route('saas.reports.export', $report['key']) }}">@csrf
<input type="hidden" name="from" value="{{ request('from') }}"><input type="hidden" name="to" value="{{ request('to') }}">
<select name="format" style="width:auto;display:inline-block"><option value="csv">CSV</option><option value="xlsx">XLSX</option><option value="pdf">PDF</option></select>
<button class="btn sec sm" type="submit">Export Async</button></form>
<form class="inline" method="POST" action="{{ route('saas.reports.schedule', $report['key']) }}">@csrf
<input type="hidden" name="from" value="{{ request('from') }}"><input type="hidden" name="to" value="{{ request('to') }}">
<select name="format" style="width:auto;display:inline-block"><option value="csv">CSV</option><option value="xlsx">XLSX</option><option value="pdf">PDF</option></select>
<select name="frequency" style="width:auto;display:inline-block"><option value="daily">Harian</option><option value="weekly">Mingguan</option><option value="monthly">Bulanan</option></select>
<button class="btn sec sm" type="submit">Jadwalkan</button></form>
@if(isset($exports) && $exports->isNotEmpty())
<table style="margin-top:8px"><tr><th>Export</th><th>Format</th><th>Status</th><th>Rows</th><th></th></tr>
@foreach($exports as $ex)<tr><td>#{{ $ex->getKey() }}</td><td>{{ $ex->format }}</td><td>{{ $ex->status }} {{ $ex->progress }}%</td><td>{{ $ex->row_count }}</td><td>@if($ex->status === 'completed')<a class="btn sec sm" href="{{ route('saas.reports.export.download', $ex->getKey()) }}">Download</a>@endif</td></tr>@endforeach</table>
@endif
</div>
</div>
</div>
<div class="card no-print">
<form method="GET" action="{{ $exportBase }}">
    <div class="filters">
        <div><label>Dari tanggal</label><input type="date" name="from" value="{{ request('from', $report['meta']['from'] ?? now()->startOfMonth()->toDateString()) }}"></div>
        <div><label>Sampai tanggal</label><input type="date" name="to" value="{{ request('to', $report['meta']['to'] ?? now()->toDateString()) }}"></div>
        <div><button class="btn" type="submit">Terapkan</button></div>
    </div>
</form>
</div>
@include('reports.table', ['report' => $report])
@endsection
