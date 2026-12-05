@extends('saas.layout')
@section('title', 'Plan')
@section('content')
<h1>Plan langganan</h1>
<div class="card"><h2>Tambah plan</h2>
<form method="POST" action="{{ route('saas.plans.store') }}">@csrf
<label>Slug</label><input name="slug" required>
<label>Nama</label><input name="name" required>
<label>Harga bulanan (Rp)</label><input type="number" name="price_monthly" value="0" required>
<label>Harga tahunan (Rp)</label><input type="number" name="price_yearly" value="0" required>
<label>Trial (hari)</label><input type="number" name="trial_days" value="14" required>
<label>Maks outlet</label><input type="number" name="max_outlets" value="3" required>
<label>Maks pengguna</label><input type="number" name="max_users" value="10" required>
<label>Maks storage (MB, kosongkan = tanpa batas)</label><input type="number" name="max_storage_mb" value="1024" min="0">
<label>Maks transaksi/bulan (kosongkan = tanpa batas)</label><input type="number" name="max_transactions_monthly" min="1">
<button class="btn" type="submit">Tambah</button></form></div>
@foreach($plans as $p)
<div class="card"><h2>{{ $p->name }} <span class="badge {{ $p->active ? 'ok' : 'bad' }}">{{ $p->active ? 'aktif' : 'nonaktif' }}</span></h2>
<p class="mut"><code>{{ $p->slug }}</code> · Rp{{ number_format($p->price_monthly) }}/bln · outlet {{ $p->max_outlets }} · user {{ $p->max_users }} · {{ $p->max_transactions_monthly ? number_format($p->max_transactions_monthly).' trx/bln' : 'trx tanpa batas' }} · {{ $p->max_storage_mb !== null ? number_format($p->max_storage_mb).' MB' : 'storage tanpa batas' }} · fitur: {{ $p->entitlements->pluck('feature_key')->join(', ') }}</p>
<form method="POST" action="{{ route('saas.plans.update', $p->getKey()) }}">@csrf @method('PATCH')
<label>Nama</label><input name="name" value="{{ $p->name }}" required>
<label>Harga bulanan (Rp)</label><input type="number" name="price_monthly" value="{{ $p->price_monthly }}" min="0" required>
<label>Harga tahunan (Rp)</label><input type="number" name="price_yearly" value="{{ $p->price_yearly }}" min="0" required>
<label>Trial (hari)</label><input type="number" name="trial_days" value="{{ $p->trial_days }}" min="0" max="90" required>
<label>Maks outlet</label><input type="number" name="max_outlets" value="{{ $p->max_outlets }}" min="1" required>
<label>Maks pengguna</label><input type="number" name="max_users" value="{{ $p->max_users }}" min="1" required>
<label>Maks storage (MB, kosongkan = tanpa batas)</label><input type="number" name="max_storage_mb" value="{{ $p->max_storage_mb }}" min="0">
<label>Maks transaksi/bulan (kosongkan = tanpa batas)</label><input type="number" name="max_transactions_monthly" value="{{ $p->max_transactions_monthly }}" min="1">
<label><input type="checkbox" name="active" value="1" {{ $p->active ? 'checked' : '' }}> Aktif</label>
<button class="btn sec" type="submit">Simpan</button></form></div>
@endforeach
@endsection
