@extends('saas.layout')
@section('title', 'Blueprint: '.$product->name)
@section('content')
@php($canManage = auth('saas')->user()->hasPermission('products.manage'))
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">{{ $product->name }} <span class="badge">{{ $product->slug }}</span></h1>
        <p class="mut" style="margin:2px 0 0">{{ $blueprint?->tagline }}</p>
    </div>
    <a class="btn sec" href="{{ route('saas.product-blueprints') }}">← Product Blueprints</a>
    @if($canManage)
    <form method="POST" action="{{ route('saas.product-blueprints.snapshot', $product->getKey()) }}">@csrf<button class="btn" type="submit">Simpan Snapshot</button></form>
    @endif
</div>

<div class="grid">
    <div class="card stat"><div class="n">{{ $readiness['platform_score'] }}/100</div><div class="l">Platform blueprint ({{ $readiness['platform_status'] }})</div></div>
    <div class="card stat"><div class="n">{{ $readiness['implementation_score'] }}/100</div><div class="l">Implementasi verified ({{ $readiness['implementation_status'] }})</div></div>
    <div class="card stat"><div class="n">{{ $readiness['coverage_ready'] }}/{{ $readiness['coverage_total'] }}</div><div class="l">Fitur contracted/verified</div></div>
    <div class="card stat"><div class="n">{{ $readiness['evidence_verified'] }}</div><div class="l">Fitur verified dengan bukti</div></div>
</div>

<div class="card">
<h2>Ringkasan Domain</h2>
<p>{{ $blueprint?->summary }}</p>
<dl class="kv">
    <dt>Entitas inti</dt><dd>{{ implode(', ', $blueprint?->core_entities ?? []) }}</dd>
    <dt>Area akuntansi</dt><dd>{{ implode(', ', $blueprint?->accounting_areas ?? []) }}</dd>
    <dt>Event contract</dt><dd>@foreach($blueprint?->event_contracts ?? [] as $ev)<code>{{ $ev }}</code> @endforeach</dd>
    <dt>Catatan integrasi</dt><dd class="mut">{{ $blueprint?->integration_notes }}</dd>
    <dt>Catatan readiness</dt><dd class="mut">{{ $readiness['honest_note'] }}</dd>
</dl>
</div>

<div class="card">
<h2>Workflows</h2>
<div class="grid-2">
@forelse($blueprint?->workflows ?? [] as $wf)
<div style="border:1px solid var(--line);border-radius:10px;padding:12px">
    <strong>{{ $wf['name'] ?? $wf['key'] }}</strong> <code>{{ $wf['key'] ?? '' }}</code>
    <ol style="margin:8px 0 0 18px;padding:0" class="mut">
        @foreach($wf['steps'] ?? [] as $step)<li>{{ $step }}</li>@endforeach
    </ol>
</div>
@empty<p class="mut">Belum ada workflow.</p>@endforelse
</div>
</div>

<div class="card">
<h2>Fitur &amp; Modul ({{ $readiness['coverage_total'] }} fitur)</h2>
@foreach($modules as $moduleKey => $features)
<div style="margin-bottom:16px">
    <h3 style="font-size:14px;margin:0 0 6px">{{ $features->first()->module_name }} <code>{{ $moduleKey }}</code></h3>
    <div class="table-responsive">
    <table>
        <thead><tr><th>Fitur</th><th>Deskripsi</th><th>Status</th><th>Bukti</th>@if($canManage)<th>Ubah</th>@endif</tr></thead>
        <tbody>
        @foreach($features as $f)
        <tr>
            <td><strong>{{ $f->feature_name }}</strong><br><code>{{ $f->feature_key }}</code></td>
            <td class="mut">{{ $f->description }}</td>
            <td><span class="badge {{ in_array($f->status, ['contracted', 'verified'], true) ? 'ok' : ($f->status === 'blocked' ? 'bad' : 'warn') }}">{{ $f->status }}</span></td>
            <td class="mut">{{ $f->evidence }}</td>
            @if($canManage)
            <td>
                <form method="POST" action="{{ route('saas.product-blueprints.feature.update', [$product->getKey(), $f->feature_key]) }}">@csrf
                <select name="status" style="margin:0 0 4px">
                    @foreach(\App\Services\Saas\ProductBlueprintService::FEATURE_STATUSES as $st)<option value="{{ $st }}" @selected($f->status === $st)>{{ $st }}</option>@endforeach
                </select>
                <input name="evidence" value="{{ $f->evidence }}" placeholder="bukti (wajib untuk verified)" style="margin:0 0 4px">
                <button class="btn sec sm" type="submit">Simpan</button>
                </form>
            </td>
            @endif
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endforeach
</div>

<div class="card">
<h2>Riwayat Snapshot</h2>
<table><tr><th>Waktu</th><th>Platform</th><th>Implementasi</th><th>Coverage</th><th>Verified</th></tr>
@forelse($snapshots as $s)
<tr><td class="mut">{{ $s->created_at }}</td><td>{{ $s->platform_score }}/100</td><td>{{ $s->implementation_score }}/100</td><td>{{ $s->coverage_ready }}/{{ $s->coverage_total }}</td><td>{{ $s->evidence_verified }}</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada snapshot.</td></tr>@endforelse
</table>
</div>
@endsection
