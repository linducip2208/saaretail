@extends('saas.layout')
@section('title', 'Product Tenant: '.$pt->slug)
@section('content')
@php($canManage = auth('saas')->user()->hasPermission('tenants.manage'))
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">{{ $pt->name }} <span class="badge {{ $pt->status === 'active' ? 'ok' : ($pt->status === 'failed' ? 'bad' : 'warn') }}">{{ $pt->status }}</span></h1>
        <p class="mut" style="margin:2px 0 0"><code>{{ $pt->slug }}</code> · Company <a href="{{ route('saas.tenants.show', $pt->tenant_id) }}">{{ $pt->tenant?->company_name }}</a> · Produk {{ $pt->product?->name }}</p>
    </div>
    <a class="btn sec" href="{{ route('saas.product-tenants') }}">← Product Tenant</a>
</div>

<div class="grid">
    <div class="card stat"><div class="n">{{ $pt->health_status }}</div><div class="l">Health status ({{ $pt->last_health_check_at?->format('Y-m-d H:i') ?? 'belum dicek' }})</div></div>
    <div class="card stat"><div class="n">{{ $pt->migrationStatuses->where('status', 'migrated')->count() }}</div><div class="l">Migrasi produk tercatat</div></div>
    <div class="card stat"><div class="n">{{ $pt->provisioningJobs->count() }}</div><div class="l">Riwayat provisioning</div></div>
    <div class="card stat"><div class="n">{{ $pt->provisioned_at?->format('Y-m-d') ?? '-' }}</div><div class="l">Provisioned at</div></div>
</div>

<div class="card">
<h2>Informasi</h2>
<dl class="kv">
    <dt>Company</dt><dd>{{ $pt->tenant?->company_name }} (<code>{{ $pt->tenant?->slug }}</code>)</dd>
    <dt>Produk</dt><dd>{{ $pt->product?->name }} (<code>{{ $pt->product?->slug }}</code>)</dd>
    <dt>Database terisolasi</dt><dd><code>{{ $pt->database_name }}</code> @if($pt->databaseServer)({{ $pt->databaseServer->host }}:{{ $pt->databaseServer->port }})@endif</dd>
    <dt>Mode database</dt><dd>{{ ($pt->metadata['legacy_shared_company_db'] ?? false) ? 'Legacy shared company DB (POS Retail existing)' : 'Database terisolasi per Product Tenant' }}</dd>
    <dt>Kredensial DB</dt><dd class="mut">Terenkripsi (tidak pernah ditampilkan)</dd>
    <dt>API base / App URL</dt><dd><code>{{ $pt->api_base_url ?? '-' }}</code> · <code>{{ $pt->app_url ?? '-' }}</code></dd>
    <dt>Error terakhir</dt><dd class="mut">{{ $pt->last_error ?? '-' }}</dd>
</dl>
@if($canManage)
<div class="top" style="margin-top:12px">
    @if($pt->status === 'failed' || $pt->status === 'pending' || $pt->status === 'suspended')
    <form class="inline" method="POST" action="{{ route('saas.product-tenants.retry', $pt->getKey()) }}">@csrf<button class="btn" type="submit">Retry Provisioning</button></form>
    @endif
    @if($pt->status === 'active')
    <form class="inline" method="POST" action="{{ route('saas.product-tenants.suspend', $pt->getKey()) }}">@csrf<button class="btn danger" type="submit" onclick="return confirm('Suspend product tenant ini? Produk lain tidak terpengaruh.')">Suspend</button></form>
    @elseif($pt->status === 'suspended')
    <form class="inline" method="POST" action="{{ route('saas.product-tenants.reactivate', $pt->getKey()) }}">@csrf<button class="btn" type="submit">Reactivate</button></form>
    @endif
    <form class="inline" method="POST" action="{{ route('saas.product-tenants.health', $pt->getKey()) }}">@csrf<button class="btn sec" type="submit">Cek Health</button></form>
</div>
@endif
</div>

<div class="card">
<h2>Provisioning History</h2>
@forelse($pt->provisioningJobs as $job)
<div style="border-top:1px solid var(--line);padding:10px 0">
    <strong>Job #{{ $job->getKey() }}</strong> <span class="badge {{ $job->status === 'succeeded' ? 'ok' : ($job->status === 'failed' ? 'bad' : 'warn') }}">{{ $job->status }}</span>
    <span class="mut">attempts {{ $job->attempts }} · {{ $job->created_at }}</span>
    @if($job->last_error)<p class="mut">{{ $job->last_error }}</p>@endif
    <ul>@foreach($job->logs as $l)<li class="mut">{{ $l->step }}: {{ $l->status }} {{ $l->detail }}</li>@endforeach</ul>
</div>
@empty<p class="mut">Belum ada job provisioning.</p>@endforelse
</div>

<div class="card">
<h2>Migration Status</h2>
<p class="mut">{{ $pt->migrationStatuses->where('status', 'migrated')->count() }} migrasi sukses · {{ $pt->migrationStatuses->where('status', 'failed')->count() }} gagal</p>
<div class="table-responsive"><table><thead><tr><th>Migrasi</th><th>Status</th><th>Ran at</th></tr></thead><tbody>
@forelse($pt->migrationStatuses->sortByDesc('id')->take(30) as $m)
<tr><td><code>{{ $m->migration }}</code></td><td>{{ $m->status }}</td><td class="mut">{{ $m->ran_at }}</td></tr>
@empty<tr><td colspan="3" class="mut">Belum ada catatan migrasi.</td></tr>@endforelse
</tbody></table></div>
</div>
@endsection
