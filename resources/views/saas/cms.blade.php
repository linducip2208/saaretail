@extends('saas.layout')
@section('title', 'CMS & Leads')
@section('content')
<h1>CMS &amp; Marketing</h1>
<div class="card"><h2>Halaman publik</h2>
<form method="POST" action="{{ route('saas.cms.pages.store') }}">@csrf
<div class="grid">
<div><label>Judul</label><input name="title" required></div>
<div><label>Slug (opsional)</label><input name="slug"></div>
<div><label>Status</label><select name="status"><option value="draft">draft</option><option value="published">published</option></select></div>
<div><label>Meta title</label><input name="meta_title"></div>
<div><label>Meta description</label><input name="meta_description"></div>
</div>
<label>Konten</label><textarea name="content" rows="3"></textarea>
<button class="btn" type="submit">Tambah halaman</button></form>
<table style="margin-top:12px"><tr><th>Judul</th><th>Slug</th><th>Status</th><th>Ubah</th></tr>
@forelse($pages as $p)
<tr><td colspan="4" style="padding:10px 0">
<form method="POST" action="{{ route('saas.cms.pages.update', $p->getKey()) }}">@csrf @method('PATCH')
<div class="grid">
<div><label>Judul</label><input name="title" value="{{ $p->title }}" required></div>
<div><label>Slug</label><input value="{{ $p->slug }}" disabled></div>
<div><label>Status</label><select name="status"><option value="draft" @selected($p->status==='draft')>draft</option><option value="published" @selected($p->status==='published')>published</option></select></div>
<div><label>Meta title</label><input name="meta_title" value="{{ $p->meta_title }}"></div>
<div><label>Meta description</label><input name="meta_description" value="{{ $p->meta_description }}"></div>
</div>
<textarea name="content" rows="2">{{ $p->content }}</textarea>
<button class="btn sec" type="submit">Simpan</button></form>
<form class="inline" method="POST" action="{{ route('saas.cms.pages.destroy', $p->getKey()) }}">@csrf @method('DELETE')<button class="btn danger" type="submit" onclick="return confirm('Hapus halaman?')">Hapus {{ $p->slug }}</button></form>
</td></tr>
@empty<tr><td colspan="4" class="mut">Belum ada halaman.</td></tr>@endforelse</table></div>

<div class="card"><h2>Banner</h2>
<form method="POST" action="{{ route('saas.cms.banners.store') }}">@csrf
<div class="grid">
<div><label>Judul</label><input name="title" required></div>
<div><label>Subjudul</label><input name="subtitle"></div>
<div><label>URL gambar</label><input name="image_url"></div>
<div><label>URL link</label><input name="link_url"></div>
<div><label>Posisi</label><input type="number" name="position" value="0" min="0"></div>
</div>
<button class="btn" type="submit">Tambah banner</button></form>
<table style="margin-top:12px"><tr><th>Judul</th><th>Posisi</th><th>Status</th><th>Ubah</th></tr>
@forelse($banners as $b)
<tr><td>{{ $b->title }}</td><td>{{ $b->position }}</td><td>{{ $b->active ? 'aktif' : 'nonaktif' }}</td>
<td>
<form class="inline" method="POST" action="{{ route('saas.cms.banners.update', $b->getKey()) }}">@csrf @method('PATCH')
<input type="hidden" name="title" value="{{ $b->title }}">
<input type="hidden" name="subtitle" value="{{ $b->subtitle }}">
<input type="hidden" name="image_url" value="{{ $b->image_url }}">
<input type="hidden" name="link_url" value="{{ $b->link_url }}">
<input type="hidden" name="position" value="{{ $b->position }}">
<label style="display:inline"><input type="checkbox" name="active" value="1" style="width:auto" @checked($b->active)> aktif</label>
<button class="btn sec" type="submit">Simpan</button></form>
<form class="inline" method="POST" action="{{ route('saas.cms.banners.destroy', $b->getKey()) }}">@csrf @method('DELETE')<button class="btn danger" type="submit">Hapus</button></form>
</td></tr>
@empty<tr><td colspan="4" class="mut">Belum ada banner.</td></tr>@endforelse</table></div>

<div class="card"><h2>Leads / demo request</h2>
<table><tr><th>Waktu</th><th>Nama</th><th>Email</th><th>Telepon</th><th>Perusahaan</th><th>Sumber</th><th>Status</th></tr>
@forelse($leads as $l)
<tr><td class="mut">{{ $l->created_at }}</td><td>{{ $l->name }}</td><td>{{ $l->email }}</td><td class="mut">{{ $l->phone }}</td><td class="mut">{{ $l->company }}</td><td class="mut">{{ $l->source }}</td>
<td><form class="inline" method="POST" action="{{ route('saas.cms.leads.update', $l->getKey()) }}">@csrf @method('PATCH')
<select name="status" style="width:auto;display:inline-block;margin:0" onchange="this.form.submit()">@foreach(['new','contacted','qualified','won','lost'] as $s)<option value="{{ $s }}" @selected($l->status===$s)>{{ $s }}</option>@endforeach</select></form></td></tr>
@empty<tr><td colspan="7" class="mut">Belum ada lead.</td></tr>@endforelse</table>
{{ $leads->links() }}</div>
@endsection
