@extends('app.layout')
@section('title', ($article->exists ? 'Ubah' : 'Baru') . ' Artikel')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('website.articles') }}">Artikel CMS</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $article->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $article->exists ? 'Ubah artikel' : 'Artikel baru' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $article->exists ? route('website.articles.update', $article) : route('website.articles.store') }}">
            @csrf @if($article->exists) @method('PUT') @endif
            <div class="row">
                <div class="col-md-8 mb-3">
                    <label class="form-label">Judul *</label>
                    <input name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $article->title) }}" maxlength="255" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Alamat URL (kosongkan = otomatis)</label>
                    <input name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $article->slug) }}" maxlength="255">
                    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Kategori</label>
                    <select name="category_id" class="form-select">
                        <option value="">— Tanpa kategori —</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string) old('category_id', $article->category_id) === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Cover (path media)</label>
                    <input name="cover" class="form-control" value="{{ old('cover', $article->cover) }}" maxlength="255" placeholder="cms/umum/cover.jpg">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Ringkasan</label>
                <textarea name="excerpt" rows="2" maxlength="500" class="form-control">{{ old('excerpt', $article->excerpt) }}</textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Konten *</label>
                @include('app.partials.rte', ['name' => 'content', 'value' => old('content', $article->content), 'rows' => 12])
                @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Status *</label>
                    <select name="status" class="form-select">
                        @foreach(['draft' => 'Draft', 'published' => 'Published'] as $val => $lbl)
                        <option value="{{ $val }}" {{ old('status', $article->status ?? 'draft') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Terbit pada</label>
                    <input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Urutan</label>
                    <input type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $article->sort_order ?? 0) }}">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">SEO title</label>
                <input name="seo_title" class="form-control" value="{{ old('seo_title', $article->seo_title) }}" maxlength="255">
            </div>
            <div class="mb-3">
                <label class="form-label">SEO description</label>
                <textarea name="seo_description" rows="2" maxlength="300" class="form-control">{{ old('seo_description', $article->seo_description) }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan artikel</button>
            <a href="{{ route('website.articles') }}" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>
@endsection
