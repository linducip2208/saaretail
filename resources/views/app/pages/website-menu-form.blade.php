@extends('app.layout')
@section('title','Kelola Menu')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('website.menus') }}">Menu navigasi</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $menu->name }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $menu->name }} <small class="text-muted">({{ $menu->location }})</small></h1>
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
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Label</th><th>URL</th><th>Induk</th><th></th></tr></thead>
                    <tbody>
                        @forelse($menu->items as $item)
                        <tr>
                            <td class="fw-semibold">{{ $item->label }}</td>
                            <td class="text-muted">{{ $item->url }}</td>
                            <td class="text-muted">{{ $item->parent?->label ?? '—' }}</td>
                            <td class="col-actions text-end">
                                <form method="POST" action="{{ route('website.menu-items.destroy', [$menu, $item]) }}" class="d-inline" onsubmit="return confirm('Hapus item ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada item.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card mb-4">
            <div class="card-header"><div><h2 class="card-title">Tambah item</h2></div></div>
            <div class="card-body">
                <form method="POST" action="{{ route('website.menu-items.store', $menu) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Label *</label>
                        <input name="label" class="form-control" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">URL *</label>
                        <input name="url" class="form-control" maxlength="255" required placeholder="/halaman/tentang-kami">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Induk</label>
                            <select name="parent_id" class="form-select">
                                <option value="">— Tanpa induk —</option>
                                @foreach($menu->items as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Target</label>
                            <select name="target" class="form-select">
                                <option value="_self">Tab yang sama</option>
                                <option value="_blank">Tab baru</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Urutan</label>
                        <input type="number" min="0" name="sort_order" class="form-control" value="0">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Tambah item</button>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><div><h2 class="card-title">Ganti nama menu</h2></div></div>
            <div class="card-body">
                <form method="POST" action="{{ route('website.menus.update', $menu) }}" class="d-flex gap-2">
                    @csrf @method('PUT')
                    <input name="name" class="form-control" value="{{ $menu->name }}" maxlength="255" required>
                    <button class="btn btn-light" type="submit">Simpan</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
