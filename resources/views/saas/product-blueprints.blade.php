@extends('saas.layout')
@section('title', 'Product Blueprints')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Product Domain Blueprint &amp; Readiness</h1>
        <p class="mut" style="margin:2px 0 0">Blueprint 5 produk POS: entitas, workflow, area akuntansi, event contract, dan fitur wajib. Platform score = kontrak platform (contracted/verified); implementation score = fitur verified dengan bukti repo aplikasi.</p>
    </div>
    @if(auth('saas')->user()->hasPermission('products.manage'))
    <form method="POST" action="{{ route('saas.product-blueprints.seed') }}">@csrf<button class="btn" type="submit">Seed / Pastikan Blueprint</button></form>
    @endif
</div>

<div class="grid">
@foreach($rows as $row)
@php($p = $row['product'])
@php($r = $row['readiness'])
<div class="card">
    <div class="top" style="margin-bottom:6px">
        <div style="flex:1"><h2 style="margin:0">{{ $p->name }}</h2><span class="mut"><code>{{ $p->slug }}</code></span></div>
        <span class="badge {{ $r['platform_status'] === 'blueprint_complete' ? 'ok' : 'warn' }}">{{ $r['platform_status'] }}</span>
    </div>
    <p class="mut">{{ $row['blueprint']?->tagline }}</p>
    <div class="grid" style="grid-template-columns:1fr 1fr;gap:8px">
        <div><div class="mut">Platform blueprint</div><strong style="font-size:22px">{{ $r['platform_score'] }}/100</strong></div>
        <div><div class="mut">Implementasi terverifikasi</div><strong style="font-size:22px">{{ $r['implementation_score'] }}/100</strong></div>
    </div>
    <div class="mut" style="margin-top:6px">Fitur: {{ $r['coverage_ready'] }}/{{ $r['coverage_total'] }} contracted/verified · {{ $r['evidence_verified'] }} verified · {{ $r['blocked'] }} blocked</div>
    <div style="margin-top:8px">
        <a class="btn sec sm" href="{{ route('saas.product-blueprints.show', $p->getKey()) }}">Detail Blueprint</a>
        <span class="mut">{{ $r['implementation_status'] }}</span>
    </div>
</div>
@endforeach
</div>

<div class="card">
<h2>Readiness Snapshots</h2>
<table><tr><th>Waktu</th><th>Produk</th><th>Platform</th><th>Implementasi</th><th>Coverage</th><th>Verified</th></tr>
@forelse($snapshots as $s)
<tr><td class="mut">{{ $s->created_at }}</td><td>{{ $s->product?->name }}</td><td>{{ $s->platform_score }}/100</td><td>{{ $s->implementation_score }}/100</td><td>{{ $s->coverage_ready }}/{{ $s->coverage_total }}</td><td>{{ $s->evidence_verified }}</td></tr>
@empty<tr><td colspan="6" class="mut">Belum ada snapshot. Buka detail produk lalu klik Simpan Snapshot.</td></tr>@endforelse
</table>
<p class="mut">Catatan jujur: implementation_score hanya naik bila fitur berstatus verified dan menyertakan bukti. Skor platform 100/100 bukan klaim aplikasi produk eksternal sudah terintegrasi penuh.</p>
</div>
@endsection
