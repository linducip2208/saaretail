@extends('saas.layout')
@section('title', 'Plan')
@section('content')
<h1>Plan langganan</h1>
<div class="card"><h2>Tambah plan</h2>
<form method="POST" action="{{ route('saas.plans.store') }}">@csrf
<div class="grid">
<div><label>Kode Paket<input name="slug" required placeholder="contoh: starter"></label></div>
<div><label>Nama<input name="name" required></label></div>
<div><label>Harga bulanan (Rp)<input type="number" name="price_monthly" value="0" required></label></div>
<div><label>Harga kuartalan (Rp)<input type="number" name="price_quarterly" value="0"></label></div>
<div><label>Harga tahunan (Rp)<input type="number" name="price_yearly" value="0" required></label></div>
<div><label>Trial (hari)<input type="number" name="trial_days" value="14" required></label></div>
<div><label>Grace period (hari)<input type="number" name="grace_days" value="7"></label></div>
<div><label>Maks outlet<input type="number" name="max_outlets" value="3" required></label></div>
<div><label>Maks pengguna<input type="number" name="max_users" value="10" required></label></div>
<div><label>Maks produk (kosong = tanpa batas)<input type="number" name="max_products" min="1"></label></div>
<div><label>Maks storage MB (kosong = tanpa batas)<input type="number" name="max_storage_mb" value="1024" min="0"></label></div>
<div><label>Maks transaksi/bulan<input type="number" name="max_transactions_monthly" min="1"></label></div>
<div><label>Kuota API/bulan (kosong = tanpa batas)<input type="number" name="api_quota_monthly" min="1"></label></div>
</div>
<button class="btn" type="submit">Tambah</button></form></div>
@foreach($plans as $p)
<div class="card"><h2>{{ $p->name }} <span class="badge {{ $p->active ? 'ok' : 'bad' }}">{{ $p->active ? 'aktif' : 'nonaktif' }}</span></h2>
<p class="mut"><code>{{ $p->slug }}</code> — Rp{{ number_format($p->price_monthly) }}/bln · Rp{{ number_format($p->price_quarterly) }}/kuartal · Rp{{ number_format($p->price_yearly) }}/thn · outlet {{ $p->max_outlets }} · user {{ $p->max_users }} · produk {{ $p->max_products ?? '∞' }} · {{ $p->max_transactions_monthly ? number_format($p->max_transactions_monthly).' trx/bln' : 'trx ∞' }} · {{ $p->max_storage_mb !== null ? number_format($p->max_storage_mb).' MB' : 'storage ∞' }} · API {{ $p->api_quota_monthly ? number_format($p->api_quota_monthly).'/bln' : '∞' }} · fitur: {{ $p->entitlements->pluck('feature_key')->join(', ') }}</p>
<form method="POST" action="{{ route('saas.plans.update', $p->getKey()) }}">@csrf @method('PATCH')
<div class="grid">
<div><label>Nama<input name="name" value="{{ $p->name }}" required></label></div>
<div><label>Harga bulanan<input type="number" name="price_monthly" value="{{ $p->price_monthly }}" min="0" required></label></div>
<div><label>Harga kuartalan<input type="number" name="price_quarterly" value="{{ $p->price_quarterly }}" min="0"></label></div>
<div><label>Harga tahunan<input type="number" name="price_yearly" value="{{ $p->price_yearly }}" min="0" required></label></div>
<div><label>Trial (hari)<input type="number" name="trial_days" value="{{ $p->trial_days }}" min="0" max="90" required></label></div>
<div><label>Grace (hari)<input type="number" name="grace_days" value="{{ $p->grace_days }}" min="0" max="90"></label></div>
<div><label>Maks outlet<input type="number" name="max_outlets" value="{{ $p->max_outlets }}" min="1" required></label></div>
<div><label>Maks pengguna<input type="number" name="max_users" value="{{ $p->max_users }}" min="1" required></label></div>
<div><label>Maks produk<input type="number" name="max_products" value="{{ $p->max_products }}" min="1"></label></div>
<div><label>Maks storage MB<input type="number" name="max_storage_mb" value="{{ $p->max_storage_mb }}" min="0"></label></div>
<div><label>Maks transaksi/bulan<input type="number" name="max_transactions_monthly" value="{{ $p->max_transactions_monthly }}" min="1"></label></div>
<div><label>Kuota API/bulan<input type="number" name="api_quota_monthly" value="{{ $p->api_quota_monthly }}" min="1"></label></div>
</div>
<label><input type="checkbox" name="active" value="1" {{ $p->active ? 'checked' : '' }} style="width:auto"> Aktif</label>
<button class="btn sec" type="submit">Simpan</button></form></div>
@endforeach
<div class="card"><h2>Add-on</h2>
<form method="POST" action="{{ route('saas.plans.addons.store') }}">@csrf
<div class="grid">
<div><label>Kode<input name="code" required placeholder="extra_outlet"></label></div>
<div><label>Nama<input name="name" required></label></div>
<div><label>Feature key<input name="feature_key" required placeholder="max_outlets"></label></div>
<div><label>Nilai tambahan (kosong = aktifkan fitur)<input name="limit_value"></label></div>
<div><label>Harga bulanan<input type="number" name="price_monthly" value="0" min="0" required></label></div>
<div><label>Harga 3 bulan<input type="number" name="price_quarterly" min="0" placeholder="default 3x bulanan"></label></div>
<div><label>Harga tahunan<input type="number" name="price_yearly" min="0" placeholder="default 12x bulanan"></label></div>
<div><label>Plan (opsional)<select name="plan_id"><option value="">semua</option>@foreach($plans as $p)<option value="{{ $p->getKey() }}">{{ $p->name }}</option>@endforeach</select></label></div>
<div><label>Produk (opsional)<select name="product_slug"><option value="">Semua produk</option>@foreach($products ?? [] as $prod)<option value="{{ $prod->slug }}">{{ $prod->name }}</option>@endforeach</select></label></div>
</div>
<label>Deskripsi<input name="description"></label>
<button class="btn" type="submit">Tambah add-on</button></form>
<table><tr><th>Kode</th><th>Nama</th><th>Feature</th><th>Nilai</th><th>Produk</th><th>Harga/bln</th><th>Status</th><th></th></tr>
@forelse($addons as $a)
<tr><td><code>{{ $a->code }}</code></td><td>{{ $a->name }}</td><td>{{ $a->feature_key }}</td><td>{{ $a->limit_value ?? 'aktifkan' }}</td><td>{{ $a->product_slug ?: 'Semua produk' }}</td><td>Rp{{ number_format($a->price_monthly) }}</td><td>{{ $a->active ? 'aktif' : 'nonaktif' }}</td>
<td style="min-width:240px">
<details><summary class="btn sec sm" style="cursor:pointer;list-style:none">Edit Add-on</summary>
<form method="POST" action="{{ route('saas.plans.addons.update', $a->getKey()) }}" style="margin-top:8px">@csrf @method('PATCH')
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(110px,1fr))">
    <div><label>Nama<input name="name" value="{{ $a->name }}" required></label></div>
    <div><label>Feature key<input name="feature_key" value="{{ $a->feature_key }}" required></label></div>
    <div><label>Nilai tambahan<input name="limit_value" value="{{ $a->limit_value }}"></label></div>
    <div><label>Harga bulanan<input type="number" name="price_monthly" value="{{ $a->price_monthly }}" min="0" required></label></div>
    <div><label>Harga 3 bulan<input type="number" name="price_quarterly" value="{{ $a->price_quarterly }}" min="0"></label></div>
    <div><label>Harga tahunan<input type="number" name="price_yearly" value="{{ $a->price_yearly }}" min="0"></label></div>
    <div><label>Plan (opsional)<select name="plan_id"><option value="">semua</option>@foreach($plans as $p)<option value="{{ $p->getKey() }}" @selected($a->plan_id === $p->getKey())>{{ $p->name }}</option>@endforeach</select></label></div>
    <div><label>Produk (opsional)<select name="product_slug"><option value="">Semua produk</option>@foreach($products ?? [] as $prod)<option value="{{ $prod->slug }}" @selected($a->product_slug === $prod->slug)>{{ $prod->name }}</option>@endforeach</select></label></div>
</div>
<label>Deskripsi<input name="description" value="{{ $a->description }}"></label>
<label style="display:inline"><input type="checkbox" name="active" value="1" style="width:auto" @checked($a->active)> aktif</label>
<button class="btn sec sm" type="submit">Simpan Add-on</button></form></details>
<form class="inline" method="POST" action="{{ route('saas.plans.addons.destroy', $a->getKey()) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form>
</td></tr>
@empty<tr><td colspan="8" class="mut">Belum ada add-on.</td></tr>@endforelse</table></div>
@endsection
