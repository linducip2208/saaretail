@extends('app.layout')
@section('title','Undangan Tim')
@section('content')
<div class="card">
<h2>Undang anggota baru</h2>
<p class="mut">Penerima mendapat tautan 7 hari. Setelah diterima, akun + hak akses dibuat otomatis.</p>
<form method="POST" action="{{ route('team.invitations.store') }}" class="grid gap-2">
@csrf
<label>Email</label><input type="email" name="email" required>
<label>Peran</label>
<select name="role">@foreach($roles as $r)<option value="{{ $r->slug }}">{{ $r->name }}</option>@endforeach</select>
<button class="btn" type="submit">Kirim undangan</button>
</form>
</div>
<div class="card"><h2>Undangan terkirim</h2>
<table><tr><th>Email</th><th>Peran</th><th>Kedaluwarsa</th><th>Status</th><th></th></tr>
@forelse($invites as $i)<tr>
<td>{{ $i->email }}</td><td>{{ $i->role }}</td>
<td class="mut">{{ $i->expires_at }}</td>
<td>{{ $i->accepted_at ? 'diterima' : ($i->expires_at->isPast() ? 'kedaluwarsa' : 'menunggu') }}</td>
<td>@if(!$i->accepted_at)<form method="POST" action="{{ route('team.invitations.revoke', $i->getKey()) }}" class="inline">@csrf<button class="btn sec" type="submit" onclick="return confirm('Batalkan undangan?')">Batalkan</button></form>@endif</td>
</tr>@empty<tr><td colspan="5" class="mut">Belum ada undangan.</td></tr>@endforelse</table>
{{ $invites->links() }}</div>
@endsection
