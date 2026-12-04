@extends('app.layout')
@section('title','Identitas Brand')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Website</li>
            <li class="breadcrumb-item active" aria-current="page">Identitas brand</li>
        </ol></nav>
        <h1 class="page-title">Identitas brand</h1>
        <p class="page-subtitle">Satu brand untuk seluruh instalasi — semua outlet ikut.</p>
    </div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

@if(count($missing) > 0)
<div class="alert-strip is-warning mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small"><strong>Checklist buyer:</strong> {{ implode(' ', $missing) }}</span></div>
@endif

<div class="row g-app">
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header"><div><h2 class="card-title">Aktif saat ini</h2><p class="card-subtitle">Terbaca dari database</p></div></div>
            <div class="card-body">
                @if($brand['logo_url'])
                <div class="mb-3"><img src="{{ $brand['logo_url'] }}" alt="Logo" style="max-height:56px;"></div>
                @endif
                <ul class="legend-list">
                    <li><span><i class="legend-dot" style="background: var(--app-primary);"></i>Nama bisnis</span><strong>{{ $brand['business_name'] }}</strong></li>
                    <li><span><i class="legend-dot" style="background: #06B6D4;"></i>Badan hukum</span><strong>{{ $brand['legal_name'] ?: '—' }}</strong></li>
                    <li><span><i class="legend-dot" style="background: {{ $brand['primary_color'] }};"></i>Warna primer</span><strong>{{ $brand['primary_color'] }}</strong></li>
                    <li><span><i class="legend-dot" style="background: {{ $brand['secondary_color'] }};"></i>Warna sekunder</span><strong>{{ $brand['secondary_color'] }}</strong></li>
                    <li><span><i class="legend-dot" style="background: {{ $brand['accent_color'] }};"></i>Aksen</span><strong>{{ $brand['accent_color'] }}</strong></li>
                    <li><span><i class="legend-dot" style="background: #10B981;"></i>Email</span><strong>{{ $brand['contact_email'] }}</strong></li>
                    <li><span><i class="legend-dot" style="background: #F59E0B;"></i>WhatsApp</span><strong>{{ $brand['whatsapp'] }}</strong></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header"><div><h2 class="card-title">Ubah identitas</h2><p class="card-subtitle">Disimpan sebagai brand global</p></div></div>
            <div class="card-body">
                <form method="POST" action="{{ route('website.brand.update') }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="wbName">Nama bisnis *</label>
                            <input id="wbName" name="business_name" class="form-control @error('business_name') is-invalid @enderror" value="{{ old('business_name', $brand['business_name']) }}" maxlength="255" required>
                            @error('business_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="wbLegal">Badan hukum</label>
                            <input id="wbLegal" name="legal_name" class="form-control" value="{{ old('legal_name', $brand['legal_name']) }}" maxlength="255">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="wbPrimary">Primer</label>
                            <div class="d-flex gap-2">
                                <input type="color" id="wbPrimaryC" value="{{ old('primary_color', $brand['primary_color']) }}" class="form-control form-control-color" oninput="document.getElementById('wbPrimary').value=this.value">
                                <input id="wbPrimary" name="primary_color" class="form-control @error('primary_color') is-invalid @enderror" value="{{ old('primary_color', $brand['primary_color']) }}" maxlength="7" required>
                            </div>
                            @error('primary_color')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="wbSecondary">Sekunder</label>
                            <div class="d-flex gap-2">
                                <input type="color" id="wbSecondaryC" value="{{ old('secondary_color', $brand['secondary_color']) }}" class="form-control form-control-color" oninput="document.getElementById('wbSecondary').value=this.value">
                                <input id="wbSecondary" name="secondary_color" class="form-control @error('secondary_color') is-invalid @enderror" value="{{ old('secondary_color', $brand['secondary_color']) }}" maxlength="7" required>
                            </div>
                            @error('secondary_color')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="wbAccent">Aksen</label>
                            <div class="d-flex gap-2">
                                <input type="color" id="wbAccentC" value="{{ old('accent_color', $brand['accent_color']) }}" class="form-control form-control-color" oninput="document.getElementById('wbAccent').value=this.value">
                                <input id="wbAccent" name="accent_color" class="form-control @error('accent_color') is-invalid @enderror" value="{{ old('accent_color', $brand['accent_color']) }}" maxlength="7" required>
                            </div>
                            @error('accent_color')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="wbLogo">Logo utama</label>
                            <input id="wbLogo" type="file" name="logo" accept=".png,.jpg,.jpeg,.svg,.webp" class="form-control @error('logo') is-invalid @enderror">
                            <div class="form-hint">PNG / JPG / SVG / WebP, maks 5 MB.</div>
                            @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="wbLogo2">Logo sekunder</label>
                            <input id="wbLogo2" type="file" name="secondary_logo" accept=".png,.jpg,.jpeg,.svg,.webp" class="form-control @error('secondary_logo') is-invalid @enderror">
                            <div class="form-hint">PNG / JPG / SVG / WebP, maks 5 MB.</div>
                            @error('secondary_logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="wbFavicon">Favicon</label>
                        <input id="wbFavicon" type="file" name="favicon" accept=".png,.jpg,.jpeg,.svg,.webp,.ico" class="form-control @error('favicon') is-invalid @enderror">
                        <div class="form-hint">PNG / JPG / SVG / WebP / ICO, maks 1 MB.</div>
                        @error('favicon')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="wbEmail">Email kontak</label>
                            <input id="wbEmail" type="email" name="contact_email" class="form-control @error('contact_email') is-invalid @enderror" value="{{ old('contact_email', $brand['contact_email']) }}" maxlength="255">
                            @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="wbPhone">Telepon</label>
                            <input id="wbPhone" name="phone" class="form-control" value="{{ old('phone', $brand['phone']) }}" maxlength="50">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="wbWa">WhatsApp (angka saja)</label>
                        <input id="wbWa" name="whatsapp" class="form-control @error('whatsapp') is-invalid @enderror" value="{{ old('whatsapp', $brand['whatsapp']) }}" maxlength="30">
                        <div class="form-text">Satu sumber untuk seluruh situs.</div>
                        @error('whatsapp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="wbAddr">Alamat bisnis</label>
                        <input id="wbAddr" name="address" class="form-control" value="{{ old('address', $brand['address']) }}" maxlength="500">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="wbSocials">Media sosial (satu per baris: Label|https://...)</label>
                        @php
                            $socRaw = \App\Models\SystemSetting::where('key', 'socials')->whereNull('outlet_id')->value('value');
                            $socList = is_string($socRaw) ? (json_decode($socRaw, true) ?: []) : [];
                            $socLines = collect($socList)->map(fn ($i) => ($i['label'] ?? 'Link') . '|' . ($i['url'] ?? ''))->filter()->implode("\n");
                        @endphp
                        <textarea id="wbSocials" name="socials_text" rows="3" class="form-control">{{ old('socials_text', $socLines) }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan identitas brand</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
