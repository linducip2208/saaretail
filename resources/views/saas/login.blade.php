@extends('saas.layout')
@section('title', 'Masuk SaaS')
@section('content')
<div class="card" style="max-width:420px">
<h1>Masuk panel SaaS</h1>
<p class="mut">Superadmin dan pemilik tenant.</p>
<form method="POST" action="/saas/masuk">@csrf
<label>Email</label><input type="email" name="email" required value="{{ old('email') }}">
<label>Password</label><input type="password" name="password" required>
<button class="btn" type="submit">Masuk</button>
</form>
</div>
@endsection
