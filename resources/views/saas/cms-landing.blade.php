@extends('saas.layout')
@section('title', 'Landing Page Builder')
@section('content')
<div class="top" style="margin-bottom:14px">
    <div style="flex:1">
        <h1 style="margin:0">Landing Page Builder</h1>
        <p class="mut" style="margin:3px 0 0">Semua teks landing & pilihan template dikelola dari CMS. Produk, fitur blueprint, harga, add-on, FAQ, testimonial, dan artikel tetap diambil dari sumber datanya masing-masing (live).</p>
    </div>
    <a class="btn sec" href="{{ route('saas.cms.landing.analytics') }}"><i class="bi bi-graph-up"></i> Analitik Landing</a>
    <a class="btn sec" href="{{ route('home') }}" target="_blank" rel="noopener">Lihat Landing <i class="bi bi-box-arrow-up-right"></i></a>
    <a class="btn sec" href="{{ route('saas.cms') }}">Kembali ke CMS</a>
</div>

@if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert err"><strong>Periksa isian:</strong><ul style="margin:4px 0 0;padding-left:18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<form method="POST" action="{{ route('saas.cms.landing.update') }}" id="landingForm">@csrf
<div class="card">
    <h2 style="margin-top:0">Pilih Template Landing</h2>
    <p class="mut" style="margin-top:0">Template aktif akan dipakai di <code>/</code>, <code>/produk</code>, <code>/harga</code>, dan halaman publik lain. Isi konten di bawah tetap dipakai bersama oleh semua template.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px">
        @foreach($templates as $key => $tpl)
        <label style="display:block;border:2px solid {{ old('landing_template', $template) === $key ? 'var(--pri)' : 'var(--line)' }};border-radius:12px;padding:14px;cursor:pointer;background:{{ old('landing_template', $template) === $key ? '#eff6ff' : '#fff' }}">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
                <input type="radio" name="landing_template" value="{{ $key }}" @checked(old('landing_template', $template) === $key) style="width:auto;margin:0" required>
                <strong style="font-size:14px">{{ $tpl['label'] }}</strong>
            </div>
            <span class="badge" style="display:inline-block;margin-bottom:6px">{{ $tpl['short'] }}</span>
            <p class="mut" style="margin:0;font-size:12px;line-height:1.5">{{ $tpl['description'] }}</p>
        </label>
        @endforeach
    </div>
    <p class="mut" style="margin:10px 0 0;font-size:11.5px">Tip: setelah pilih template, klik <strong>Simpan Landing</strong> lalu buka <strong>Lihat Landing</strong> untuk melihat hasilnya.</p>
</div>

@foreach($groups as $groupKey => $group)
<div class="card">
    <h2 style="margin-top:0">{{ $group['label'] }}</h2>
    <div class="grid">
        @foreach($group['fields'] as $key => $def)
        <div style="{{ $def['type'] === 'textarea' ? 'grid-column:1/-1' : '' }}">
            <label for="field-{{ $key }}">{{ $def['label'] }}</label>
            @if($def['type'] === 'textarea')
                <textarea id="field-{{ $key }}" name="{{ $key }}" rows="3" maxlength="{{ $def['max'] ?? 5000 }}" style="min-height:74px">{{ old($key, $values[$key] ?? '') }}</textarea>
            @else
                <input id="field-{{ $key }}" name="{{ $key }}" value="{{ old($key, $values[$key] ?? '') }}" maxlength="{{ $def['max'] ?? 500 }}" autocomplete="off">
            @endif
            @if(! empty($def['help']))<div class="mut" style="font-size:11px;margin-top:3px">{{ $def['help'] }}</div>@endif
        </div>
        @endforeach
    </div>
</div>
@endforeach

<div class="card" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;position:sticky;bottom:10px;z-index:5">
    <button class="btn" type="submit"><i class="bi bi-check-lg"></i> Simpan Landing</button>
    <a class="btn sec" href="{{ route('home') }}" target="_blank" rel="noopener">Pratinjau Landing</a>
    <span class="mut" style="font-size:11.5px">Kosongkan field untuk memakai teks default template. Perubahan tercatat di audit log.</span>
</div>
</form>

<form method="POST" action="{{ route('saas.cms.landing.reset') }}" onsubmit="return confirm('Kembalikan seluruh teks & template landing ke default?')">@csrf
    <div class="card" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <button class="btn danger" type="submit"><i class="bi bi-arrow-counterclockwise"></i> Reset ke Default (Mockup SAAS CORE)</button>
        <span class="mut" style="font-size:11.5px">Menghapus override teks landing dan mengembalikan template aktif ke <code>mockup</code>.</span>
    </div>
</form>
@endsection
