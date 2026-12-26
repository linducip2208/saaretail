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
                            <div><label>Nama<input name="name" value="{{ $p->name }}" required></label></div>
                            <div><label>Harga bulanan<input type="number" name="price_monthly" value="{{ $p->price_monthly }}" min="0" required></label></div>
                            <div><label>Harga 3 bulan<input type="number" name="price_quarterly" value="{{ $p->price_quarterly }}" min="0"></label></div>
                            <div><label>Harga tahunan<input type="number" name="price_yearly" value="{{ $p->price_yearly }}" min="0"></label></div>
                            <div><label>Outlet tambahan/bln<input type="number" name="extra_outlet_price_monthly" value="{{ $p->extra_outlet_price_monthly }}" min="0"></label></div>
                            <div><label>Outlet tambahan/3bln<input type="number" name="extra_outlet_price_quarterly" value="{{ $p->extra_outlet_price_quarterly }}" min="0"></label></div>
                            <div><label>Outlet tambahan/thn<input type="number" name="extra_outlet_price_yearly" value="{{ $p->extra_outlet_price_yearly }}" min="0"></label></div>
                            <div><label>Outlet termasuk<input type="number" name="included_outlets" value="{{ $p->included_outlets }}" min="1" required></label></div>
                            <div><label>Max user/outlet<input type="number" name="max_users_per_outlet" value="{{ $p->max_users_per_outlet }}" min="1"></label></div>
                            <div><label>Max device/outlet<input type="number" name="max_devices_per_outlet" value="{{ $p->max_devices_per_outlet }}" min="1"></label></div>
                            <div><label>Max transaksi/bln<input type="number" name="max_transactions_monthly" value="{{ $p->max_transactions_monthly }}" min="1"></label></div>
                            <div><label>Storage MB<input type="number" name="max_storage_mb" value="{{ $p->max_storage_mb }}" min="0"></label></div>
                            <div><label>API quota/bln<input type="number" name="api_quota_monthly" value="{{ $p->api_quota_monthly }}" min="1"></label></div>
                            <div><label>Harga overage/transaksi (Rp)<input type="number" name="overage_transaction_price" value="{{ $p->overage_transaction_price }}" min="0"></label></div>
                            <div><label>Spend cap overage/bln (Rp, kosong = hard block)<input type="number" name="max_overage_amount" value="{{ $p->max_overage_amount }}" min="0"></label></div>
                            <div><label>Soft limit (%)<input type="number" name="soft_limit_percent" value="{{ $p->soft_limit_percent ?? 80 }}" min="1" max="100"></label></div>
                            <div><label>Trial (hari)<input type="number" name="trial_days" value="{{ $p->trial_days }}" min="0" max="90"></label></div>
                            <div><label>Grace (hari)<input type="number" name="grace_days" value="{{ $p->grace_days }}" min="0" max="90"></label></div>
                            <div><label>Urutan<input type="number" name="sort_order" value="{{ $p->sort_order }}" min="0"></label></div>
                        </div>
                        <label>Deskripsi<textarea name="description" rows="2">{{ $p->description }}</textarea></label>
                        <label>Fitur (pisahkan koma)<input name="features" value="{{ implode(', ', $p->features ?? []) }}"></label>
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
            <div><label>Aplikasi/Produk<select name="product_slug" required>
                    @foreach($products as $prod)<option value="{{ $prod->slug }}">{{ $prod->name }} ({{ $prod->slug }})</option>@endforeach
                </select></label>
            </div>
            <div><label>Kode Paket<input name="slug" placeholder="contoh: starter" required></label></div>
            <div><label>Nama<input name="name" placeholder="Retail Starter" required></label></div>
            <div><label>Harga bulanan<input type="number" name="price_monthly" min="0" value="99000" required></label></div>
            <div><label>Harga 3 bulan<input type="number" name="price_quarterly" min="0" placeholder="default 3x bulanan"></label></div>
            <div><label>Harga tahunan<input type="number" name="price_yearly" min="0" placeholder="default 10x bulanan"></label></div>
            <div><label>Harga outlet tambahan/bln<input type="number" name="extra_outlet_price_monthly" min="0" value="49000"></label></div>
            <div><label>Outlet tambahan/3bln<input type="number" name="extra_outlet_price_quarterly" min="0" placeholder="default 3x"></label></div>
            <div><label>Outlet tambahan/thn<input type="number" name="extra_outlet_price_yearly" min="0" placeholder="default 10x"></label></div>
            <div><label>Outlet termasuk<input type="number" name="included_outlets" min="1" value="1" required></label></div>
            <div><label>Max user/outlet<input type="number" name="max_users_per_outlet" min="1" value="3"></label></div>
            <div><label>Max device/outlet<input type="number" name="max_devices_per_outlet" min="1" value="2"></label></div>
            <div><label>Max transaksi/bulan<input type="number" name="max_transactions_monthly" min="1" value="3000"></label></div>
            <div><label>Storage MB<input type="number" name="max_storage_mb" min="0" value="1024"></label></div>
            <div><label>API quota/bulan<input type="number" name="api_quota_monthly" min="1" value="10000"></label></div>
            <div><label>Harga overage/transaksi (Rp)<input type="number" name="overage_transaction_price" min="0" value="500"></label></div>
            <div><label>Spend cap overage/bln (Rp, kosong = hard block)<input type="number" name="max_overage_amount" min="0"></label></div>
            <div><label>Soft limit (%)<input type="number" name="soft_limit_percent" min="1" max="100" value="80"></label></div>
            <div><label>Trial hari<input type="number" name="trial_days" min="0" value="14"></label></div>
            <div><label>Grace hari<input type="number" name="grace_days" min="0" value="7"></label></div>
            <div><label>Urutan<input type="number" name="sort_order" min="0" max="1000" value="0"></label></div>
        </div>
        <label>Deskripsi<textarea name="description" rows="2"></textarea></label>
        <label>Fitur (pisahkan koma)<input name="features" placeholder="kasir, laporan-dasar, multi-cabang"></label>
        <label style="display:inline"><input type="checkbox" name="active" value="1" checked> aktif</label>
        <button class="btn" type="submit">Simpan Plan Aplikasi</button>
    </form>
</div>
@endsection
