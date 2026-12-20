@extends('app.layout')
@section('title', ($post->exists ? 'Ubah' : 'Tulis') . ' Artikel Blog')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/blog-posts">Artikel Blog</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $post->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $post->exists ? 'Ubah artikel' : 'Tulis artikel' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $post->exists ? route('website.blog.update', $post) : route('website.blog.store') }}" enctype="multipart/form-data">
            @csrf @if($post->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Judul *</label>
                    <input name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $post->title) }}" maxlength="255" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Alamat URL (kosongkan = otomatis)</label>
                    <input name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $post->slug) }}" maxlength="255">
                    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <label class="form-label">Kategori</label>
                    <select name="category_id" class="form-select">
                        <option value="">— Tanpa kategori —</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string) old('category_id', $post->category_id ?? '') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Gambar utama</label>
                    <input type="file" name="featured_image" accept="image/*" class="form-control @error('featured_image') is-invalid @enderror">
                    @if($post->exists && $post->featured_image)
                    <div class="form-text">Saat ini: {{ $post->featured_image }} (unggah baru untuk mengganti)</div>
                    @endif
                    @error('featured_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="mt-3">
                <label class="form-label">Ringkasan</label>
                <textarea name="excerpt" rows="2" maxlength="500" class="form-control">{{ old('excerpt', $post->excerpt) }}</textarea>
            </div>
            <div class="mt-3">
                <label class="form-label">Konten *</label>
                @include('app.partials.rte', ['name' => 'content', 'value' => old('content', $post->content), 'rows' => 12])
                <div class="form-text">HTML diizinkan; skrip berbahaya otomatis dibuang saat simpan.</div>
                @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="row g-3 mt-1">
                <div class="col-md-4">
                    <label class="form-label">Terbit pada</label>
                    <input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">SEO title</label>
                    <input name="meta_title" class="form-control" value="{{ old('meta_title', $post->meta_title ?? '') }}" maxlength="255">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="bpPub" name="is_published" value="1" {{ old('is_published', $post->is_published ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label" for="bpPub">Publikasikan</label>
                    </div>
                </div>
            </div>
            <div class="mt-3">
                <label class="form-label">SEO description</label>
                <textarea name="meta_description" rows="2" maxlength="300" class="form-control">{{ old('meta_description', $post->meta_description ?? '') }}</textarea>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
                <a href="/app/blog-posts" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
