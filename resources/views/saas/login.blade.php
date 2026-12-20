@extends('saas.layout')
@section('title', 'Masuk SaaS')
@section('content')
<div class="saas-auth-card">
    <div style="text-align:center;margin-bottom:1.25rem">
        <h1>Masuk panel SaaS</h1>
        <p class="mut" style="margin:0">Superadmin dan pemilik tenant.</p>
    </div>
    <form method="POST" action="/saas/masuk" style="display:flex;flex-direction:column">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" required value="{{ old('email') }}" autofocus autocomplete="username" placeholder="nama@perusahaan.id">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
        <button class="btn" type="submit" style="width:100%;margin-top:0.35rem;padding:0.6rem 0.9rem">
            <i class="ki-filled ki-shield-tick"></i> Masuk
        </button>
    </form>
</div>
@endsection
