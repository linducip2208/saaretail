@extends('app.layout')
@section('title', ($budget->exists ? 'Ubah' : 'Tambah') . ' Anggaran')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/budgets">Budgets</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $budget->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $budget->exists ? 'Ubah anggaran' : 'Tambah anggaran' }}</h1>
        <p class="page-subtitle">Satu periode unik per outlet + tahun + bulan.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $budget->exists ? route('finance.budgets.update', $budget) : route('finance.budgets.store') }}">
        @csrf @if($budget->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Outlet</label>
                <select name="outlet_id" class="form-select">
                    <option value="">— Semua outlet —</option>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id', $budget->outlet_id ?? '') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Tahun *</label>
                <input type="number" name="year" min="2020" max="2099" class="form-control" value="{{ old('year', $budget->year) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Bulan *</label>
                <select name="month" class="form-select" required>
                    @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ (int) old('month', $budget->month) === $m ? 'selected' : '' }}>{{ DateTime::createFromFormat('!m', $m)->format('F') }}</option>
                    @endfor
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Target pendapatan (Rp) *</label>
                <input type="number" name="revenue_target" min="0" step="0.01" class="form-control" value="{{ old('revenue_target', $budget->revenue_target) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Batas belanja (Rp) *</label>
                <input type="number" name="expense_limit" min="0" step="0.01" class="form-control" value="{{ old('expense_limit', $budget->expense_limit) }}" required>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/budgets" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
