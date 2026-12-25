@extends('saas.layout')
@section('title', 'Daftar — SAAS CORE')
@section('content')
<div class="card" style="max-width:960px">
<h1>Mulai Uji Coba SAAS CORE</h1>
<p class="mut">Satu perusahaan = satu database khusus + satu user MySQL khusus (terisolasi). Setiap aplikasi yang dilanggankan mendapat database tenant terpisah. Pilihan paket dan siklus billing di bawah diteruskan ke provisioning tenant.</p>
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
<p class="mut">Alamat Toko (subdomain) menjadi alamat toko Anda (<code>toko_maju</code>.{{ config('saas.central_domain') }}). Gunakan huruf kecil, angka, atau garis bawah, 3-32 karakter.</p>
<form method="POST" action="/daftar">@csrf
<input type="hidden" name="_form_token" value="{{ \Illuminate\Support\Facades\Crypt::encryptString(now()->timestamp) }}">
<div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden" aria-hidden="true">
<label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
</div>
<label>Nama perusahaan<input name="company_name" required value="{{ old('company_name') }}"></label>
@if($errors->has('company_name'))<p style="color:#b00">{{ $errors->first('company_name') }}</p>@endif
<label>Alamat Toko (subdomain)<input name="slug" required value="{{ old('slug') }}" pattern="[a-z0-9][a-z0-9_]{2,31}" title="huruf kecil/angka/underscore, 3-32 karakter" placeholder="contoh: toko_maju"></label>
@if($errors->has('slug'))<p style="color:#b00">{{ $errors->first('slug') }}</p>@endif
<label>Nama pemilik<input name="owner_name" required value="{{ old('owner_name') }}"></label>
<label>Email pemilik<input type="email" name="owner_email" required value="{{ old('owner_email') }}"></label>
<label>Password akun SaaS<input type="password" name="password" required minlength="8"></label>
@if($errors->has('password'))<p style="color:#b00">{{ $errors->first('password') }}</p>@endif
<label>Kode referral reseller (opsional)<input name="ref" value="{{ old('ref', request('ref')) }}" placeholder="MAJU"></label>
@if(isset($products) && $products->isNotEmpty())
<label>Aplikasi pertama<select name="product_slug">
  @foreach($products as $prod)
  <option value="{{ $prod->slug }}" @selected(old('product_slug', $selectedProduct ?? '') === $prod->slug)>{{ $prod->name }}</option>
  @endforeach
</select></label>
@if($errors->has('product_slug'))<p style="color:#b00">{{ $errors->first('product_slug') }}</p>@endif
@endif
<label>Plan langganan<select name="plan_slug">@foreach($plans as $p)<option value="{{ $p->slug }}" @selected(old('plan_slug', $selectedPlan ?? '') === $p->slug)>{{ $p->name }} — Rp{{ number_format($p->price_monthly) }}/bln (trial {{ $p->trial_days }} hari)</option>@endforeach</select></label>
@if($errors->has('plan_slug'))<p style="color:#b00">{{ $errors->first('plan_slug') }}</p>@endif
<label>Siklus billing<select name="billing_cycle">
  @foreach(['monthly' => 'Bulanan', 'quarterly' => 'Kuartalan', 'yearly' => 'Tahunan'] as $cycle => $cycleLabel)
  <option value="{{ $cycle }}" @selected(old('billing_cycle', $selectedCycle ?? 'monthly') === $cycle)>{{ $cycleLabel }}</option>
  @endforeach
</select></label>
@if($errors->has('billing_cycle'))<p style="color:#b00">{{ $errors->first('billing_cycle') }}</p>@endif
<button class="btn" type="submit">Daftar &amp; buat tenant</button>
</form>
<p class="mut" style="margin-top:12px">Setelah daftar: verifikasi email → tenant diprovisioning otomatis → akun owner tenant dikirim via email. Langganan trial aktif otomatis; bila trial/grace habis, akses ditahan (402) tanpa hapus data.</p>
</div>
@endsection
