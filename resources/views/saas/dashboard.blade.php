@extends('saas.layout')
@section('title', 'Dashboard SaaS')
@section('content')
<h1>Dashboard SaaS</h1>
@if($isSuper)
<div class="card"><h2>Kesehatan server DB (TCP)</h2>
<table><tr><th>Server</th><th>Host</th><th>Status</th></tr>
@foreach($servers as $s)<tr><td>{{ $s->name }}</td><td><code>{{ $s->host }}:{{ $s->port }}</code></td>
<td><span class="badge {{ $s->reachable ? 'ok' : 'bad' }}">{{ $s->reachable ? 'terjangkau' : 'tidak terjangkau' }}</span></td></tr>@endforeach</table></div>
@if($failedJobs->isNotEmpty())
<div class="card"><h2>Provisioning gagal (butuh aksi)</h2>
<table><tr><th>Job</th><th>Tenant</th><th>Error</th><th></th></tr>
@foreach($failedJobs as $j)<tr><td>{{ $j->id }}</td><td>{{ $j->tenant?->slug }}</td><td class="mut">{{ \Illuminate\Support\Str::limit($j->last_error, 80) }}</td>
<td><a href="{{ route('saas.tenants.show', $j->tenant_id) }}">Lihat</a></td></tr>@endforeach</table></div>
@endif
@endif
<div class="grid">
<div class="card stat"><div class="n">{{ $tenantsTotal }}</div><div class="l">Tenant</div></div>
<div class="card stat"><div class="n">{{ $tenantsActive }}</div><div class="l">Aktif</div></div>
<div class="card stat"><div class="n">{{ $tenantsPending }}</div><div class="l">Pending</div></div>
<div class="card stat"><div class="n">{{ $tenantsFailed }}</div><div class="l">Provisioning gagal</div></div>
<div class="card stat"><div class="n">Rp{{ number_format($revenuePaid) }}</div><div class="l">Pendapatan lunas</div></div>
<div class="card stat"><div class="n">{{ $invoicesPending }}</div><div class="l">Invoice pending</div></div>
</div>
<div class="card">
<h2>Tenant terbaru</h2>
<table><tr><th>Perusahaan</th><th>Slug</th><th>Status</th><th>Provisioned</th><th></th></tr>
@foreach($recentTenants as $t)<tr>
<td>{{ $t->company_name }}</td><td><code>{{ $t->slug }}</code></td>
<td><span class="badge {{ $t->status === 'active' ? 'ok' : ($t->status === 'pending' ? 'warn' : 'bad') }}">{{ $t->status }}</span></td>
<td class="mut">{{ $t->provisioned_at?->toDateTimeString() ?? '-' }}</td>
<td><a href="{{ route('saas.tenants.show', $t->getKey()) }}">Lihat</a></td>
</tr>@endforeach</table>
</div>
@endsection
