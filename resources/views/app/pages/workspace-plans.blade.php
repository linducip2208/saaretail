@extends('app.layout')
@section('title', 'Paket Aplikasi & Cabang')
@section('content')
<div class="card">
    <h2>Paket Aplikasi &amp; Cabang — {{ $tenant->company_name }}</h2>
    <p class="mut">Satu aplikasi = satu langganan dengan harga sendiri dan sudah termasuk outlet sesuai plan. Cabang tambahan dihitung sebagai branch seat per aplikasi. 2 aplikasi = 2 langganan aplikasi.</p>
    <p><a class="btn" href="{{ route('workspace.index') }}">Kembali ke Tenant Dashboard</a></p>
</div>

@if(session('success'))<div class="alert-strip is-success mb-3 py-2"><span class="small">{{ session('success') }}</span></div>@endif
@if(session('error'))<div class="alert-strip is-danger mb-3 py-2"><span class="small">{{ session('error') }}</span></div>@endif
@if($errors->any())<div class="alert-strip is-danger mb-3 py-2"><span class="small">{{ $errors->first() }}</span></div>@endif

<div class="card">
    <h2>Langganan Aplikasi Aktif</h2>
    @forelse($subscriptions as $sub)
    <div style="border:1px solid var(--line);border-radius:10px;padding:12px;margin-bottom:10px">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <strong>{{ $productNames[$sub['product_slug']] ?? $sub['product_slug'] }}</strong>
            <code>{{ $sub['product_slug'] }}</code>
            <span class="badge {{ in_array($sub['status'], ['active','trial'], true) ? 'ok' : 'warn' }}">{{ $sub['status'] }}</span>
            <span class="mut">{{ $sub['plan_name'] }} · {{ $sub['billing_cycle'] }} · {{ $sub['active_branches'] }} cabang ({{ $sub['included_outlets'] }} termasuk{{ $sub['extra_branches'] > 0 ? ', '.$sub['extra_branches'].' berbayar' : '' }})</span>
        </div>
        <div class="mut" style="margin:6px 0">
            @if($sub['trial_ends_at']) Trial s.d. {{ $sub['trial_ends_at'] }} · @endif
            @if($sub['current_period_ends_at']) Periode s.d. {{ $sub['current_period_ends_at'] }} · @endif
            Estimasi periode Rp{{ number_format($sub['estimated_period_total']) }}
            @if(!empty($sub['quota']['metrics']))
                · @foreach($sub['quota']['metrics'] as $m){{ $m['label'] }} {{ number_format($m['used']) }}/{{ $m['limit'] === null ? '∞' : number_format($m['limit']) }} ({{ $m['status'] }})@if(!$loop->last) · @endif @endforeach
                @if(($sub['quota']['estimated_overage_total'] ?? 0) > 0) · Estimasi overage Rp{{ number_format($sub['quota']['estimated_overage_total']) }}@endif
            @endif
        </div>
        <table>
            <thead><tr><th>Outlet</th><th>Kode</th><th>Status</th><th>Termasuk</th><th>Harga/bln</th>@if($isManager)<th>Aksi</th>@endif</tr></thead>
            <tbody>
            @forelse($sub['seats'] as $seat)
            <tr>
                <td>{{ $seat['outlet_name'] ?? 'Outlet #'.$seat['outlet_id'] }}</td>
                <td class="mut">{{ $seat['outlet_code'] ?? '-' }}</td>
                <td>{{ $seat['status'] }}</td>
                <td>{{ $seat['is_included'] ? 'ya' : 'tidak (add-on)' }}</td>
                <td class="mut">Rp{{ number_format($seat['unit_price']) }}</td>
                @if($isManager)
                <td>
                    <form class="inline" method="POST" action="{{ route('workspace.plans.branches.remove', [$sub['product_slug'], $seat['outlet_id']]) }}">
                        @csrf @method('DELETE')
                        <button class="btn sec sm" type="submit">Lepas</button>
                    </form>
                </td>
                @endif
            </tr>
            @empty
            <tr><td colspan="6" class="mut">Belum ada outlet terdaftar pada langganan ini.</td></tr>
            @endforelse
            </tbody>
        </table>
        @if($isManager)
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
            <form method="POST" action="{{ route('workspace.plans.branches.add', $sub['product_slug']) }}" style="display:flex;gap:6px;align-items:end;flex-wrap:wrap">
                @csrf
                <div><label>Outlet</label><select name="outlet_id">
                    @foreach($outlets as $o)<option value="{{ $o['id'] }}">{{ $o['name'] }} ({{ $o['code'] ?? '#' . $o['id'] }})</option>@endforeach
                </select></div>
                <button class="btn sec sm" type="submit">Tambah Cabang</button>
            </form>
            <form method="POST" action="{{ route('workspace.plans.sync', $sub['product_slug']) }}" class="inline">@csrf<button class="btn sec sm" type="submit">Sinkron Outlet</button></form>
            <form method="POST" action="{{ route('workspace.plans.cancel', $sub['product_slug']) }}" class="inline">@csrf<button class="btn danger sm" type="submit">Batalkan Langganan</button></form>
        </div>
        @endif

        @php
            $catalogForProduct = $catalog[$sub['product_slug']] ?? collect();
        @endphp
        @if($isManager && $catalogForProduct->isNotEmpty())
        <form method="POST" action="{{ route('workspace.plans.change', $sub['product_slug']) }}" class="grid-2" style="margin-top:10px">
            @csrf
            <div><label>Ganti plan aplikasi</label>
                <select name="plan_slug">
                    @foreach($catalogForProduct as $p)<option value="{{ $p->slug }}" @selected($p->slug === $sub['plan_slug'])>{{ $p->name }} — Rp{{ number_format($p->price_monthly) }}/bln ({{ $p->included_outlets }} outlet)</option>@endforeach
                </select>
            </div>
            <div><label>Siklus</label>
                <select name="billing_cycle">
                    @foreach(['monthly'=>'Bulanan','quarterly'=>'Kuartalan','yearly'=>'Tahunan'] as $k=>$v)<option value="{{ $k }}" @selected($k === $sub['billing_cycle'])>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div><button class="btn sec sm" type="submit">Simpan Ganti Plan</button></div>
        </form>
        <div style="margin-top:10px;padding-top:10px;border-top:1px dashed var(--line)">
            @if(!empty($sub['scheduled_plan']))
            <p class="mut">Terjadwal ganti ke <strong>{{ $sub['scheduled_plan']['plan_slug'] }}</strong> ({{ $sub['scheduled_plan']['billing_cycle'] }}) pada {{ $sub['scheduled_plan']['effective_at'] }}.</p>
            <form method="POST" action="{{ route('workspace.plans.schedule.cancel', $sub['product_slug']) }}" class="inline">
                @csrf @method('DELETE')
                <button class="btn sec sm" type="submit">Batalkan Jadwal</button>
            </form>
            @endif
            <form method="POST" action="{{ route('workspace.plans.schedule', $sub['product_slug']) }}" class="grid-2" style="margin-top:8px">
                @csrf
                <div><label>Jadwalkan ganti plan</label>
                    <select name="plan_slug">
                        @foreach($catalogForProduct as $p)<option value="{{ $p->slug }}">{{ $p->name }} — Rp{{ number_format($p->price_monthly) }}/bln</option>@endforeach
                    </select>
                </div>
                <div><label>Siklus</label>
                    <select name="billing_cycle"><option value="monthly">Bulanan</option><option value="quarterly">Kuartalan</option><option value="yearly">Tahunan</option></select>
                </div>
                <div><label>Efektif pada</label><input type="datetime-local" name="effective_at" required></div>
                <div><button class="btn sec sm" type="submit">Jadwalkan</button></div>
            </form>
        </div>
        @endif
    </div>
    @empty
    <p class="mut">Belum ada langganan aplikasi per-aplikasi. Gunakan katalog di bawah untuk berlangganan. POS Retail legacy tetap dapat memakai plan company.</p>
    @endforelse
