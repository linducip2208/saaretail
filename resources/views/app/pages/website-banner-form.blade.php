@extends('app.layout')
@section('title', ($banner->exists ? 'Ubah' : 'Baru') . ' Banner')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('website.banners') }}">Banner</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $banner->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $banner->exists ? 'Ubah banner' : 'Banner baru' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $banner->exists ? route('website.banners.update', $banner) : route('website.banners.store') }}">
            @csrf @if($banner->exists) @method('PUT') @endif
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Judul *</label>
                    <input name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $banner->title) }}" maxlength="255" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Subjudul</label>
                    <input name="subtitle" class="form-control" value="{{ old('subtitle', $banner->subtitle) }}" maxlength="255">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Gambar * <small class="text-muted">(path media — pilih dari daftar atau unggah dulu di <a href="{{ route('website.media') }}" target="_blank">Pustaka Media</a>)</small></label>
                <div class="input-group">
                    <input id="bnImage" name="image" class="form-control @error('image') is-invalid @enderror" value="{{ old('image', $banner->image) }}" maxlength="255" required placeholder="cms/umum/promo.jpg" list="bnMediaList">
                    <button type="button" class="btn btn-light" id="bnPreviewBtn">Pratinjau</button>
                </div>
                <datalist id="bnMediaList">
                    @foreach(\App\Models\CmsMedia::where('mime', 'like', 'image/%')->orderByDesc('id')->limit(100)->get(['path']) as $m)
                    <option value="{{ $m->path }}">
                    @endforeach
                </datalist>
                <div class="mt-2"><img id="bnPreview" src="{{ old('image', $banner->image) ? \Illuminate\Support\Facades\Storage::url(old('image', $banner->image)) : '' }}" alt="" style="max-height:120px;border-radius:8px;{{ old('image', $banner->image) ? '' : 'display:none;' }}"></div>
                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Teks tombol CTA (opsional)</label>
                    <input name="cta_text" class="form-control" value="{{ old('cta_text', $banner->cta_text) }}" maxlength="100" placeholder="Lihat Promo">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">URL tujuan (opsional)</label>
                    <input name="link_url" type="url" class="form-control @error('link_url') is-invalid @enderror" value="{{ old('link_url', $banner->link_url) }}" maxlength="255">
                    @error('link_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Posisi *</label>
                    <select name="position" class="form-select">
                        @foreach(['hero' => 'Hero', 'sidebar' => 'Sidebar', 'promo' => 'Promo', 'popup' => 'Popup'] as $val => $lbl)
                        <option value="{{ $val }}" {{ old('position', $banner->position ?? 'hero') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Urutan</label>
                    <input type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $banner->sort_order ?? 0) }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Mulai tayang</label>
                    <input type="datetime-local" name="starts_at" class="form-control" value="{{ old('starts_at', $banner->starts_at?->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Selesai tayang</label>
                    <input type="datetime-local" name="ends_at" class="form-control" value="{{ old('ends_at', $banner->ends_at?->format('Y-m-d\TH:i')) }}">
                </div>
            </div>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="bnActive" name="is_active" value="1" {{ old('is_active', $banner->is_active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="bnActive">Aktif</label>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan banner</button>
            <a href="{{ route('website.banners') }}" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function(){
  var input = document.getElementById('bnImage'), img = document.getElementById('bnPreview');
  function sync(){
    var v = (input.value || '').trim();
    if (!v) { img.style.display = 'none'; img.removeAttribute('src'); return; }
    var base = {{ Js::from(asset('storage') . '/') }};
    img.src = v.match(/^https?:\/\//) ? v : base + v.replace(/^\/+/, '');
    img.style.display = '';
  }
  document.getElementById('bnPreviewBtn').addEventListener('click', sync);
  input.addEventListener('change', sync);
})();
</script>
@endpush
