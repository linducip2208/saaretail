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