</div>

<div class="card">
    <h2>Katalog Plan per Aplikasi</h2>
    @foreach($catalog as $productSlug => $plans)
    <h3 style="font-size:14px;margin:14px 0 6px">{{ $productNames[$productSlug] ?? $productSlug }} <code>{{ $productSlug }}</code></h3>
    <table>
        <thead><tr><th>Plan</th><th>Bulanan</th><th>Kuartalan</th><th>Tahunan</th><th>Outlet termasuk</th><th>Outlet tambahan/bln</th><th>Limit</th></tr></thead>
        <tbody>
        @foreach($plans as $p)
        <tr>
            <td><strong>{{ $p->name }}</strong><br><span class="mut">{{ $p->description }}</span></td>
            <td>Rp{{ number_format($p->price_monthly) }}</td>
            <td>Rp{{ number_format($p->price_quarterly) }}</td>
            <td>Rp{{ number_format($p->price_yearly) }}</td>
            <td>{{ $p->included_outlets }}</td>
            <td>Rp{{ number_format($p->extra_outlet_price_monthly) }}</td>
            <td class="mut">user/outlet {{ $p->max_users_per_outlet ?? '∞' }} · device {{ $p->max_devices_per_outlet ?? '∞' }} · tx {{ $p->max_transactions_monthly ? number_format($p->max_transactions_monthly) : '∞' }} · storage {{ $p->max_storage_mb !== null ? $p->max_storage_mb.' MB' : '∞' }} · API {{ $p->api_quota_monthly ? number_format($p->api_quota_monthly) : '∞' }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
    @endforeach
</div>

@if($isManager)
<div class="card">
    <h2>Simulasi Harga (Quote)</h2>
    <form method="GET" action="{{ route('workspace.plans') }}">
        <div class="grid">
            <div><label>Aplikasi</label>
                <select name="product_slug">
                    @foreach($webProducts as $slug)<option value="{{ $slug }}" @selected(request('product_slug') === $slug)>{{ $productNames[$slug] ?? $slug }} ({{ $slug }})</option>@endforeach
                </select>
            </div>
            <div><label>Plan</label>
                <select name="plan_slug">
                    @foreach($catalog as $slug => $plans)
                        @foreach($plans as $p)<option value="{{ $p->slug }}" @selected(request('plan_slug') === $p->slug && request('product_slug') === $slug)>{{ $productNames[$slug] ?? $slug }} — {{ $p->name }} (Rp{{ number_format($p->price_monthly) }}/bln)</option>@endforeach
                    @endforeach
                </select>
            </div>
            <div><label>Siklus</label>
                <select name="billing_cycle">
                    @foreach(['monthly'=>'Bulanan','quarterly'=>'Kuartalan','yearly'=>'Tahunan'] as $k=>$v)<option value="{{ $k }}" @selected(request('billing_cycle', 'monthly') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
        </div>
        <label>Cabang yang dipakai aplikasi (centang sesuai outlet)</label>
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:8px">
            @foreach($outlets as $o)
            <label><input type="checkbox" name="outlet_ids[]" value="{{ $o['id'] }}" @checked(in_array($o['id'], array_map('intval', (array) request('outlet_ids', [])), true))> {{ $o['name'] }} ({{ $o['code'] ?? $o['id'] }})</label>
            @endforeach
        </div>
        <button class="btn sec" type="submit">Hitung Simulasi</button>
    </form>
    @if($quote)
    <div style="margin-top:12px;border-top:1px solid var(--line);padding-top:10px">
        <strong>Hasil simulasi: {{ $quote['plan_name'] }} ({{ $quote['billing_cycle'] }})</strong>
        <table style="margin-top:6px">
            <tr><th>Item</th><th>Qty</th><th>Harga</th><th>Jumlah</th></tr>
            @foreach($quote['lines'] as $line)
            <tr><td>{{ $line['description'] }}</td><td>{{ $line['quantity'] }}</td><td>Rp{{ number_format($line['unit_price']) }}</td><td>Rp{{ number_format($line['amount']) }}</td></tr>
            @endforeach
            <tr><td colspan="3"><strong>Total bayar</strong> @if($quote['proration_credit'] > 0) <span class="mut">(kredit prorasi Rp{{ number_format($quote['proration_credit']) }})</span>@endif</td><td><strong>Rp{{ number_format($quote['total']) }}</strong></td></tr>
        </table>
        @if($quote['credit_remaining'] > 0)<p class="mut">Sisa kredit Rp{{ number_format($quote['credit_remaining']) }} akan diterbitkan sebagai credit note.</p>@endif
    </div>
    @endif
</div>

<div class="card">
    <h2>Berlangganan / Ganti Plan Aplikasi</h2>
    <form method="POST" action="{{ route('workspace.plans.subscribe') }}">
        @csrf
        <div class="grid">
            <div><label>Aplikasi</label>
                <select name="product_slug" required>
                    @foreach($webProducts as $slug)<option value="{{ $slug }}">{{ $productNames[$slug] ?? $slug }} ({{ $slug }})</option>@endforeach
                </select>
            </div>
            <div><label>Plan</label>
                <select name="plan_slug" required>
                    @foreach($catalog as $slug => $plans)
                        @foreach($plans as $p)<option value="{{ $p->slug }}">{{ $productNames[$slug] ?? $slug }} — {{ $p->name }} (Rp{{ number_format($p->price_monthly) }}/bln, {{ $p->included_outlets }} outlet)</option>@endforeach
                    @endforeach
                </select>
            </div>
            <div><label>Siklus</label>
                <select name="billing_cycle"><option value="monthly">Bulanan</option><option value="quarterly">Kuartalan</option><option value="yearly">Tahunan</option></select>
            </div>
        </div>
        <label>Outlet untuk aplikasi ini</label>
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:8px">
            @foreach($outlets as $o)
            <label><input type="checkbox" name="outlet_ids[]" value="{{ $o['id'] }}"> {{ $o['name'] }} ({{ $o['code'] ?? $o['id'] }})</label>
            @endforeach
        </div>
        <button class="btn" type="submit">Aktifkan Langganan Aplikasi</button>
    </form>
</div>
@else
<p class="mut">Hanya owner/admin/manager yang dapat mengubah langganan aplikasi.</p>
@endif
@endsection
