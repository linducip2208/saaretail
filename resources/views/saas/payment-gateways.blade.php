@extends('saas.layout')
@section('title', 'Payment Gateway')
@section('content')
<div class="top" style="margin-bottom:14px">
    <div style="flex:1">
        <h1 style="margin:0">Payment Gateway</h1>
        <p class="mut" style="margin:3px 0 0">Gateway, kredensial, mode, channel default, dan gateway utama diatur dari sini — tidak di-hardcode di kode. Driver tersedia: {{ implode(', ', array_keys($drivers)) }} (peta di <code>config/saas.php → payment_drivers</code>).</p>
    </div>
    <a class="btn sec" href="{{ route('saas.billing') }}">Billing</a>
</div>
@if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

<div class="card">
    <h2>Tambah Payment Gateway</h2>
    <form method="POST" action="{{ route('saas.gateways.store') }}">@csrf
        <div class="grid">
            <div><label>Kode gateway (unik)<input name="code" required placeholder="tripay-utama" value="{{ old('code') }}"></label></div>
            <div><label>Driver<select name="driver" required>
                @foreach($drivers as $driver => $class)
                <option value="{{ $driver }}" @selected(old('driver') === $driver)>{{ $driverLabels[$driver] ?? $driver }}</option>
                @endforeach
            </select></label></div>
            <div><label>Nama tampilan<input name="name" required placeholder="Tripay" value="{{ old('name') }}"></label></div>
            <div><label>Mode<select name="mode"><option value="sandbox">sandbox</option><option value="production">production</option></select></label></div>
            <div><label>Base URL (opsional, override)<input name="base_url" placeholder="https://tripay.co.id/api-sandbox" value="{{ old('base_url') }}"></label></div>
            <div><label>Merchant Code (opsional)<input name="merchant_code" value="{{ old('merchant_code') }}"></label></div>
            <div><label>Default channel (opsional)<input name="default_channel" placeholder="mis. QRIS / BRIVA" value="{{ old('default_channel') }}"></label></div>
            <div><label>API Key (opsional)<input name="api_key" type="password" autocomplete="new-password"></label></div>
            <div><label>Private Key / API Secret (opsional)<input name="private_key" type="password" autocomplete="new-password"></label></div>
            <div><label>Webhook Secret (opsional)<input name="webhook_secret" type="password" autocomplete="new-password"></label></div>
        </div>
        <div class="grid" style="margin-top:10px">
            <div><label style="display:inline"><input type="checkbox" name="active" value="1" checked> aktif</label></div>
            <div><label style="display:inline"><input type="checkbox" name="is_default" value="1"> jadikan gateway default</label></div>
        </div>
        <button class="btn" type="submit">Simpan Gateway</button>
    </form>
</div>

@forelse($gateways as $g)
<div class="card">
    <h2 style="margin-top:0">{{ $g->name }} <span class="badge {{ $g->active ? 'ok' : 'bad' }}">{{ $g->active ? 'aktif' : 'nonaktif' }}</span> @if($g->is_default)<span class="badge ok">DEFAULT</span>@endif</h2>
    <p class="mut" style="margin-top:-4px">Kode: <code>{{ $g->code }}</code> · Driver: <strong>{{ $driverLabels[$g->driver] ?? $g->driver }}</strong> · Mode: {{ $g->mode }} · Channel default: {{ $g->default_channel ?: '-' }}<br>
    Callback billing: <code>{{ url('/api/v1/webhooks/saas/'.$g->code) }}</code> · Rahasia: API Key {{ $g->api_key_encrypted ? 'tersimpan' : 'kosong' }}, Private Key {{ $g->private_key_encrypted ? 'tersimpan' : 'kosong' }}, Webhook Secret {{ $g->webhook_secret_encrypted ? 'tersimpan' : 'kosong' }}</p>
    <form method="POST" action="{{ route('saas.gateways.update', $g->getKey()) }}">@csrf @method('PATCH')
        <div class="grid">
            <div><label>Kode<input name="code" value="{{ $g->code }}" required></label></div>
            <div><label>Driver<select name="driver" required>
                @foreach($drivers as $driver => $class)<option value="{{ $driver }}" @selected($g->driver === $driver)>{{ $driverLabels[$driver] ?? $driver }}</option>@endforeach
            </select></label></div>
            <div><label>Nama<input name="name" value="{{ $g->name }}" required></label></div>
            <div><label>Mode<select name="mode"><option value="sandbox" @selected($g->mode === 'sandbox')>sandbox</option><option value="production" @selected($g->mode === 'production')>production</option></select></label></div>
            <div><label>Base URL<input name="base_url" value="{{ $g->base_url }}"></label></div>
            <div><label>Merchant Code<input name="merchant_code" value="{{ $g->merchant_code }}"></label></div>
            <div><label>Default channel<input name="default_channel" value="{{ $g->default_channel }}"></label></div>
            <div><label>API Key (kosongkan = tetap)<input name="api_key" type="password" autocomplete="new-password"></label></div>
            <div><label>Private Key (kosongkan = tetap)<input name="private_key" type="password" autocomplete="new-password"></label></div>
            <div><label>Webhook Secret (kosongkan = tetap)<input name="webhook_secret" type="password" autocomplete="new-password"></label></div>
        </div>
        <div class="grid" style="margin-top:10px">
            <div><label style="display:inline"><input type="checkbox" name="active" value="1" @checked($g->active)> aktif</label></div>
            <div><label style="display:inline"><input type="checkbox" name="is_default" value="1" @checked($g->is_default)> default</label></div>
        </div>
        <button class="btn sec" type="submit">Simpan Perubahan</button>
    </form>
    <form method="POST" action="{{ route('saas.gateways.destroy', $g->getKey()) }}" style="margin-top:8px" onsubmit="return confirm('Hapus gateway {{ $g->code }}?')">@csrf @method('DELETE')
        <button class="btn danger sm" type="submit">Hapus Gateway</button>
    </form>
</div>
@empty
<div class="card"><p class="mut" style="margin:0">Belum ada payment gateway di database. Tambahkan lewat form di atas (kredensial tersimpan terenkripsi), atau gunakan fallback ENV <code>TRIPAY_*</code> untuk webhook billing.</p></div>
@endforelse
@endsection
