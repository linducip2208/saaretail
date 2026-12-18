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
<form method="GET" action="{{ $exportBase }}">
    <div class="filters">
        <div><label>Dari tanggal</label><input type="date" name="from" value="{{ request('from', $report['meta']['from'] ?? now()->startOfMonth()->toDateString()) }}"></div>
        <div><label>Sampai tanggal</label><input type="date" name="to" value="{{ request('to', $report['meta']['to'] ?? now()->toDateString()) }}"></div>
        <div><label>Currency</label><input name="currency" value="{{ request('currency', $report['meta']['currency'] ?? 'IDR') }}" maxlength="3"></div>
        <div><label>Outlet / Branch ID (opsional)</label><input name="outlet_id" value="{{ request('outlet_id', request('branch_id')) }}"></div>
        <div><button class="btn" type="submit">Terapkan</button></div>
    </div>
</form>
</div>
@include('reports.table', ['report' => $report])
@endsection
