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
            <td style="min-width:280px">
                <details>
                    <summary class="btn sec sm" style="cursor:pointer;list-style:none">Edit Plan</summary>
                    <form method="POST" action="{{ route('saas.product-plans.update', $p->getKey()) }}" style="margin-top:8px">
                        @csrf @method('PATCH')
                        <input type="hidden" name="product_slug" value="{{ $p->product_slug }}">
                        <input type="hidden" name="slug" value="{{ $p->slug }}">
                        <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(120px,1fr))">
                            <div><label>Nama</label><input name="name" value="{{ $p->name }}" required></div>
                            <div><label>Harga bulanan</label><input type="number" name="price_monthly" value="{{ $p->price_monthly }}" min="0" required></div>
                            <div><label>Harga 3 bulan</label><input type="number" name="price_quarterly" value="{{ $p->price_quarterly }}" min="0"></div>
                            <div><label>Harga tahunan</label><input type="number" name="price_yearly" value="{{ $p->price_yearly }}" min="0"></div>
                            <div><label>Outlet tambahan/bln</label><input type="number" name="extra_outlet_price_monthly" value="{{ $p->extra_outlet_price_monthly }}" min="0"></div>
                            <div><label>Outlet tambahan/3bln</label><input type="number" name="extra_outlet_price_quarterly" value="{{ $p->extra_outlet_price_quarterly }}" min="0"></div>
                            <div><label>Outlet tambahan/thn</label><input type="number" name="extra_outlet_price_yearly" value="{{ $p->extra_outlet_price_yearly }}" min="0"></div>
                            <div><label>Outlet termasuk</label><input type="number" name="included_outlets" value="{{ $p->included_outlets }}" min="1" required></div>
                            <div><label>Max user/outlet</label><input type="number" name="max_users_per_outlet" value="{{ $p->max_users_per_outlet }}" min="1"></div>
                            <div><label>Max device/outlet</label><input type="number" name="max_devices_per_outlet" value="{{ $p->max_devices_per_outlet }}" min="1"></div>
                            <div><label>Max transaksi/bln</label><input type="number" name="max_transactions_monthly" value="{{ $p->max_transactions_monthly }}" min="1"></div>
                            <div><label>Storage MB</label><input type="number" name="max_storage_mb" value="{{ $p->max_storage_mb }}" min="0"></div>
                            <div><label>API quota/bln</label><input type="number" name="api_quota_monthly" value="{{ $p->api_quota_monthly }}" min="1"></div>
                            <div><label>Trial (hari)</label><input type="number" name="trial_days" value="{{ $p->trial_days }}" min="0" max="90"></div>
                            <div><label>Grace (hari)</label><input type="number" name="grace_days" value="{{ $p->grace_days }}" min="0" max="90"></div>
                            <div><label>Urutan</label><input type="number" name="sort_order" value="{{ $p->sort_order }}" min="0"></div>
                        </div>
                        <label>Deskripsi</label><textarea name="description" rows="2">{{ $p->description }}</textarea>
                        <label>Fitur (pisahkan koma)</label><input name="features" value="{{ implode(', ', $p->features ?? []) }}">
                        <label style="display:inline"><input type="checkbox" name="active" value="1" @checked($p->active)> aktif</label>
                        <button class="btn sm" type="submit">Simpan Plan</button>
                    </form>
                </details>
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
            <div><label>Kode Paket</label><input name="slug" placeholder="contoh: starter" required></div>
            <div><label>Nama</label><input name="name" placeholder="Retail Starter" required></div>
            <div><label>Harga bulanan</label><input type="number" name="price_monthly" min="0" value="99000" required></div>
            <div><label>Harga 3 bulan</label><input type="number" name="price_quarterly" min="0" placeholder="default 3x bulanan"></div>
            <div><label>Harga tahunan</label><input type="number" name="price_yearly" min="0" placeholder="default 10x bulanan"></div>
            <div><label>Harga outlet tambahan/bln</label><input type="number" name="extra_outlet_price_monthly" min="0" value="49000"></div>
            <div><label>Outlet tambahan/3bln</label><input type="number" name="extra_outlet_price_quarterly" min="0" placeholder="default 3x"></div>
            <div><label>Outlet tambahan/thn</label><input type="number" name="extra_outlet_price_yearly" min="0" placeholder="default 10x"></div>
            <div><label>Outlet termasuk</label><input type="number" name="included_outlets" min="1" value="1" required></div>
            <div><label>Max user/outlet</label><input type="number" name="max_users_per_outlet" min="1" value="3"></div>
            <div><label>Max device/outlet</label><input type="number" name="max_devices_per_outlet" min="1" value="2"></div>
            <div><label>Max transaksi/bulan</label><input type="number" name="max_transactions_monthly" min="1" value="3000"></div>
            <div><label>Storage MB</label><input type="number" name="max_storage_mb" min="0" value="1024"></div>
            <div><label>API quota/bulan</label><input type="number" name="api_quota_monthly" min="1" value="10000"></div>
            <div><label>Trial hari</label><input type="number" name="trial_days" min="0" value="14"></div>
            <div><label>Grace hari</label><input type="number" name="grace_days" min="0" value="7"></div>
            <div><label>Urutan</label><input type="number" name="sort_order" min="0" max="1000" value="0"></div>
        </div>
        <label>Deskripsi</label><textarea name="description" rows="2"></textarea>
        <label>Fitur (pisahkan koma)</label><input name="features" placeholder="kasir, laporan-dasar, multi-cabang">
        <label style="display:inline"><input type="checkbox" name="active" value="1" checked> aktif</label>
        <button class="btn" type="submit">Simpan Plan Aplikasi</button>
    </form>
</div>
@endsection
