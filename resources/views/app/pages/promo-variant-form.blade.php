@extends('app.layout')
@section('title', ($variant->exists ? 'Ubah' : 'Tambah') . ' Varian')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/product-variants">Varian</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $variant->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $variant->exists ? 'Ubah varian' : 'Tambah varian' }}</h1>
        <p class="page-subtitle">SKU dibuat otomatis bila dikosongkan.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $variant->exists ? route('promo.variants.update', $variant) : route('promo.variants.store') }}" enctype="multipart/form-data">
        @csrf @if($variant->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Produk *</label>
                <select name="product_id" class="form-select" required>
                    @foreach($products as $p)
                    <option value="{{ $p->id }}" {{ (string) old('product_id', $variant->product_id ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nama varian *</label>
                <input name="name" class="form-control" value="{{ old('name', $variant->name) }}" maxlength="255" required placeholder="cth: Merah / XL / Dus isi 12">
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">SKU (kosong = otomatis)</label>
                <input name="sku" class="form-control font-monospace" value="{{ old('sku', $variant->sku) }}" maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label">Barcode</label>
                <input name="barcode" class="form-control font-monospace" value="{{ old('barcode', $variant->barcode) }}" maxlength="100">
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Harga modal (Rp)</label>
                <input type="number" name="cost_price" min="0" step="0.01" class="form-control" value="{{ old('cost_price', $variant->cost_price) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Harga jual (Rp) *</label>
                <input type="number" name="selling_price" min="0" step="0.01" class="form-control" value="{{ old('selling_price', $variant->selling_price) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Stok kini *</label>
                <input type="number" name="current_stock" min="0" step="1" class="form-control" value="{{ old('current_stock', $variant->current_stock ?? 0) }}" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Foto varian (opsional, maks 5 MB)</label>
                <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
                @if(!empty($variant->image))
                <div class="mt-2"><img src="{{ Storage::url($variant->image) }}" alt="Foto varian" style="max-height:120px" class="img-thumbnail"></div>
                @endif
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/product-variants" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
