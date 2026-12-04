@extends('app.layout')
@section('title', ($serial->exists ? 'Ubah' : 'Daftarkan') . ' Nomor Seri')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/serial-numbers">Serial</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $serial->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $serial->exists ? 'Ubah nomor seri' : 'Daftarkan nomor seri' }}</h1>
        <p class="page-subtitle">Untuk produk berpelacakan seri/IMEI.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $serial->exists ? route('supply.serials.update', $serial) : route('supply.serials.store') }}">
        @csrf @if($serial->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Produk *</label>
                <select name="product_id" class="form-select" required>
                    @foreach($products as $p)
                    <option value="{{ $p->id }}" {{ (string) old('product_id', $serial->product_id ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Outlet</label>
                <select name="outlet_id" class="form-select">
                    <option value="">— Semua —</option>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id', $serial->outlet_id ?? '') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Nomor seri / IMEI *</label>
                <input name="serial_number" class="form-control font-monospace" value="{{ old('serial_number', $serial->serial_number) }}" maxlength="100" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status *</label>
                <select name="status" class="form-select" required>
                    @foreach(['in_stock' => 'Stok', 'sold' => 'Terjual', 'returned' => 'Retur', 'defective' => 'Rusak'] as $v => $l)
                    <option value="{{ $v }}" {{ old('status', $serial->status ?? 'in_stock') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Garansi s/d</label>
                <input type="date" name="warranty_expires_at" class="form-control" value="{{ old('warranty_expires_at', ($serial->warranty_expires_at ?? null)?->format('Y-m-d')) }}">
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Catatan</label>
            <textarea name="notes" rows="2" maxlength="1000" class="form-control">{{ old('notes', $serial->notes) }}</textarea>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/serial-numbers" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
