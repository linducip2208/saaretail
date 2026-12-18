@extends('saas.layout')
@section('title', 'Verifikasi MFA')
@section('content')
<h1>Verifikasi MFA Admin</h1>
<div class="card">
<p class="mut">Masukkan kode 6 digit dari aplikasi authenticator atau kode pemulihan.</p>
<form method="POST" action="{{ route('saas.mfa.verify') }}">@csrf
<label>Kode verifikasi</label><input name="code" required autofocus autocomplete="one-time-code">
<button class="btn" type="submit">Verifikasi</button>
</form>
<p class="mut"><a href="{{ route('saas.login') }}">Kembali ke login</a></p>
</div>
@endsection
