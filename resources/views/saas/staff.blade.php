@extends('saas.layout')
@section('title', 'Staf Admin')
@section('content')
<h1>Staf Admin &amp; Role</h1>
<div class="card"><h2>Tambah staf</h2>
<form method="POST" action="{{ route('saas.staff.store') }}">@csrf
<div class="grid">
<div><label>Nama</label><input name="name" required></div>
<div><label>Email</label><input type="email" name="email" required></div>
<div><label>Password</label><input type="password" name="password" required minlength="8"></div>
<div><label>Role</label><select name="role_slug">@foreach($roles as $r)<option value="{{ $r->slug }}">{{ $r->name }}</option>@endforeach</select></div>
</div>
<button class="btn" type="submit">Tambah staf</button></form></div>
<div class="card"><h2>Daftar staf</h2>
<table><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Ubah</th></tr>
@foreach($users as $u)
<tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td><span class="badge">{{ $u->role?->name ?? '-' }}</span></td>
<td>{{ $u->active ? 'aktif' : 'nonaktif' }}</td>
<td>
<form class="inline" method="POST" action="{{ route('saas.staff.update', $u->getKey()) }}">@csrf @method('PATCH')
<select name="role_slug" style="width:auto;display:inline-block;margin:0">@foreach($roles as $r)<option value="{{ $r->slug }}" @selected($u->saas_role_id === $r->getKey())>{{ $r->name }}</option>@endforeach</select>
<input type="hidden" name="name" value="{{ $u->name }}">
<label style="display:inline"><input type="checkbox" name="active" value="1" style="width:auto" @checked($u->active)> aktif</label>
<input type="password" name="password" placeholder="password baru (opsional)" style="width:180px;display:inline-block;margin:0">
<button class="btn sec" type="submit">Simpan</button></form>
</td></tr>
@endforeach</table>{{ $users->links() }}</div>
<div class="card"><h2>Permission role</h2>
@foreach($roles as $r)
<div style="margin-bottom:12px"><strong>{{ $r->name }}</strong> <code>{{ $r->slug }}</code>
@if($r->slug === 'superadmin')<span class="mut">— semua permission (*)</span>
@else
<form method="POST" action="{{ route('saas.staff.roles.permissions', $r->getKey()) }}">@csrf
<label>Permission (pisahkan koma)</label>
<input name="permissions[]" value="{{ $r->permissions->pluck('permission')->join(',') }}" placeholder="billing.view,billing.manage">
<button class="btn sec" type="submit">Simpan permission</button></form>
@endif
</div>
@endforeach
<p class="mut">Permission yang tersedia: tenants.view, tenants.manage, billing.view, billing.manage, plans.view, plans.manage, products.manage, servers.manage, support.manage, resellers.manage, staff.manage, audit.view, monitoring.view, reseller.view.</p>
</div>
@endsection
