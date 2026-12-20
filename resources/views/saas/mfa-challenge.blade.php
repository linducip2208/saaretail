@extends('saas.layout')
@section('title', 'Verifikasi MFA')
@section('content')
<div class="saas-auth-card">
    <div style="text-align:center;margin-bottom:1.25rem">
        <h1>Verifikasi MFA Admin</h1>
        <p class="mut" style="margin:0">Masukkan kode 6 digit dari aplikasi authenticator atau kode pemulihan.</p>
    </div>
    <form method="POST" action="{{ route('saas.mfa.verify') }}" style="display:flex;flex-direction:column">
        @csrf
        <label for="code">Kode verifikasi</label>
        <input id="code" name="code" required autofocus autocomplete="one-time-code" inputmode="numeric" placeholder="000000">
        <button class="btn" type="submit" style="width:100%;margin-top:0.35rem;padding:0.6rem 0.9rem">
            <i class="ki-filled ki-shield-tick"></i> Verifikasi
        </button>
    </form>
    <p class="mut" style="text-align:center;margin-top:1rem"><a href="{{ route('saas.login') }}">Kembali ke login</a></p>
</div>
@endsection
