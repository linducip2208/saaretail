@extends('app.layout')
@section('title', ($page->exists ? 'Ubah' : 'Baru') . ' Halaman')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('website.pages') }}">Halaman</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $page->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $page->exists ? 'Ubah halaman' : 'Halaman baru' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $page->exists ? route('website.pages.update', $page) : route('website.pages.store') }}">
            @csrf @if($page->exists) @method('PUT') @endif
            <div class="row">
                <div class="col-md-8 mb-3">
                    <label class="form-label">Judul *</label>
                    <input name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $page->title) }}" maxlength="255" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Alamat URL (kosongkan = otomatis)</label>
                    <input name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $page->slug) }}" maxlength="255">
                    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Ringkasan</label>
                <textarea name="excerpt" rows="2" maxlength="500" class="form-control">{{ old('excerpt', $page->excerpt) }}</textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Konten *</label>
                @include('app.partials.rte', ['name' => 'content', 'value' => old('content', $page->content), 'rows' => 12])
                <div class="form-text">Skrip berbahaya otomatis dibuang saat simpan.</div>
                @error('content')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Status *</label>
                    <select name="status" class="form-select">
                        @foreach(['draft' => 'Draft', 'published' => 'Published'] as $val => $lbl)
                        <option value="{{ $val }}" {{ old('status', $page->status ?? 'draft') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Terbit pada</label>
                    <input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at', $page->published_at?->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Urutan</label>
                    <input type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $page->sort_order ?? 0) }}">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">SEO title</label>
                <input name="seo_title" class="form-control" value="{{ old('seo_title', $page->seo_title) }}" maxlength="255">
            </div>
            <div class="mb-3">
                <label class="form-label">SEO description</label>
                <textarea name="seo_description" rows="2" maxlength="300" class="form-control">{{ old('seo_description', $page->seo_description) }}</textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">OG image (path media)</label>
                <input name="og_image" class="form-control" value="{{ old('og_image', $page->og_image) }}" maxlength="255" placeholder="cms/umum/promo.jpg">
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan halaman</button>
            <a href="{{ route('website.pages') }}" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>
@endsection
