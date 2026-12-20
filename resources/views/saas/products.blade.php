@extends('saas.layout')
@section('title', 'Daftar Produk')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Daftar Produk</h1>
        <p class="mut" style="margin:2px 0 0">Product Registry &amp; repository management. Klik detail untuk repository, versi, integrasi, dan riwayat audit.</p>
    </div>
    <a class="btn sec" href="{{ route('saas.products') }}"><i class="bi bi-speedometer2"></i> Dashboard Produk</a>
</div>

<div class="card">
<form method="GET" action="{{ route('saas.products.list') }}">
    <div class="filters">
        <div><label>Cari</label><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="nama / kode / repo"></div>
        <div><label>Tipe</label><select name="type"><option value="">Semua</option><option value="tenant" @selected(($filters['type'] ?? '')==='tenant')>Produk POS</option><option value="platform" @selected(($filters['type'] ?? '')==='platform')>Platform induk</option><option value="related" @selected(($filters['type'] ?? '')==='related')>Repository terkait</option></select></div>
        <div><label>Status registry</label><select name="status"><option value="">Semua</option>@foreach(\App\Models\Saas\Product::STATUSES as $s)<option value="{{ $s }}" @selected(($filters['status'] ?? '')===$s)>{{ $s }}</option>@endforeach</select></div>
        <div><label>Pengembangan</label><select name="development_status"><option value="">Semua</option>@foreach(\App\Models\Saas\Product::DEVELOPMENT_STATUSES as $s)<option value="{{ $s }}" @selected(($filters['development_status'] ?? '')===$s)>{{ $s }}</option>@endforeach</select></div>
        <div><label>Produksi</label><select name="production_status"><option value="">Semua</option>@foreach(\App\Models\Saas\Product::PRODUCTION_STATUSES as $s)<option value="{{ $s }}" @selected(($filters['production_status'] ?? '')===$s)>{{ $s }}</option>@endforeach</select></div>
        <div><label>Integrasi</label><select name="integration_status"><option value="">Semua</option>@foreach(\App\Models\Saas\Product::INTEGRATION_STATUSES as $s)<option value="{{ $s }}" @selected(($filters['integration_status'] ?? '')===$s)>{{ $s }}</option>@endforeach</select></div>
        <div><label>Urutkan</label><select name="sort"><option value="default" @selected(($filters['sort'] ?? '')==='default')>Default</option><option value="name" @selected(($filters['sort'] ?? '')==='name')>Nama</option><option value="version" @selected(($filters['sort'] ?? '')==='version')>Versi</option><option value="last_audit" @selected(($filters['sort'] ?? '')==='last_audit')>Audit terakhir</option><option value="synced" @selected(($filters['sort'] ?? '')==='synced')>Sync repo</option></select></div>
        <div><button class="btn" type="submit">Filter</button> <a class="btn sec" href="{{ route('saas.products.list') }}">Reset</a></div>
    </div>
</form>
</div>

