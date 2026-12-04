@extends('app.layout')
@section('title', 'Catat Deposit')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/customer-deposits">Deposit</a></li>
            <li class="breadcrumb-item active" aria-current="page">Baru</li>
        </ol></nav>
        <h1 class="page-title">Catat deposit pelanggan</h1>
        <p class="page-subtitle">Saldo deposit pelanggan ikut terkoreksi otomatis.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('finance.deposits.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Pelanggan *</label>
                <select name="customer_id" class="form-select" required>
                    @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ (string) old('customer_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Jenis *</label>
                <select name="type" class="form-select" required>
                    <option value="topup" {{ old('type') === 'topup' ? 'selected' : '' }}>Topup (tambah saldo)</option>
                    <option value="deduct" {{ old('type') === 'deduct' ? 'selected' : '' }}>Deduct (pakai saldo)</option>
                    <option value="refund" {{ old('type') === 'refund' ? 'selected' : '' }}>Refund (kembalikan)</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nominal (Rp) *</label>
                <input type="number" name="amount" min="1" step="0.01" class="form-control" value="{{ old('amount') }}" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Referensi</label>
                <input name="reference" class="form-control" value="{{ old('reference') }}" maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label">Catatan</label>
                <input name="notes" class="form-control" value="{{ old('notes') }}" maxlength="1000">
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/customer-deposits" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
