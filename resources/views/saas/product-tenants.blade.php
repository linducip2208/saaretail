@extends('saas.layout')
@section('title', 'Product Tenant')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Product Tenant Management</h1>
        <p class="mut" style="margin:2px 0 0">Satu Company + satu Product = satu Product Tenant dengan database terisolasi sendiri. Suspend satu produk tidak mematikan produk lain.</p>
    </div>
</div>

<div class="grid">
    <div class="card stat"><div class="n">{{ $counts['total'] }}</div><div class="l">Total Product Tenant</div></div>
    <div class="card stat"><div class="n">{{ $counts['active'] }}</div><div class="l">Active</div></div>
    <div class="card stat"><div class="n">{{ $counts['pending'] }}</div><div class="l">Pending / Provisioning</div></div>
    <div class="card stat"><div class="n" style="color:{{ $counts['failed'] > 0 ? '#dc2626' : '#16a34a' }}">{{ $counts['failed'] }}</div><div class="l">Failed (butuh retry)</div></div>
</div>

@if(auth('saas')->user()->hasPermission('tenants.manage'))
<div class="card">
<h2>Provision Product Tenant baru</h2>
<form method="POST" action="{{ route('saas.product-tenants.store') }}">@csrf
<div class="filters">
    <div><label>Company<select name="tenant_id" required>@foreach($tenants as $t)<option value="{{ $t->getKey() }}">{{ $t->company_name }} ({{ $t->slug }})</option>@endforeach</select></label></div>
    <div><label>Produk POS<select name="product_slug" required>@foreach($products as $p)<option value="{{ $p->slug }}">{{ $p->name }}</option>@endforeach</select></label></div>
    <div><button class="btn" type="submit">Provision</button></div>
</div>
<p class="mut">Provisioning membutuhkan adapter migrasi produk tersedia di host SAAS CORE; jika belum tersedia, proses gagal aman dan tercatat di log (tidak membuat skema palsu).</p>
</form>
</div>
@endif

<div class="card">
<form method="GET" action="{{ route('saas.product-tenants') }}">
    <div class="filters">
        <div><label>Cari<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="perusahaan / ID toko / database"></label></div>
        <div><label>Produk<select name="product_id"><option value="">Semua</option>@foreach($products as $p)<option value="{{ $p->getKey() }}" @selected((string)($filters['product_id'] ?? '')===(string)$p->getKey())>{{ $p->name }}</option>@endforeach</select></label></div>
        <div><label>Status<select name="status"><option value="">Semua</option>@foreach(['pending','provisioning','active','suspended','failed','archived'] as $s)<option value="{{ $s }}" @selected(($filters['status'] ?? '')===$s)>{{ $s }}</option>@endforeach</select></label></div>
        <div><button class="btn" type="submit">Filter</button> <a class="btn sec" href="{{ route('saas.product-tenants') }}">Reset</a></div>
    </div>
</form>
</div>

<div class="card">
<div class="table-responsive">
<table>
<thead><tr><th>Company</th><th>Produk</th><th>Product Tenant</th><th>Database</th><th>Status</th><th>Health</th><th>Provisioned</th><th></th></tr></thead>
<tbody>
@forelse($productTenants as $pt)
<tr>
    <td>{{ $pt->tenant?->company_name }}<br><span class="mut"><code>{{ $pt->tenant?->slug }}</code></span></td>
    <td><strong>{{ $pt->product?->name }}</strong><br><code>{{ $pt->product?->slug }}</code></td>
    <td><code>{{ $pt->slug }}</code></td>
    <td class="mut"><code>{{ $pt->database_name }}</code>@if(($pt->metadata['legacy_shared_company_db'] ?? false))<br><span class="badge">legacy shared company DB</span>@endif</td>
    <td><span class="badge {{ $pt->status === 'active' ? 'ok' : ($pt->status === 'failed' ? 'bad' : 'warn') }}">{{ $pt->status }}</span></td>
    <td><span class="badge {{ $pt->health_status === 'ok' ? 'ok' : ($pt->health_status === 'error' ? 'bad' : 'muted') }}">{{ $pt->health_status }}</span></td>
    <td class="mut">{{ $pt->provisioned_at?->format('Y-m-d H:i') ?? '-' }}</td>
    <td><a class="btn sec sm" href="{{ route('saas.product-tenants.show', $pt->getKey()) }}">Detail</a></td>
</tr>
@empty
<tr><td colspan="8" class="mut">Belum ada product tenant.</td></tr>
@endforelse
</tbody>
</table>
</div>
{{ $productTenants->links() }}
</div>
@endsection
