@extends('saas.layout')
@section('title', 'Report Center')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Report Center — Platform</h1>
        <p class="mut" style="margin:2px 0 0">Laporan platform berbasis query nyata; semua ekspor (HTML, PDF, XLSX, CSV, print) memakai sumber data yang sama.</p>
    </div>
</div>
<div class="card">
<table>
<thead><tr><th>#</th><th>Laporan</th><th></th></tr></thead>
<tbody>
@foreach($reports as $key => $label)
<tr>
    <td class="mut">{{ $loop->iteration }}</td>
    <td><strong>{{ $label }}</strong> <code>{{ $key }}</code></td>
    <td>
        <a class="btn sec sm" href="{{ route('saas.reports.show', $key) }}">Buka</a>
        <a class="btn sec sm" href="{{ route('saas.reports.show', [$key, 'format' => 'pdf']) }}">PDF</a>
        <a class="btn sec sm" href="{{ route('saas.reports.show', [$key, 'format' => 'xlsx']) }}">XLSX</a>
        <a class="btn sec sm" href="{{ route('saas.reports.show', [$key, 'format' => 'csv']) }}">CSV</a>
    </td>
</tr>
@endforeach
</tbody>
</table>
</div>
@endsection