<div class="card">
<div class="table-responsive">
<table>
<thead><tr><th>Produk</th><th>Repository</th><th>Versi</th><th>Framework</th><th>Status</th><th>Integrasi</th><th>Audit Terakhir</th><th>Skor</th><th></th></tr></thead>
<tbody>
@forelse($products as $p)
@php($a = $p->latestAudit)
<tr>
    <td><strong>{{ $p->name }}</strong> @if($p->is_platform)<span class="badge">PLATFORM</span>@endif @if($p->is_related_repository)<span class="badge warn">TERKAIT</span>@endif<br><code>{{ $p->product_code ?? $p->slug }}</code></td>
    <td>@if($p->repository_url)<a href="{{ $p->repository_url }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit(preg_replace('#^https?://#', '', $p->repository_url), 36) }}</a>@else<span class="mut">-</span>@endif<br><span class="badge {{ $p->repository_visibility === 'public' ? 'ok' : 'muted' }}">{{ $p->repository_visibility }}</span> <span class="badge {{ $p->repository_status === 'accessible' ? 'ok' : 'muted' }}">{{ $p->repository_status }}</span></td>
    <td>{{ $p->version ?? '-' }}</td>
    <td class="mut">{{ $p->framework ?? '-' }}</td>
    <td><span class="badge {{ in_array($p->status, ['published','active']) ? 'ok' : ($p->status === 'archived' ? 'bad' : 'warn') }}">{{ $p->status }}</span><br><span class="mut">{{ $p->development_status }} / {{ $p->production_status }}</span></td>
    <td><span class="badge {{ $p->integration_status === 'integrated' ? 'ok' : ($p->integration_status === 'blocked' ? 'bad' : 'warn') }}">{{ $p->integration_status }}</span></td>
    <td class="mut">{{ $p->last_audit_at?->format('Y-m-d H:i') ?? '-' }}</td>
    <td>@if($a && $a->overall_score !== null)<strong>{{ $a->overall_score }}</strong> <span class="badge {{ $a->overall_status }}">{{ str_replace('_', ' ', strtoupper($a->overall_status)) }}</span>@else<span class="badge not_audited">NOT AUDITED</span>@endif</td>
    <td><a class="btn sec sm" href="{{ route('saas.products.show', $p->getKey()) }}">Detail</a></td>
</tr>
@empty
<tr><td colspan="9" class="mut">Tidak ada produk yang cocok dengan filter.</td></tr>
@endforelse
</tbody>
</table>
</div>
{{ $products->links() }}
</div>

@if(auth('saas')->user()->hasPermission('products.manage'))
<div class="card">
<h2>Tambah produk</h2>
<form method="POST" action="{{ route('saas.products.store') }}">@csrf
<div class="grid">
    <div><label>Kode Produk</label><input name="slug" required placeholder="contoh: pos-kafe"></div>
    <div><label>Kode produk</label><input name="product_code" placeholder="POSKAFE"></div>
    <div><label>Nama</label><input name="name" required placeholder="POS Kafe"></div>
    <div><label>Kategori</label><input name="category" placeholder="fnb"></div>
    <div><label>Versi</label><input name="version" value="1.0.0"></div>
    <div><label>URL repository</label><input name="repository_url" placeholder="https://github.com/lundicip2208/repo"></div>
    <div><label>Visibilitas repo</label><select name="repository_visibility"><option value="public">public</option><option value="private">private</option><option value="unknown">unknown</option></select></div>
    <div><label>Framework</label><input name="framework" placeholder="Laravel 13 + Blade"></div>
    <div><label>API base path</label><input name="api_base_path" placeholder="/api/kafe/v1"></div>
    <div><label>App route</label><input name="app_route" placeholder="/kafe"></div>
    <div><label>Status awal</label><select name="status"><option value="draft">draft</option><option value="development">development</option><option value="published">published</option></select></div>
    <div><label>Status pengembangan</label><select name="development_status"><option value="development">development</option><option value="planning">planning</option><option value="beta">beta</option><option value="stable">stable</option></select></div>
    <div><label>Status produksi</label><select name="production_status"><option value="not_ready">not_ready</option><option value="ready">ready</option><option value="live">live</option><option value="maintenance">maintenance</option></select></div>
    <div><label>Integrasi SAAS CORE</label><select name="integration_status"><option value="not_integrated">not_integrated</option><option value="in_progress">in_progress</option><option value="integrated">integrated</option><option value="blocked">blocked</option></select></div>
    <div><label>URL repo Flutter (opsional)</label><input name="flutter_repo_url"></div>
    <div><label>Urutan</label><input type="number" name="sort_order" value="10" min="0"></div>
</div>
<label>Deskripsi</label><textarea name="description" rows="2"></textarea>
<label>Tech stack</label><input name="tech_stack" placeholder="Laravel 13, PHP 8.3, MySQL 8">
<label style="display:inline"><input type="checkbox" name="is_platform" value="1"> Platform induk (bukan tenant POS)</label>
<button class="btn" type="submit">Simpan produk</button>
</form>
</div>
@endif
@endsection
