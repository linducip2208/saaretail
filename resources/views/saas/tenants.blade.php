@extends('saas.layout')
@section('title', 'Tenant')
@section('content')
<h1>Tenant</h1>
<div class="card">
<table><tr><th>Perusahaan</th><th>ID Toko</th><th>Status</th><th>Langganan</th><th>Provisioned</th><th></th></tr>
@foreach($tenants as $t)<tr>
<td>{{ $t->company_name }}</td><td><code>{{ $t->slug }}</code></td>
<td><span class="badge {{ $t->status === 'active' ? 'ok' : ($t->status === 'pending' ? 'warn' : 'bad') }}">{{ $t->status }}</span></td>
<td class="mut">{{ $t->activeSubscription?->plan?->slug }}/{{ $t->activeSubscription?->status ?? '-' }}</td>
<td class="mut">{{ $t->provisioned_at?->toDateTimeString() ?? '-' }}</td>
<td><a href="{{ route('saas.tenants.show', $t->getKey()) }}">Lihat</a></td>
</tr>@endforeach</table>
{{ $tenants->links() }}
</div>
@endsection
