@extends('app.layout')
@section('title', ($material->exists ? 'Ubah' : 'Tambah') . ' Bahan Baku')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/raw-materials">Bahan Baku</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $material->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $material->exists ? 'Ubah bahan baku' : 'Tambah bahan baku' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $material->exists ? route('supply.materials.update', $material) : route('supply.materials.store') }}">
        @csrf @if($material->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label">Nama *</label>
                <input name="name" class="form-control" value="{{ old('name', $material->name) }}" maxlength="255" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Kode *</label>
                <input name="code" class="form-control" value="{{ old('code', $material->code) }}" maxlength="50" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id', $material->outlet_id ?? '') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Satuan *</label>
                <select name="unit_id" class="form-select" required>
                    @foreach($units as $u)
                    <option value="{{ $u->id }}" {{ (string) old('unit_id', $material->unit_id ?? '') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Biaya / satuan (Rp) *</label>
                <input type="number" name="cost_per_unit" min="0" step="0.01" class="form-control" value="{{ old('cost_per_unit', $material->cost_per_unit) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Stok kini *</label>
                <input type="number" name="current_stock" min="0" step="0.01" class="form-control" value="{{ old('current_stock', $material->current_stock ?? 0) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Stok minimal</label>
                <input type="number" name="min_stock" min="0" step="0.01" class="form-control" value="{{ old('min_stock', $material->min_stock ?? 0) }}">
            </div>
        </div>
        <div class="mt-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="matActive" name="active" value="1" {{ old('active', $material->active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="matActive">Aktif</label>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/raw-materials" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
