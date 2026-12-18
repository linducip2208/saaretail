@extends('saas.layout')
@section('title', 'Keamanan Admin')
@section('content')
<h1>Keamanan Admin</h1>
@if(session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
@if(!empty($plainCodes))
<div class="card"><h2>Kode pemulihan (simpan sekarang)</h2>
<p class="mut">Kode ini hanya ditampilkan sekali.</p>
<pre>{{ implode("\n", $plainCodes) }}</pre></div>
@endif
<div class="card"><h2>MFA (TOTP)</h2>
<p>Status: <span class="badge {{ $user->mfa_enabled ? 'ok' : 'warn' }}">{{ $user->mfa_enabled ? 'aktif' : 'nonaktif' }}</span>
@if($user->mfa_enabled) <span class="mut">Kode pemulihan tersisa: {{ $remaining }}</span>@endif</p>
@if(! $user->mfa_enabled)
<p class="mut">Secret: <code>{{ $secret }}</code></p>
@if($otpauth)<p class="mut" style="word-break:break-all">otpauth: <code>{{ $otpauth }}</code></p>@endif
<form method="POST" action="{{ route('saas.security.mfa.enable') }}">@csrf
<label>Kode dari authenticator</label><input name="code" required>
<button class="btn" type="submit">Aktifkan MFA</button></form>
@else
<form method="POST" action="{{ route('saas.security.mfa.disable') }}">@csrf
<label>Password saat ini</label><input type="password" name="password" required>
<button class="btn danger" type="submit">Nonaktifkan MFA</button></form>
@endif
</div>
<div class="card"><h2>Riwayat login admin</h2>
<table><tr><th>Waktu</th><th>Event</th><th>Perangkat</th><th>IP</th><th>Status</th></tr>
@forelse($histories as $h)
<tr><td class="mut">{{ $h->created_at }}</td><td>{{ $h->event }}</td><td class="mut">{{ $h->device }}</td><td class="mut">{{ $h->ip }}</td><td>{{ $h->success ? 'OK' : 'Gagal' }}</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada riwayat.</td></tr>
@endforelse</table></div>
@endsection
