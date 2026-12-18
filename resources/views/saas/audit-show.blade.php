@extends('saas.layout')
@section('title', 'Audit #'.$audit->getKey())
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">{{ $audit->title }} <span class="badge {{ $audit->overall_status }}">{{ strtoupper($audit->overall_status) }}</span></h1>
        <p class="mut" style="margin:2px 0 0">{{ $audit->product?->name }} <code>{{ $audit->product?->product_code ?? $audit->product?->slug }}</code> · {{ $audit->audited_at?->format('Y-m-d H:i') }} · sumber {{ $audit->source }} · tipe {{ $audit->audit_type }}</p>
    </div>
    <a class="btn sec" href="{{ route('saas.audits') }}">← Riwayat Audit</a>
    <a class="btn sec" href="{{ route('saas.products.show', $audit->product_id) }}">Detail Produk</a>
    @if(auth('saas')->user()->hasPermission('products.audit'))
    <form class="inline" method="POST" action="{{ route('saas.products.audit.run', $audit->product_id) }}">@csrf<button class="btn" type="submit">Audit Ulang</button></form>
    @endif
</div>

<div class="grid">
    <div class="card stat"><div class="n">{{ $audit->overall_score !== null ? $audit->overall_score.'/100' : 'N/A' }}</div><div class="l">Skor keseluruhan (rata-rata kategori ber-skor)</div></div>
    <div class="card stat"><div class="n">{{ $audit->categories->where('status', '!=', 'not_audited')->count() }}/{{ $audit->categories->count() }}</div><div class="l">Kategori diaudit</div></div>
    <div class="card stat"><div class="n">{{ $audit->categories->where('status', 'fail')->count() }}</div><div class="l">Kategori FAIL</div></div>
    <div class="card stat"><div class="n">{{ $audit->repository_commit_sha ? substr($audit->repository_commit_sha, 0, 7) : '-' }}</div><div class="l">Commit / branch: {{ $audit->repository_branch ?? '-' }}</div></div>
</div>

<div class="card">
    <h2>Ringkasan</h2>
    <p>{{ $audit->summary }}</p>
    <p class="mut">Auditor: {{ $audit->auditor?->name ?? 'sistem' }} · Bukti bersumber dari repository/source code, konfigurasi, test, dan laporan yang tercantum di tiap kategori.</p>
</div>

<div class="card">
<h2>Hasil per Kategori</h2>
<div class="table-responsive">
<table>
<thead><tr><th>Kategori</th><th>Skor</th><th>Status</th><th>Temuan</th><th>Rekomendasi</th><th>Bukti</th></tr></thead>
<tbody>
@foreach($audit->categories as $c)
<tr>
    <td><strong>{{ $c->category_name }}</strong><br><code>{{ $c->category_key }}</code></td>
    <td>{{ $c->score !== null ? $c->score.'/100' : 'N/A' }}</td>
    <td><span class="badge {{ $c->status }}">{{ str_replace('_', ' ', strtoupper($c->status)) }}</span></td>
    <td>{{ $c->findings ?? '-' }}</td>
    <td>{{ $c->recommendations ?? '-' }}</td>
    <td class="mut">{{ $c->evidence ?? '-' }}</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>
@endsection
