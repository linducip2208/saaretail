@extends('app.layout')
@section('title','Pengaturan Website')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Website</li>
            <li class="breadcrumb-item active" aria-current="page">Pengaturan website</li>
        </ol></nav>
        <h1 class="page-title">Pengaturan website</h1>
        <p class="page-subtitle">CMS, SEO &amp; konten landing page.</p>
    </div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<form method="POST" action="{{ route('website.site.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="card mb-4">
        <div class="card-header"><div><h2 class="card-title">Website publik &amp; CMS</h2><p class="card-subtitle">Matikan CMS bila hanya butuh POS.</p></div></div>
        <div class="card-body">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="wsCms" name="cms_enabled" value="1" {{ old('cms_enabled', $cms_enabled) ? 'checked' : '' }}>
                <label class="form-check-label" for="wsCms">Aktifkan halaman CMS (/halaman, /artikel)</label>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><div><h2 class="card-title">Konten landing page</h2><p class="card-subtitle">Teks hero &amp; section halaman depan</p></div></div>
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label" for="wsBadge">Badge hero</label>
                <input id="wsBadge" name="landing_hero_badge" class="form-control" value="{{ old('landing_hero_badge', $landing_hero_badge) }}" maxlength="200">
            </div>
            <div class="mb-3">
                <label class="form-label" for="wsTitle">Judul hero (boleh pakai &lt;br&gt;)</label>
                <input id="wsTitle" name="landing_hero_title" class="form-control" value="{{ old('landing_hero_title', $landing_hero_title) }}" maxlength="500">
            </div>
            <div class="mb-3">
                <label class="form-label" for="wsSub">Sub-judul hero</label>
                <textarea id="wsSub" name="landing_hero_subtitle" rows="2" class="form-control" maxlength="500">{{ old('landing_hero_subtitle', $landing_hero_subtitle) }}</textarea>
            </div>
            <div class="mb-3">
                <label class="form-label" for="wsTagline">Tagline</label>
                <input id="wsTagline" name="landing_tagline" class="form-control" value="{{ old('landing_tagline', $landing_tagline) }}" maxlength="200">
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="wsHeroImg">Gambar hero (opsional, ≤5 MB)</label>
                    @if($landing_hero_image)
                    <div class="mb-2"><img src="{{ \Illuminate\Support\Facades\Storage::url($landing_hero_image) }}" alt="Hero" style="max-height:90px;border-radius:8px;"></div>
                    @endif
                    <input id="wsHeroImg" type="file" name="landing_hero_image" accept="image/*" class="form-control">
                    <div class="form-text">Kosongkan untuk mempertahankan gambar saat ini.</div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label" for="wsCta1L">Label CTA utama</label>
                    <input id="wsCta1L" name="landing_cta_primary_label" class="form-control" value="{{ old('landing_cta_primary_label', $landing_cta_primary_label) }}" maxlength="100">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label" for="wsCta1U">URL CTA utama</label>
                    <input id="wsCta1U" name="landing_cta_primary_url" class="form-control" value="{{ old('landing_cta_primary_url', $landing_cta_primary_url) }}" maxlength="255">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label" for="wsCta2L">Label CTA sekunder</label>
                    <input id="wsCta2L" name="landing_cta_secondary_label" class="form-control" value="{{ old('landing_cta_secondary_label', $landing_cta_secondary_label) }}" maxlength="100">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label" for="wsCta2U">URL CTA sekunder</label>
                    <input id="wsCta2U" name="landing_cta_secondary_url" class="form-control" value="{{ old('landing_cta_secondary_url', $landing_cta_secondary_url) }}" maxlength="255">
                </div>
            </div>
            <div class="row">
                @foreach(['landing_show_stats' => 'Statistik', 'landing_show_testimonials' => 'Testimoni', 'landing_show_press' => 'Liputan media', 'landing_show_faq' => 'FAQ', 'landing_show_pricing' => 'Harga'] as $key => $label)
                <div class="col-md-4 mb-2">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="ws_{{ $key }}" name="{{ $key }}" value="1" {{ old($key, $$key) ? 'checked' : '' }}>
                        <label class="form-check-label" for="ws_{{ $key }}">{{ $label }}</label>
                    </div>
                </div>
                @endforeach
            </div>
            <div class="row mt-2">
                @foreach(['landing_stat_1' => 'Statistik 1', 'landing_stat_2' => 'Statistik 2', 'landing_stat_3' => 'Statistik 3 (ribuan)', 'landing_stat_4' => 'Statistik 4 (%)'] as $key => $label)
                <div class="col-md-3 mb-3">
                    <label class="form-label" for="ws_{{ $key }}">{{ $label }}</label>
                    <input type="number" min="0" id="ws_{{ $key }}" name="{{ $key }}" class="form-control" value="{{ old($key, $$key) }}">
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><div><h2 class="card-title">SEO &amp; footer</h2></div></div>
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label" for="wsDesc">Deskripsi situs default</label>
                <textarea id="wsDesc" name="site_description" rows="2" maxlength="300" class="form-control">{{ old('site_description', $site_description) }}</textarea>
            </div>
            <div class="mb-3">
                <label class="form-label" for="wsOg">OG image default (path)</label>
                <input id="wsOg" name="default_og_image" class="form-control" value="{{ old('default_og_image', $default_og_image) }}" maxlength="255">
            </div>
            <div class="mb-3">
                <label class="form-label" for="wsFooter">Teks footer</label>
                <input id="wsFooter" name="footer_text" class="form-control" value="{{ old('footer_text', $footer_text) }}" maxlength="500">
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan pengaturan website</button>
        </div>
    </div>
</form>
@endsection
