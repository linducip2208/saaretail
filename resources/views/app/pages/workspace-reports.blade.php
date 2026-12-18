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
</div>
@endsection
