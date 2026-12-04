@extends('app.layout')
@section('title', ($contract->exists ? 'Ubah' : 'Tambah') . ' Kontrak Supplier')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/supplier-contracts">Kontrak</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $contract->exists ? $contract->contract_number : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $contract->exists ? 'Ubah kontrak' : 'Tambah kontrak' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $contract->exists ? route('supply.contracts.update', $contract) : route('supply.contracts.store') }}">
        @csrf @if($contract->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Supplier *</label>
                <select name="supplier_id" class="form-select" required>
                    @foreach($suppliers as $s)
                    <option value="{{ $s->id }}" {{ (string) old('supplier_id', $contract->supplier_id ?? '') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Mulai *</label>
                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', ($contract->start_date ?? now())->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Berakhir *</label>
                <input type="date" name="end_date" class="form-control" value="{{ old('end_date', ($contract->end_date ?? now()->addYear())->format('Y-m-d')) }}" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Nilai (Rp) *</label>
                <input type="number" name="value" min="0" step="0.01" class="form-control" value="{{ old('value', $contract->value) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Termin bayar *</label>
                <select name="payment_terms" class="form-select" required>
                    @foreach(['Net 30', 'COD', 'Net 15', 'Net 60'] as $t)
                    <option value="{{ $t }}" {{ old('payment_terms', $contract->payment_terms ?? 'Net 30') === $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Status *</label>
                <select name="status" class="form-select" required>
                    @foreach(['active' => 'Aktif', 'expired' => 'Kedaluwarsa', 'terminated' => 'Diputus'] as $v => $l)
                    <option value="{{ $v }}" {{ old('status', $contract->status ?? 'active') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Syarat & ketentuan</label>
            <textarea name="terms" rows="3" maxlength="2000" class="form-control">{{ old('terms', $contract->terms) }}</textarea>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/supplier-contracts" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
