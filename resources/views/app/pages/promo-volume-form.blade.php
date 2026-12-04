@extends('app.layout')
@section('title', ($volume->exists ? 'Ubah' : 'Tambah') . ' Harga Grosir')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/discounts">Diskon</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $volume->exists ? 'Ubah' : 'Harga grosir' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $volume->exists ? 'Ubah harga grosir' : 'Tambah harga grosir' }}</h1>
        <p class="page-subtitle">Harga khusus bila beli dalam jumlah banyak.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $volume->exists ? route('promo.volumes.update', $volume) : route('promo.volumes.store') }}">
        @csrf @if($volume->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Produk *</label>
                <select name="product_id" class="form-select" required>
                    @foreach($products as $p)
                    <option value="{{ $p->id }}" {{ (string) old('product_id', $volume->product_id ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Grup pelanggan (kosong = semua)</label>
                <select name="customer_group_id" class="form-select">
                    <option value="">— Semua —</option>
                    @foreach($groups as $g)
                    <option value="{{ $g->id }}" {{ (string) old('customer_group_id', $volume->customer_group_id ?? '') === (string) $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-3">
                <label class="form-label">Min qty *</label>
                <input type="number" name="min_qty" min="2" class="form-control" value="{{ old('min_qty', $volume->min_qty) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Maks qty</label>
                <input type="number" name="max_qty" min="1" class="form-control" value="{{ old('max_qty', $volume->max_qty) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Harga satuan (Rp)</label>
                <input type="number" name="unit_price" min="0" step="0.01" class="form-control" value="{{ old('unit_price', $volume->unit_price) }}">
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Tipe diskon</label>
                <select name="discount_type" class="form-select">
                    <option value="">— Tidak ada —</option>
                    <option value="percent" {{ old('discount_type', $volume->discount_type) === 'percent' ? 'selected' : '' }}>Persen (%)</option>
                    <option value="fixed" {{ old('discount_type', $volume->discount_type) === 'fixed' ? 'selected' : '' }}>Nominal (Rp)</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nilai diskon</label>
                <input type="number" name="discount_value" min="0" step="0.01" class="form-control" value="{{ old('discount_value', $volume->discount_value) }}">
            </div>
        </div>
        <div class="mt-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="volActive" name="active" value="1" {{ old('active', $volume->active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="volActive">Aktif</label>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/discounts" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
