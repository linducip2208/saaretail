@extends('saas.layout')
@section('title', 'Plan per Aplikasi — SAAS CORE')
@section('content')
<div class="top">
    <h1>Plan per Aplikasi &amp; Cabang</h1>
    <a href="{{ route('saas.plans') }}">Plan &amp; Add-on Company</a>
</div>
@if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

<div class="card">
    <h2>Katalog Plan Aplikasi</h2>
    <p class="mut">Satu aplikasi = satu subscription produk dengan harga sendiri, termasuk outlet sesuai plan. Outlet tambahan ditagihkan sebagai branch seat.</p>
    <table>
        <thead><tr><th>Produk</th><th>Plan</th><th>Harga (bln/3bln/thn)</th><th>Outlet termasuk</th><th>Outlet tambahan/bln</th><th>Limit</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($productPlans as $p)
        <tr>
            <td><code>{{ $p->product_slug }}</code></td>
            <td><strong>{{ $p->name }}</strong><br><span class="mut">{{ $p->slug }}</span></td>
            <td class="mut">Rp{{ number_format($p->price_monthly) }} / Rp{{ number_format($p->price_quarterly) }} / Rp{{ number_format($p->price_yearly) }}</td>
            <td>{{ $p->included_outlets }}</td>
            <td>Rp{{ number_format($p->extra_outlet_price_monthly) }}</td>
            <td class="mut">user/outlet {{ $p->max_users_per_outlet ?? '∞' }} · device {{ $p->max_devices_per_outlet ?? '∞' }} · tx {{ $p->max_transactions_monthly ? number_format($p->max_transactions_monthly) : '∞' }} · storage {{ $p->max_storage_mb !== null ? $p->max_storage_mb.' MB' : '∞' }} · API {{ $p->api_quota_monthly ? number_format($p->api_quota_monthly) : '∞' }}</td>
            <td><span class="badge {{ $p->active ? 'ok' : 'muted' }}">{{ $p->active ? 'aktif' : 'nonaktif' }}</span></td>
            <td>
                <form method="POST" action="{{ route('saas.product-plans.update', $p->getKey()) }}" class="inline">
                    @csrf @method('PATCH')
                    <input type="hidden" name="product_slug" value="{{ $p->product_slug }}">
                    <input type="hidden" name="slug" value="{{ $p->slug }}">
                    <input type="hidden" name="name" value="{{ $p->name }}">
                    <input type="hidden" name="price_monthly" value="{{ $p->price_monthly }}">
                    <input type="hidden" name="extra_outlet_price_monthly" value="{{ $p->extra_outlet_price_monthly }}">
                    <input type="hidden" name="included_outlets" value="{{ $p->included_outlets }}">
                    <input type="hidden" name="trial_days" value="{{ $p->trial_days }}">
                    <input type="hidden" name="grace_days" value="{{ $p->grace_days }}">
                    <input type="hidden" name="features" value="{{ implode(', ', $p->features ?? []) }}">
                    <input type="hidden" name="active" value="{{ $p->active ? 0 : 1 }}">
                    <button class="btn sec sm" type="submit">{{ $p->active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td colspan="8" class="mut">Belum ada plan aplikasi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Tambah Plan Aplikasi</h2>
    <form method="POST" action="{{ route('saas.product-plans.store') }}">
        @csrf
        <div class="grid">
            <div><label>Aplikasi/Produk</label>
                <select name="product_slug" required>
                    @foreach($products as $prod)<option value="{{ $prod->slug }}">{{ $prod->name }} ({{ $prod->slug }})</option>@endforeach
                </select>
            </div>
            <div><label>Slug plan</label><input name="slug" placeholder="starter" required></div>
            <div><label>Nama</label><input name="name" placeholder="Retail Starter" required></div>
            <div><label>Harga bulanan</label><input type="number" name="price_monthly" min="0" value="99000" required></div>
            <div><label>Harga outlet tambahan/bulan</label><input type="number" name="extra_outlet_price_monthly" min="0" value="49000"></div>
            <div><label>Outlet termasuk</label><input type="number" name="included_outlets" min="1" value="1" required></div>
            <div><label>Max user/outlet</label><input type="number" name="max_users_per_outlet" min="1" value="3"></div>
            <div><label>Max device/outlet</label><input type="number" name="max_devices_per_outlet" min="1" value="2"></div>
            <div><label>Max transaksi/bulan</label><input type="number" name="max_transactions_monthly" min="1" value="3000"></div>
            <div><label>Storage MB</label><input type="number" name="max_storage_mb" min="0" value="1024"></div>
            <div><label>API quota/bulan</label><input type="number" name="api_quota_monthly" min="1" value="10000"></div>
            <div><label>Trial hari</label><input type="number" name="trial_days" min="0" value="14"></div>
            <div><label>Grace hari</label><input type="number" name="grace_days" min="0" value="7"></div>
        </div>
        <label>Deskripsi</label><textarea name="description" rows="2"></textarea>
        <label>Fitur (pisahkan koma)</label><input name="features" placeholder="kasir, laporan-dasar, multi-cabang">
        <button class="btn" type="submit">Simpan Plan Aplikasi</button>
    </form>
</div>
@endsection
