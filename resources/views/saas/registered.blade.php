@extends('saas.layout')
@section('title', 'Pendaftaran diterima')
@section('content')
<div class="card" style="max-width:480px;margin-left:auto;margin-right:auto">
<h1>Pendaftaran diterima</h1>
<p>Tenant <strong>{{ $tenant->slug }}</strong> sedang diprovisioning (database + akun database khusus).</p>
<p class="mut">Langkah berikut: verifikasi email pemilik, lalu login ke aplikasi tenant setelah status ACTIVE. Kredensial owner dikirim via email.</p>
<a class="btn sec" href="/saas/masuk">Ke halaman masuk</a>
</div>
@endsection
