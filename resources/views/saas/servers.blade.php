@extends('saas.layout')
@section('title', 'Server database')
@section('content')
<h1>Server database</h1>
<div class="card"><h2>Tambah server</h2>
<form method="POST" action="{{ route('saas.servers.store') }}">@csrf
<label>Nama</label><input name="name" required>
<label>Host</label><input name="host" required value="127.0.0.1">
<label>Port</label><input type="number" name="port" value="3306" required>
<label>Kapasitas (tenant)</label><input type="number" name="capacity" value="100">
<label>Catatan</label><input name="notes">
<button class="btn" type="submit">Tambah</button></form></div>
<div class="card"><table><tr><th>Nama</th><th>Host</th><th>Tenant</th><th>Default</th><th>Aktif</th><th></th></tr>
@foreach($servers as $s)<tr>
<td>{{ $s->name }}</td><td><code>{{ $s->host }}:{{ $s->port }}</code></td><td>{{ $s->tenants_count }}/{{ $s->capacity }}</td>
<td>{{ $s->is_default ? 'Ya' : '-' }}</td><td>{{ $s->active ? 'Ya' : 'Nonaktif' }}</td>
<td><form class="inline" method="POST" action="{{ route('saas.servers.update', $s->getKey()) }}">@csrf @method('PATCH')
<input type="hidden" name="host" value="{{ $s->host }}"><input type="hidden" name="port" value="{{ $s->port }}">
<input type="hidden" name="active" value="{{ $s->active ? 0 : 1 }}">
<button class="btn sec" type="submit">{{ $s->active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></td>
</tr>@endforeach</table>
<p class="mut">Server baru wajib punya procedure <code>saas_central.saas_provision_tenant</code> + <code>saas_drop_tenant</code> dan user provisioner (lihat docs/DATABASE_PER_TENANT.md) sebelum dipakai.</p></div>
@endsection
