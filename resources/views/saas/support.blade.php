@extends('saas.layout')
@section('title', 'Support Center')
@section('content')
<h1>Support Center</h1>
<div class="card"><h2>Tiket</h2>
<form method="GET" action="{{ route('saas.support') }}" class="grid">
<div><label>Status</label><select name="status"><option value="">semua</option>@foreach(['open','pending','resolved','closed'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>@endforeach</select></div>
<div><label>Prioritas</label><select name="priority"><option value="">semua</option>@foreach(['low','normal','high','urgent'] as $p)<option value="{{ $p }}" @selected(request('priority')===$p)>{{ $p }}</option>@endforeach</select></div>
<div style="align-self:end"><button class="btn sec" type="submit">Filter</button></div>
</form>
<table><tr><th>#</th><th>Subjek</th><th>Tenant</th><th>Prioritas</th><th>Status</th><th>Pesan</th><th>Assignee</th></tr>
@forelse($tickets as $t)
<tr><td>{{ $t->id }}</td><td><a href="{{ route('saas.support.show', $t->getKey()) }}">{{ $t->subject }}</a></td>
<td>{{ $t->tenant?->company_name ?? '-' }}</td><td><span class="badge {{ in_array($t->priority, ['high','urgent']) ? 'bad' : '' }}">{{ $t->priority }}</span></td>
<td><span class="badge {{ in_array($t->status, ['resolved','closed']) ? 'ok' : 'warn' }}">{{ $t->status }}</span></td><td>{{ $t->messages_count }}</td><td class="mut">{{ $t->assignee?->name ?? '-' }}</td></tr>
@empty<tr><td colspan="7" class="mut">Belum ada tiket.</td></tr>
@endforelse</table>
{{ $tickets->links() }}</div>
<div class="card"><h2>Knowledge Base</h2>
<form method="POST" action="{{ route('saas.support.kb.store') }}">@csrf
<div class="grid">
<div><label>Judul</label><input name="title" required></div>
<div><label>Kategori</label><input name="category"></div>
</div>
<label>Isi</label><textarea name="body" rows="3" required></textarea>
<label><input type="checkbox" name="published" value="1" checked style="width:auto"> terbit</label>
<button class="btn" type="submit">Tambah artikel</button></form>
@foreach($articles as $a)
<form method="POST" action="{{ route('saas.support.kb.update', $a->getKey()) }}" style="border-top:1px solid var(--line);padding-top:10px;margin-top:10px">@csrf @method('PATCH')
<div class="grid">
<div><label>Judul</label><input name="title" value="{{ $a->title }}" required></div>
<div><label>Kategori</label><input name="category" value="{{ $a->category }}"></div>
</div>
<label>Isi</label><textarea name="body" rows="2" required>{{ $a->body }}</textarea>
<label><input type="checkbox" name="published" value="1" @checked($a->published) style="width:auto"> terbit</label>
<button class="btn sec" type="submit">Simpan</button>
</form>
<form method="POST" action="{{ route('saas.support.kb.destroy', $a->getKey()) }}" class="inline">@csrf @method('DELETE')<button class="btn danger" type="submit" onclick="return confirm('Hapus artikel?')">Hapus {{ $a->slug }}</button></form>
@endforeach
</div>
@endsection
