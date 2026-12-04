@extends('app.layout')
@section('title', ($consignment->exists ? 'Ubah' : 'Buat') . ' Konsinyasi')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/consignments">Konsinyasi</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $consignment->exists ? $consignment->consignment_number : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $consignment->exists ? 'Ubah konsinyasi' : 'Buat konsinyasi' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $consignment->exists ? route('supply.consignments.update', $consignment) : route('supply.consignments.store') }}">
        @csrf @if($consignment->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Supplier *</label>
                <select name="supplier_id" class="form-select" required>
                    @foreach($suppliers as $s)
                    <option value="{{ $s->id }}" {{ (string) old('supplier_id', $consignment->supplier_id ?? '') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Produk *</label>
                <select name="product_id" class="form-select" required>
                    @foreach($products as $p)
                    <option value="{{ $p->id }}" {{ (string) old('product_id', $consignment->product_id ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id', $consignment->outlet_id ?? '') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Qty titip *</label>
                <input type="number" name="quantity" min="1" step="1" class="form-control" value="{{ old('quantity', $consignment->quantity) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Komisi (%)</label>
                <input type="number" name="commission_percent" min="0" max="100" step="0.01" class="form-control" value="{{ old('commission_percent', $consignment->commission_percent) }}">
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Harga jual (Rp) *</label>
                <input type="number" name="unit_price" min="0" step="0.01" class="form-control" value="{{ old('unit_price', $consignment->unit_price) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Mulai *</label>
                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', ($consignment->start_date ?? now())->format('Y-m-d')) }}" required>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Catatan</label>
            <textarea name="notes" rows="2" maxlength="1000" class="form-control">{{ old('notes', $consignment->notes) }}</textarea>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/consignments" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
