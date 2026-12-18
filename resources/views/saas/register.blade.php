@extends('saas.layout')
@section('title', 'Daftar — SaaS POS Retail')
@section('content')
<div class="card" style="max-width:960px">
<h1>POS Retail SaaS untuk toko & cabang Anda</h1>
<p class="mut">Satu perusahaan = satu database + satu user MySQL khusus (terisolasi beneran). Trial mengikuti plan, suspend tidak menghapus data.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin:16px 0">
@foreach($plans as $p)
<div style="border:1px solid #ddd;border-radius:10px;padding:14px">
<h3 style="margin:0">{{ $p->name }}</h3>
<p style="font-size:22px;margin:6px 0">Rp{{ number_format($p->price_monthly) }}<small class="mut">/bln</small></p>
<p class="mut" style="margin:0 0 8px">Rp{{ number_format($p->price_yearly) }}/thn · trial {{ $p->trial_days }} hari</p>
<ul class="mut" style="padding-left:18px;margin:0 0 8px">
<li>Maks {{ $p->max_outlets }} outlet · {{ $p->max_users }} user</li>
<li>{{ $p->max_transactions_monthly ? number_format($p->max_transactions_monthly).' transaksi/bln' : 'Transaksi tanpa batas plan' }} · {{ $p->max_storage_mb !== null ? number_format($p->max_storage_mb).' MB' : 'Storage tanpa batas' }}</li>
<li>POS, inventory, purchasing, CRM, loyalty, laporan, CMS, API Flutter</li>
</ul>
</div>
@endforeach
</div>
<h2>Daftarkan perusahaan Anda</h2>
<p class="mut">Slug menjadi subdomain Anda (<code>slug</code>.{{ config('saas.central_domain') }}). Huruf kecil/angka/underscore, 3–32 karakter.</p>
<form method="POST" action="/daftar">@csrf
<label>Nama perusahaan</label><input name="company_name" required value="{{ old('company_name') }}">
@if($errors->has('company_name'))<p style="color:#b00">{{ $errors->first('company_name') }}</p>@endif
<label>Slug tenant</label><input name="slug" required value="{{ old('slug') }}" pattern="[a-z0-9][a-z0-9_]{2,31}" title="huruf kecil/angka/underscore, 3-32 karakter">
@if($errors->has('slug'))<p style="color:#b00">{{ $errors->first('slug') }}</p>@endif
<label>Nama pemilik</label><input name="owner_name" required value="{{ old('owner_name') }}">
<label>Email pemilik</label><input type="email" name="owner_email" required value="{{ old('owner_email') }}">
<label>Password akun SaaS</label><input type="password" name="password" required minlength="8">
@if($errors->has('password'))<p style="color:#b00">{{ $errors->first('password') }}</p>@endif
<label>Kode referral reseller (opsional)</label><input name="ref" value="{{ old('ref', request('ref')) }}" placeholder="MAJU">
<label>Plan</label>
<select name="plan_slug">@foreach($plans as $p)<option value="{{ $p->slug }}" {{ old('plan_slug')===$p->slug?'selected':'' }}>{{ $p->name }} — Rp{{ number_format($p->price_monthly) }}/bln (trial {{ $p->trial_days }} hari)</option>@endforeach</select>
@if($errors->has('plan_slug'))<p style="color:#b00">{{ $errors->first('plan_slug') }}</p>@endif
<button class="btn" type="submit">Daftar &amp; buat tenant</button>
</form>
<p class="mut" style="margin-top:12px">Setelah daftar: verifikasi email → tenant diprovisioning otomatis → akun owner tenant dikirim via email. Langganan trial aktif otomatis; bila trial/grace habis, akses ditahan (402) tanpa hapus data.</p>
</div>
@endsection
