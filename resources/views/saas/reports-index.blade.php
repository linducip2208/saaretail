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
<div class="card">
<h2>Report Engine — Preview & Export</h2>
<p class="mut">Semua format memakai sumber data yang sama; export async diproses queue, file berotorisasi & kedaluwarsa 24 jam. Katalog lengkap: <code>docs/SAAS_CORE/COMPLETE_REPORTING_CATALOG_AND_PRINT_BLUEPRINT.md</code>.</p>
@foreach($catalog as $category => $defs)
<h3 style="font-size:14px;margin:12px 0 6px">{{ ucfirst(str_replace('_',' ', $category)) }}</h3>
<table><thead><tr><th>Report ID</th><th>Nama</th><th>Data Source</th><th>Filter</th><th>Format</th><th>Status</th></tr></thead><tbody>
@foreach($defs as $d)
<tr><td><code>{{ $d['report_key'] }}</code></td><td>{{ $d['name'] }}</td><td class="mut">{{ $d['data_source'] }}</td><td class="mut">{{ implode(', ', $d['filters'] ?? []) }}</td><td class="mut">{{ implode(', ', $d['formats'] ?? []) }}</td><td><span class="badge {{ $d['status'] === 'available' ? 'ok' : 'muted' }}">{{ $d['status'] }}</span></td></tr>
@endforeach
</tbody></table>
@endforeach
@if($planned->isNotEmpty())
<h3 style="margin-top:14px">Laporan Produk POS (planned / adapter belum di-mount)</h3>
@foreach($planned as $product => $defs)
<div class="mut" style="margin:4px 0"><strong>{{ $product }}</strong>: {{ collect($defs)->pluck('name')->implode(', ') }}</div>
@endforeach
@endif
</div>
</div>
@endsection
