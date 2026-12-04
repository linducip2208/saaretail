@extends('app.layout')
@section('title', 'Nilai Supplier')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/supplier-ratings">Rating</a></li>
            <li class="breadcrumb-item active" aria-current="page">Baru</li>
        </ol></nav>
        <h1 class="page-title">Nilai supplier</h1>
        <p class="page-subtitle">Skor 1–5 per aspek; rata-rata dihitung otomatis.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('supply.ratings.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Supplier *</label>
                <select name="supplier_id" class="form-select" required>
                    @foreach($suppliers as $s)
                    <option value="{{ $s->id }}" {{ (string) old('supplier_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Purchase order *</label>
                <select name="purchase_order_id" class="form-select" required>
                    @foreach($orders as $o)
                    <option value="{{ $o->id }}" {{ (string) old('purchase_order_id') === (string) $o->id ? 'selected' : '' }}>{{ $o->po_number }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            @foreach(['on_time' => 'Tepat waktu', 'quality' => 'Kualitas', 'price_competitiveness' => 'Harga', 'communication' => 'Komunikasi'] as $f => $l)
            <div class="col-md-3">
                <label class="form-label">{{ $l }} *</label>
                <select name="{{ $f }}" class="form-select" required>
                    @for($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}" {{ (int) old($f, 5) === $i ? 'selected' : '' }}>{{ $i }}</option>
                    @endfor
                </select>
            </div>
            @endforeach
        </div>
        <div class="mt-3">
            <label class="form-label">Catatan</label>
            <textarea name="notes" rows="2" maxlength="1000" class="form-control">{{ old('notes') }}</textarea>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/supplier-ratings" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
