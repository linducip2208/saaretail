@extends('saas.layout')
@section('title', 'Email terverifikasi')
@section('content')
<div class="card" style="max-width:480px;margin-left:auto;margin-right:auto">
<h1>Email terverifikasi</h1>
<p>Akun <strong>{{ $user->email }}</strong> aktif. Silakan masuk ke panel SaaS.</p>
<a class="btn" href="/saas/masuk">Masuk</a>
</div>
@endsection
