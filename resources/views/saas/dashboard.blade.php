@extends('saas.layout')
@section('title', 'Dashboard SaaS')
@section('content')
<h1>Dashboard SaaS</h1>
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
