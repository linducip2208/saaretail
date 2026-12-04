@extends('saas.layout')
@section('title', 'Audit SaaS')
@section('content')
<h1>Audit log SaaS</h1>
<div class="card"><table><tr><th>Waktu</th><th>Tenant</th><th>User</th><th>Aksi</th><th>Detail</th><th>IP</th></tr>
@foreach($logs as $l)<tr><td class="mut">{{ $l->created_at }}</td><td class="mut">{{ substr((string) $l->tenant_id, 0, 8) }}</td><td class="mut">{{ $l->saas_user_id }}</td><td><code>{{ $l->action }}</code></td><td class="mut">{{ $l->detail }}</td><td class="mut">{{ $l->ip }}</td></tr>@endforeach</table>
{{ $logs->links() }}</div>
@endsection
