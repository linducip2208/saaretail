@extends('app.layout')
@section('title', $report['title'])
@section('content')
<div class="card no-print">
<div class="top" style="margin-bottom:8px">
    <div style="flex:1">
        <h2 style="margin:0">{{ $report['title'] }}</h2>
        <p class="mut" style="margin:2px 0 0">{{ $tenant->company_name }} · {{ $report['key'] }}</p>
    </div>
    <a class="btn sec" href="{{ route('workspace.reports') }}">← Report Center</a>
    <a class="btn sec" href="{{ $exportBase }}?{{ http_build_query(array_merge(request()->query(), ['format' => 'pdf'])) }}">PDF</a>
    <a class="btn sec" href="{{ $exportBase }}?{{ http_build_query(array_merge(request()->query(), ['format' => 'xlsx'])) }}">XLSX</a>
    <a class="btn sec" href="{{ $exportBase }}?{{ http_build_query(array_merge(request()->query(), ['format' => 'csv'])) }}">CSV</a>
    <button class="btn" type="button" onclick="window.print()">Print</button>
</div>
<div class="card no-print">
<div class="grid-2">
<div>
<h3>Export Async (queue)</h3>
<form method="POST" action="{{ route('workspace.reports.export', $report['key']) }}">@csrf
<input type="hidden" name="from" value="{{ request('from') }}"><input type="hidden" name="to" value="{{ request('to') }}">
<input type="hidden" name="outlet_id" value="{{ request('outlet_id', request('branch_id')) }}">
<select name="format" style="width:auto;display:inline-block"><option value="csv">CSV</option><option value="xlsx">XLSX</option><option value="pdf">PDF</option></select>
<button class="btn sec sm" type="submit">Export Async</button>
</form>
<p class="mut">Export besar diproses queue/chunk, file tersedia via download berotorisasi (kedaluwarsa 24 jam).</p>
@if($exports->isNotEmpty())
<table><tr><th>#</th><th>Format</th><th>Status</th><th>Rows</th><th></th></tr>
@foreach($exports as $ex)
<tr><td>{{ $ex->getKey() }}<br><span class="mut">{{ $ex->created_at }}</span></td><td>{{ $ex->format }}</td>
<td><span class="badge {{ $ex->status === 'completed' ? 'ok' : ($ex->status === 'failed' ? 'bad' : 'warn') }}">{{ $ex->status }} {{ $ex->progress }}%</span></td>
<td>{{ $ex->row_count }}</td>
<td>@if($ex->status === 'completed')<a class="btn sec sm" href="{{ route('workspace.reports.export.download', $ex->getKey()) }}">Download</a>@endif</td></tr>
@endforeach
</table>
@endif
</div>
<div>
<h3>Jadwal Laporan</h3>
<form method="POST" action="{{ route('workspace.reports.schedule', $report['key']) }}">@csrf
<input type="hidden" name="from" value="{{ request('from') }}"><input type="hidden" name="to" value="{{ request('to') }}">
<select name="format" style="width:auto;display:inline-block"><option value="csv">CSV</option><option value="xlsx">XLSX</option><option value="pdf">PDF</option></select>
<select name="frequency" style="width:auto;display:inline-block"><option value="daily">Harian</option><option value="weekly">Mingguan</option><option value="monthly">Bulanan</option></select>
<button class="btn sec sm" type="submit">Jadwalkan</button>
</form>
@if($schedules->isNotEmpty())
<table><tr><th>Jadwal</th><th>Format</th><th>Frekuensi</th><th>Next run</th><th>Status</th></tr>
@foreach($schedules as $sc)<tr><td class="mut">{{ $sc->created_at }}</td><td>{{ $sc->format }}</td><td>{{ $sc->frequency }}</td><td class="mut">{{ $sc->next_run_at }}</td><td>{{ $sc->active ? 'aktif' : 'nonaktif' }}</td></tr>@endforeach
</table>
@endif
</div>
</div>
</div>
<form method="GET" action="{{ $exportBase }}">
    <div class="filters">
        <div><label>Dari tanggal<input type="date" name="from" value="{{ request('from', $report['meta']['from'] ?? now()->startOfMonth()->toDateString()) }}"></label></div>
        <div><label>Sampai tanggal<input type="date" name="to" value="{{ request('to', $report['meta']['to'] ?? now()->toDateString()) }}"></label></div>
        <div><label>Currency<input name="currency" value="{{ request('currency', $report['meta']['currency'] ?? 'IDR') }}" maxlength="3"></label></div>
        <div><label>Outlet / Branch ID (opsional)<input name="outlet_id" value="{{ request('outlet_id', request('branch_id')) }}"></label></div>
        <div><button class="btn" type="submit">Terapkan</button></div>
    </div>
</form>
</div>
@include('reports.table', ['report' => $report])
@endsection
