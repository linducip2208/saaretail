@extends('saas.layout')
@section('title', 'RBAC & Role Matrix')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">RBAC Platform &amp; Role Industri</h1>
        <p class="mut" style="margin:2px 0 0">Matriks role platform SAAS CORE dan template role industri tenant (Company Admin, Finance Manager, Branch Manager, Supervisor, Cashier, Operational Staff, Mechanic, Laundry Operator, Pharmacist, Auditor, Read-only).</p>
    </div>
</div>

<div class="card">
<h2>Role Platform &amp; Permission</h2>
<div class="table-responsive"><table>
<thead><tr><th>Role</th><th>Kode Role</th><th>Permission</th></tr></thead>
<tbody>
@foreach($platformRoles as $role)
<tr><td><strong>{{ $role->name }}</strong></td><td><code>{{ $role->slug }}</code></td>
<td class="mut">{{ $role->permissions->pluck('permission')->sort()->implode(', ') ?: '-' }}</td></tr>
@endforeach
</tbody></table></div>
</div>

<div class="card">
<h2>Template Role Industri Tenant</h2>
<div class="table-responsive"><table>
<thead><tr><th>Role</th><th>Kode</th><th>Deskripsi</th><th>Permission tenant</th></tr></thead>
<tbody>
@foreach($industryMatrix as $slug => $def)
<tr><td><strong>{{ $def['name'] }}</strong></td><td><code>{{ $slug }}</code></td><td class="mut">{{ $def['description'] }}</td>
<td class="mut">{{ implode(', ', $def['permissions']) }}</td></tr>
@endforeach
</tbody></table></div>
<p class="mut">Sinkronkan ke tenant yang sudah ada: <code>php artisan saas:rbac:seed-industry --tenant=id_toko</code> (tanpa opsi = semua tenant). Tenant baru otomatis mendapat role ini saat provisioning.</p>
</div>

<div class="card">
<h2>Permission Tenant Standar</h2>
<div class="table-responsive"><table>
<thead><tr><th>Kode Permission</th><th>Nama</th><th>Grup</th></tr></thead>
<tbody>
@foreach($industryPermissions as $slug => [$name, $group])
<tr><td><code>{{ $slug }}</code></td><td>{{ $name }}</td><td class="mut">{{ $group }}</td></tr>
@endforeach
</tbody></table></div>
</div>
@endsection
