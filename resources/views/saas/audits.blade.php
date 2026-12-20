@extends('saas.layout')
@section('title', 'Audit Aplikasi')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Audit History</h1>
        <p class="mut" style="margin:2px 0 0">Riwayat audit aplikasi berbasis bukti. Skor hanya berasal dari kategori yang memiliki bukti (file/test/laporan).</p>
    </div>
    @if(auth('saas')->user()->hasPermission('products.audit'))
    <a class="btn" href="{{ route('saas.audits.create') }}"><i class="bi bi-clipboard2-plus"></i> Audit Baru</a>
    @endif
</div>

<div class="card">
<form method="GET" action="{{ route('saas.audits') }}">
    <div class="filters">
        <div><label>Cari<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="produk / judul / ringkasan"></label></div>
        <div><label>Produk<select name="product_id"><option value="">Semua</option>@foreach($products as $p)<option value="{{ $p->getKey() }}" @selected((string)($filters['product_id'] ?? '')===(string)$p->getKey())>{{ $p->name }}</option>@endforeach</select></label></div>
        <div><label>Status<select name="status"><option value="">Semua</option>@foreach(\App\Models\Saas\ProductAudit::STATUSES as $s)<option value="{{ $s }}" @selected(($filters['status'] ?? '')===$s)>{{ strtoupper($s) }}</option>@endforeach</select></label></div>
        <div><button class="btn" type="submit">Filter</button> <a class="btn sec" href="{{ route('saas.audits') }}">Reset</a></div>
    </div>
</form>
</div>

<div class="card">
<div class="table-responsive">
<table>
<thead><tr><th>#</th><th>Waktu</th><th>Produk</th><th>Judul</th><th>Skor</th><th>Status</th><th>Sumber</th><th>Kategori</th><th>Auditor</th><th></th></tr></thead>
<tbody>
@forelse($audits as $a)
<tr>
    <td>{{ $a->getKey() }}</td>
    <td class="mut">{{ $a->audited_at?->format('Y-m-d H:i') }}</td>
    <td><strong>{{ $a->product?->name }}</strong><br><code>{{ $a->product?->slug }}</code></td>
    <td>{{ $a->title }}</td>
    <td>{{ $a->overall_score !== null ? $a->overall_score.'/100' : 'N/A' }}</td>
    <td><span class="badge {{ $a->overall_status }}">{{ str_replace('_', ' ', strtoupper($a->overall_status)) }}</span></td>
    <td class="mut">{{ $a->source }} @if($a->repository_commit_sha)<br><code>{{ substr($a->repository_commit_sha, 0, 7) }}</code>@endif</td>
    <td class="mut">{{ $a->categories_count }}</td>
    <td class="mut">{{ $a->auditor?->name ?? 'sistem' }}</td>
    <td><a class="btn sec sm" href="{{ route('saas.audits.show', $a->getKey()) }}">Detail</a></td>
</tr>
@empty
<tr><td colspan="10" class="mut">Belum ada audit.</td></tr>
@endforelse
</tbody>
</table>
</div>
{{ $audits->links() }}
</div>
@endsection
