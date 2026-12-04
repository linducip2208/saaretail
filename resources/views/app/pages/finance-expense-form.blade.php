@extends('app.layout')
@section('title', ($expense->exists ? 'Ubah' : 'Tambah') . ' Biaya')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/expenses">Expenses</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $expense->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $expense->exists ? 'Ubah biaya' : 'Tambah biaya' }}</h1>
        <p class="page-subtitle">Biaya baru otomatis memposting jurnal (kas/beban).</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $expense->exists ? route('finance.expenses.update', $expense) : route('finance.expenses.store') }}">
        @csrf @if($expense->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id', $expense->outlet_id ?? '') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Kategori *</label>
                <select name="category" class="form-select" required>
                    @foreach(\App\Http\Controllers\FinanceController::EXPENSE_CATEGORIES as $c)
                    <option value="{{ $c }}" {{ old('category', $expense->category) === $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Jumlah (Rp) *</label>
                <input type="number" name="amount" min="1" step="0.01" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $expense->amount) }}" required>
                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Tanggal *</label>
                <input type="date" name="expense_date" class="form-control" value="{{ old('expense_date', ($expense->expense_date ?? now())->format('Y-m-d')) }}" required>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Keterangan *</label>
            <input name="description" class="form-control @error('description') is-invalid @enderror" value="{{ old('description', $expense->description) }}" maxlength="1000" required>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Nomor referensi</label>
                <input name="reference_number" class="form-control" value="{{ old('reference_number', $expense->reference_number) }}" maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label">Catatan</label>
                <input name="notes" class="form-control" value="{{ old('notes', $expense->notes) }}" maxlength="1000">
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/expenses" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
