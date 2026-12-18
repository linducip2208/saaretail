@extends('saas.layout')
@section('title', 'Produk')
@section('content')
<h1>Product Registry</h1>
<p class="mut">Katalog aplikasi platform. Core memakai slug stabil; produk baru tidak membutuhkan perubahan logika tenant/billing.</p>
<div class="card">
<table><tr><th>Produk</th><th>Slug</th><th>Kategori</th><th>Versi</th><th>Status</th><th>Entitlement</th><th>Aksi</th></tr>
@foreach($products as $p)
<tr>
<td><strong>{{ $p->name }}</strong><br><span class="mut">{{ $p->api_base_path }}</span></td>
<td><code>{{ $p->slug }}</code></td>
<td class="mut">{{ $p->category ?? '-' }}</td>
<td class="mut">{{ $p->version }}</td>
<td><span class="badge {{ in_array($p->status, ['published','active']) ? 'ok' : ($p->status === 'archived' ? 'bad' : 'warn') }}">{{ $p->status }}</span></td>
<td class="mut">{{ $p->entitlements_count }} tenant</td>
<td>
<form class="inline" method="POST" action="{{ route('saas.products.status', $p->getKey()) }}">@csrf
<select name="status" style="width:auto;display:inline-block;margin:0">
@foreach(\App\Models\Saas\Product::TRANSITIONS[$p->status] ?? [] as $to)<option value="{{ $to }}">{{ $to }}</option>@endforeach
</select>
<button class="btn sec" type="submit">Ubah status</button></form>
</td>
</tr>
@endforeach</table>
</div>
<div class="card"><h2>Tambah produk</h2>
<form method="POST" action="{{ route('saas.products.store') }}">
@csrf
<div class="grid">
<div><label>Slug</label><input name="slug" required placeholder="pos-resto"></div>
<div><label>Nama</label><input name="name" required placeholder="POS Resto"></div>
<div><label>Kategori</label><input name="category" placeholder="fnb"></div>
<div><label>Versi</label><input name="version" value="1.0.0"></div>
<div><label>API base path</label><input name="api_base_path" placeholder="/api/resto/v1"></div>
<div><label>App route</label><input name="app_route" placeholder="/resto"></div>
<div><label>Status awal</label><select name="status"><option value="draft">draft</option><option value="development">development</option><option value="published">published</option></select></div>
<div><label>Docs URL</label><input name="docs_url" placeholder="/docs"></div>
</div>
<label>Deskripsi</label><textarea name="description" rows="2"></textarea>
<button class="btn" type="submit">Simpan produk</button>
</form></div>
@endsection
