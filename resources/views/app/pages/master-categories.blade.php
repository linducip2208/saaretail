@extends('app.layout')
@section('title','Kategori')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Katalog</li>
            <li class="breadcrumb-item active" aria-current="page">Kategori</li>
        </ol></nav>
        <h1 class="page-title">Kategori produk</h1>
        <p class="page-subtitle">Kategori yang dipakai produk tidak bisa dihapus.</p>
    </div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="row g-app">
    <div class="col-xl-7">
        <div class="card table-card">
            <div class="table-toolbar">
                <form method="GET" action="{{ route('master.categories') }}" class="d-flex gap-2">
                    <input name="q" class="form-control" placeholder="Cari nama..." value="{{ request('q') }}">
                    <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Nama</th><th>Slug</th><th>Produk</th><th>Aktif</th><th></th></tr></thead>
                    <tbody>
                        @forelse($rows as $r)
                        <tr>
                            <td class="fw-semibold">{{ $r->name }}</td>
                            <td class="text-muted small">{{ $r->slug }}</td>
                            <td class="table-num">{{ $r->products_count }}</td>
                            <td>{!! $r->active ? '<span class="badge bg-success">Ya</span>' : '<span class="badge bg-secondary">Tidak</span>' !!}</td>
                            <td class="col-actions text-end">
                                <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('master.categories', ['q' => request('q'), 'edit' => $r->id]) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('master.categories.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="table-footer">{{ $rows->links() }}</div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><div><h2 class="card-title">{{ $editing ? 'Ubah kategori' : 'Kategori baru' }}</h2></div></div>
            <div class="card-body">
                <form method="POST" action="{{ $editing ? route('master.categories.update', $editing) : route('master.categories.store') }}">
                    @csrf @if($editing) @method('PUT') @endif
                    <div class="mb-3">
                        <label class="form-label">Nama *</label>
                        <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $editing?->name) }}" maxlength="255" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" rows="2" maxlength="500" class="form-control">{{ old('description', $editing?->description) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Induk (opsional)</label>
                        <select name="parent_id" class="form-select">
                            <option value="">— Tanpa induk —</option>
                            @foreach(\App\Models\Category::orderBy('name')->get() as $p)
                            @continue($editing && $p->id === $editing->id)
                            <option value="{{ $p->id }}" {{ (string) old('parent_id', $editing?->parent_id ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="catActive" name="active" value="1" {{ old('active', $editing?->active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="catActive">Aktif</label>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>{{ $editing ? 'Simpan' : 'Buat' }}</button>
                    @if($editing)<a href="{{ route('master.categories') }}" class="btn btn-light">Batal</a>@endif
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
