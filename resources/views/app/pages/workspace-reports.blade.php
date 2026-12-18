@extends('app.layout')
@section('title', 'Report Center')
@section('content')
<div class="card">
<h2>Report Center — {{ $tenant->company_name }}</h2>
<p class="mut">Laporan konsolidasi lintas produk POS. Nilai INCOMPLETE berarti data sumber belum lengkap (tidak ditampilkan sebagai nol).</p>
<p><a class="btn" href="{{ route('workspace.index') }}">← Tenant Dashboard</a></p>
<table>
<thead><tr><th>#</th><th>Laporan</th><th>Aksi</th></tr></thead>
<tbody>
@foreach($reports as $key => $label)
<tr>
    <td class="mut">{{ $loop->iteration }}</td>
    <td><strong>{{ $label }}</strong> <code>{{ $key }}</code></td>
    <td>
        <a class="btn sec sm" href="{{ route('workspace.reports.show', $key) }}">Buka</a>
        <a class="btn sec sm" href="{{ route('workspace.reports.show', [$key, 'format' => 'pdf']) }}">PDF</a>
        <a class="btn sec sm" href="{{ route('workspace.reports.show', [$key, 'format' => 'xlsx']) }}">XLSX</a>
        <a class="btn sec sm" href="{{ route('workspace.reports.show', [$key, 'format' => 'csv']) }}">CSV</a>
    </td>
</tr>
@endforeach
</tbody>
</table>
<div class="card">
<h2>Katalog Laporan Per Kategori (Company)</h2>
@foreach($catalog as $category => $defs)
<h3 style="font-size:14px;margin:12px 0 6px">{{ ucfirst(str_replace('_',' ', $category)) }}</h3>
<table><thead><tr><th>Report ID</th><th>Nama</th><th>Sumber Data</th><th>Filter</th><th>Rekonsiliasi</th><th>Status</th></tr></thead><tbody>
@foreach($defs as $d)
<tr><td><code>{{ $d['report_key'] }}</code></td><td>{{ $d['name'] }}</td><td class="mut">{{ $d['data_source'] }}</td><td class="mut">{{ implode(', ', $d['filters'] ?? []) }}</td><td class="mut">{{ $d['reconciliation_method'] }}</td><td><span class="badge {{ $d['status'] === 'available' ? 'ok' : 'muted' }}">{{ $d['status'] }}</span></td></tr>
@endforeach
</tbody></table>
@endforeach
@if(!empty($productCatalog) && count($productCatalog) > 0)
<h2 style="margin-top:16px">Katalog Laporan Produk POS (adapter produk)</h2>
@foreach($productCatalog as $product => $defs)
<div class="mut" style="margin:6px 0"><strong>{{ $product }}</strong>: {{ collect($defs)->pluck('name')->implode(', ') }} <span class="badge muted">planned / menunggu repo</span></div>
@endforeach
@endif
</div>
</div>
@endsection
