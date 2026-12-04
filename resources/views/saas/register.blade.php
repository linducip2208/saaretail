@extends('saas.layout')
@section('title', 'Daftar tenant')
@section('content')
<div class="card" style="max-width:560px">
<h1>Daftarkan perusahaan Anda</h1>
<p class="mut">Database + user MySQL khusus dibuat otomatis. Masa trial mengikuti plan.</p>
<form method="POST" action="/daftar">@csrf
<label>Nama perusahaan</label><input name="company_name" required value="{{ old('company_name') }}">
<label>Slug tenant (huruf kecil/angka/underscore)</label><input name="slug" required value="{{ old('slug') }}">
<label>Nama pemilik</label><input name="owner_name" required value="{{ old('owner_name') }}">
<label>Email pemilik</label><input type="email" name="owner_email" required value="{{ old('owner_email') }}">
<label>Password akun SaaS</label><input type="password" name="password" required>
<label>Plan</label>
<select name="plan_slug">@foreach($plans as $p)<option value="{{ $p->slug }}">{{ $p->name }} — Rp{{ number_format($p->price_monthly) }}/bln (trial {{ $p->trial_days }} hari)</option>@endforeach</select>
<button class="btn" type="submit">Daftar &amp; buat tenant</button>
</form>
</div>
@endsection
