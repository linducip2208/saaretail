@extends('saas.layout')
@section('title', 'Tiket #'.$ticket->id)
@section('content')
<h1>Tiket #{{ $ticket->id }} — {{ $ticket->subject }}</h1>
<p class="mut">{{ $ticket->tenant?->company_name }} · prioritas {{ $ticket->priority }} · status {{ $ticket->status }}</p>
<div class="card"><h2>Ubah tiket</h2>
<form method="POST" action="{{ route('saas.support.update', $ticket->getKey()) }}">@csrf
<div class="grid">
<div><label>Status</label><select name="status">@foreach(['open','pending','resolved','closed'] as $s)<option value="{{ $s }}" @selected($ticket->status===$s)>{{ $s }}</option>@endforeach</select></div>
<div><label>Prioritas</label><select name="priority">@foreach(['low','normal','high','urgent'] as $p)<option value="{{ $p }}" @selected($ticket->priority===$p)>{{ $p }}</option>@endforeach</select></div>
<div><label>Assignee</label><select name="assigned_to_saas_user_id"><option value="">-</option>@foreach($staff as $s)<option value="{{ $s->id }}" @selected($ticket->assigned_to_saas_user_id===$s->id)>{{ $s->name }}</option>@endforeach</select></div>
</div>
<button class="btn sec" type="submit">Simpan</button></form></div>
<div class="card"><h2>Percakapan</h2>
@forelse($ticket->messages as $m)
<div style="border-top:1px solid var(--line);padding:10px 0">
<strong>{{ $m->author_type === 'staff' ? 'Staf' : 'Tenant' }}</strong>
@if($m->is_internal)<span class="badge warn">internal</span>@endif
<span class="mut">{{ $m->created_at }}</span>
<p style="white-space:pre-wrap">{{ $m->body }}</p>
@if($m->attachment_path)<a href="{{ route('saas.support.attachment', [$ticket->getKey(), $m->getKey()]) }}">Lampiran: {{ $m->attachment_name }}</a>@endif
</div>
@empty<p class="mut">Belum ada pesan.</p>
@endforelse
</div>
<div class="card"><h2>Balas</h2>
<form method="POST" action="{{ route('saas.support.reply', $ticket->getKey()) }}" enctype="multipart/form-data">@csrf
<label>Pesan</label><textarea name="body" rows="4" required></textarea>
<label>Lampiran (opsional, maks 5MB)</label><input type="file" name="attachment">
<label><input type="checkbox" name="is_internal" value="1" style="width:auto"> catatan internal (tidak terlihat tenant)</label>
<button class="btn" type="submit">Kirim balasan</button></form></div>
<p><a href="{{ route('saas.support') }}">← Kembali ke daftar tiket</a></p>
@endsection
