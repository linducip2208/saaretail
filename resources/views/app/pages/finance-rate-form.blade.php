@extends('app.layout')
@section('title', ($rate->exists ? 'Ubah' : 'Tambah') . ' Kurs')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/exchange-rates">Exchange rates</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $rate->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $rate->exists ? 'Ubah kurs' : 'Tambah kurs' }}</h1>
        <p class="page-subtitle">Nilai tukar terhadap rupiah per tanggal berlaku.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $rate->exists ? route('finance.rates.update', $rate) : route('finance.rates.store') }}">
        @csrf @if($rate->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Mata uang *</label>
                <select name="currency" class="form-select" required>
                    @foreach(\App\Http\Controllers\FinanceController::RATE_CURRENCIES as $c)
                    <option value="{{ $c }}" {{ old('currency', $rate->currency) === $c ? 'selected' : '' }}>{{ $c }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Kurs (Rp) *</label>
                <input type="number" name="rate" min="0" step="0.0001" class="form-control @error('rate') is-invalid @enderror" value="{{ old('rate', $rate->rate) }}" required>
                @error('rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Tanggal berlaku *</label>
                <input type="date" name="effective_date" class="form-control" value="{{ old('effective_date', ($rate->effective_date ?? now())->format('Y-m-d')) }}" required>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/exchange-rates" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
