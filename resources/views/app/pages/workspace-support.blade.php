@extends('app.layout')
@section('title','Support Center')
@section('content')
<div class="card">
<h2>Support Center — {{ $tenant->company_name }}</h2>
<p><a href="{{ route('workspace.index') }}">← Kembali ke Tenant Dashboard</a></p>
<form method="POST" action="{{ route('workspace.support.store') }}">@csrf
<div class="grid gap-2">
<div><label>Subjek</label><input name="subject" required maxlength="190"></div>
<div><label>Kategori</label><input name="category" maxlength="60"></div>
<div><label>Prioritas</label><select name="priority"><option value="low">Low</option><option value="normal" selected>Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
</div>
<label>Pesan</label><textarea name="body" rows="3" required></textarea>
<button class="btn" type="submit">Buat tiket</button>
</form>
</div>
<div class="card"><h2>Tiket saya</h2>
<table><tr><th>#</th><th>Subjek</th><th>Prioritas</th><th>Status</th><th>Update</th></tr>
@forelse($tickets as $t)
<tr><td>{{ $t->id }}</td><td><a href="{{ route('workspace.support.show', $t->getKey()) }}">{{ $t->subject }}</a></td><td>{{ $t->priority }}</td><td><span class="badge">{{ $t->status }}</span></td><td class="mut">{{ $t->last_reply_at }}</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada tiket.</td></tr>
@endforelse</table>
{{ $tickets->links() }}</div>
<div class="card"><h2>Knowledge Base</h2>
<table><tr><th>Artikel</th><th>Kategori</th></tr>
@forelse($articles as $a)
<tr><td><a href="{{ route('workspace.kb.show', $a->getKey()) }}">{{ $a->title }}</a></td><td class="mut">{{ $a->category ?? '-' }}</td></tr>
@empty<tr><td colspan="2" class="mut">Belum ada artikel.</td></tr>@endforelse</table></div>
@endsection
