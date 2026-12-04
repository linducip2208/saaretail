@extends('app.layout')
@section('title', 'Ubah Purchase Order')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/purchase-orders">PO</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $order->po_number }}</li>
        </ol></nav>
        <h1 class="page-title">Ubah {{ $order->po_number }}</h1>
        <p class="page-subtitle">Hanya PO draft. Rincian barang dikelola saat pembuatan.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('supply.po.update', $order) }}">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Supplier *</label>
                <select name="supplier_id" class="form-select" required>
                    @foreach($suppliers as $s)
                    <option value="{{ $s->id }}" {{ (string) old('supplier_id', $order->supplier_id ?? '') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id', $order->outlet_id ?? '') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Catatan</label>
            <textarea name="notes" rows="2" maxlength="1000" class="form-control">{{ old('notes', $order->notes) }}</textarea>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/purchase-orders" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
