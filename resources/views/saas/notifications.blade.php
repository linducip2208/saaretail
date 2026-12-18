@extends('saas.layout')
@section('title', 'Notifikasi')
@section('content')
<h1>Notifikasi</h1>
<div class="card">
<div class="top" style="margin-bottom:10px"><h2 style="margin:0">Notifikasi</h2>
<form class="inline" method="POST" action="{{ route('saas.notifications.retry') }}">@csrf<button class="btn sec" type="submit">Retry failed</button></form></div>
<form method="GET" action="{{ route('saas.notifications') }}" class="grid">
<div><label>Status</label><select name="status"><option value="">semua</option>@foreach(['queued','sent','failed','skipped'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>@endforeach</select></div>
<div><label>Event</label><select name="event"><option value="">semua</option>@foreach($events as $e)<option value="{{ $e }}" @selected(request('event')===$e)>{{ $e }}</option>@endforeach</select></div>
<div style="align-self:end"><button class="btn sec" type="submit">Filter</button></div>
</form>
</div>
<div class="card">
<table><tr><th>Waktu</th><th>Event</th><th>Channel</th><th>Penerima</th><th>Judul</th><th>Status</th></tr>
@forelse($notifications as $n)
<tr><td class="mut">{{ $n->created_at }}</td><td><code>{{ $n->event }}</code></td><td>{{ $n->channel }}</td><td class="mut">{{ $n->recipient ?? '-' }}</td><td>{{ $n->title }}</td>
<td><span class="badge {{ $n->status === 'sent' ? 'ok' : ($n->status === 'failed' ? 'bad' : 'warn') }}">{{ $n->status }}</span> @if($n->error)<span class="mut">{{ \Illuminate\Support\Str::limit($n->error, 40) }}</span>@endif</td></tr>
@empty<tr><td colspan="6" class="mut">Belum ada notifikasi.</td></tr>
@endforelse</table>
{{ $notifications->links() }}</div>
<div class="card"><h2>Template notifikasi</h2>
<p class="mut">Placeholder: <code>{title}</code>, <code>{body}</code>, <code>{tenant}</code>, <code>{event}</code>.</p>
<form method="POST" action="{{ route('saas.notifications.templates.store') }}">@csrf
<div class="grid">
<div><label>Event</label><input name="event" required placeholder="invoice.created"></div>
<div><label>Channel</label><select name="channel">@foreach(['email','in_app','webhook','whatsapp','push'] as $ch)<option value="{{ $ch }}">{{ $ch }}</option>@endforeach</select></div>
<div><label>Subject (opsional)</label><input name="subject"></div>
</div>
<label>Body</label><textarea name="body" rows="2" required></textarea>
<button class="btn" type="submit">Simpan template</button></form>
@foreach($templates as $tpl)
<form method="POST" action="{{ route('saas.notifications.templates.update', $tpl->getKey()) }}" style="border-top:1px solid var(--line);padding-top:8px;margin-top:8px">@csrf @method('PATCH')
<div class="grid">
<div><label>Event</label><input value="{{ $tpl->event }}/{{ $tpl->channel }}" disabled></div>
<div><label>Subject</label><input name="subject" value="{{ $tpl->subject }}"></div>
</div>
<label>Body</label><textarea name="body" rows="2" required>{{ $tpl->body }}</textarea>
<label style="display:inline"><input type="checkbox" name="active" value="1" style="width:auto" @checked($tpl->active)> aktif</label>
<button class="btn sec" type="submit">Simpan</button></form>
<form class="inline" method="POST" action="{{ route('saas.notifications.templates.destroy', $tpl->getKey()) }}">@csrf @method('DELETE')<button class="btn danger" type="submit">Hapus template</button></form>
@endforeach
</div>
@endsection
