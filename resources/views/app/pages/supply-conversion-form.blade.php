@extends('app.layout')
@section('title', ($conversion->exists ? 'Ubah' : 'Tambah') . ' Konversi Satuan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/unit-conversions">Konversi</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $conversion->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $conversion->exists ? 'Ubah konversi' : 'Tambah konversi' }}</h1>
        <p class="page-subtitle">Contoh: 1 Dus = 24 Pcs.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $conversion->exists ? route('supply.conversions.update', $conversion) : route('supply.conversions.store') }}">
        @csrf @if($conversion->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Dari *</label>
                <select name="from_unit_id" class="form-select" required>
                    @foreach($units as $u)
                    <option value="{{ $u->id }}" {{ (string) old('from_unit_id', $conversion->from_unit_id ?? '') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Ke *</label>
                <select name="to_unit_id" class="form-select" required>
                    @foreach($units as $u)
                    <option value="{{ $u->id }}" {{ (string) old('to_unit_id', $conversion->to_unit_id ?? '') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Faktor (1 dari = ? ke) *</label>
                <input type="number" name="conversion_rate" min="0.0001" step="0.0001" class="form-control" value="{{ old('conversion_rate', $conversion->conversion_rate ?? 1) }}" required>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Khusus produk (kosongkan = global)</label>
            <select name="product_id" class="form-select">
                <option value="">— Semua produk —</option>
                @foreach($products as $p)
                <option value="{{ $p->id }}" {{ (string) old('product_id', $conversion->product_id ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/unit-conversions" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
