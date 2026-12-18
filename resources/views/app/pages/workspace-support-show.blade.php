@extends('app.layout')
@section('title','Tiket #'.$ticket->id)
@section('content')
<div class="card">
<h2>#{{ $ticket->id }} — {{ $ticket->subject }} <span class="badge">{{ $ticket->status }}</span></h2>
<p class="mut">Prioritas {{ $ticket->priority }} · dibuat {{ $ticket->created_at }}</p>
<p><a href="{{ route('workspace.support') }}">← Semua tiket</a></p>
@forelse($ticket->messages as $m)
<div style="border-top:1px solid #e5e9f2;padding:10px 0">
<strong>{{ $m->author_type === 'staff' ? 'Support' : 'Anda' }}</strong> <span class="mut">{{ $m->created_at }}</span>
<p style="white-space:pre-wrap">{{ $m->body }}</p>
@if($m->attachment_path)<a href="{{ route('workspace.support.attachment', [$ticket->getKey(), $m->getKey()]) }}">Lampiran: {{ $m->attachment_name }}</a>@endif
</div>
@empty<p class="mut">Belum ada pesan.</p>
@endforelse
</div>
<div class="card"><h2>Balas</h2>
<form method="POST" action="{{ route('workspace.support.reply', $ticket->getKey()) }}" enctype="multipart/form-data">@csrf
<label>Pesan</label><textarea name="body" rows="4" required></textarea>
<label>Lampiran (opsional, maks 5MB)</label><input type="file" name="attachment">
<button class="btn" type="submit">Kirim balasan</button></form>
@if(! in_array($ticket->status, ['closed'], true))
<form method="POST" action="{{ route('workspace.support.close', $ticket->getKey()) }}" style="margin-top:8px">@csrf<button class="btn sec" type="submit">Tutup tiket</button></form>
@endif
</div>
@endsection
