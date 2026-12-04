@extends('app.layout')
@section('title', 'Impor Mutasi Bank')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/bank-statements">Mutasi Bank</a></li>
            <li class="breadcrumb-item active" aria-current="page">Impor</li>
        </ol></nav>
        <h1 class="page-title">Impor mutasi bank</h1>
        <p class="page-subtitle">CSV: tanggal, deskripsi, referensi, debit, kredit, saldo (baris pertama boleh header).</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('finance.bank-import.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Bank *</label>
                <input name="bank_name" class="form-control" value="{{ old('bank_name') }}" maxlength="255" required placeholder="cth: BCA">
            </div>
            <div class="col-md-4">
                <label class="form-label">No. rekening *</label>
                <input name="account_number" class="form-control" value="{{ old('account_number') }}" maxlength="100" required>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">File CSV * (maks 5 MB)</label>
            <input type="file" name="file" accept=".csv,.txt" class="form-control" required>
            <div class="form-text">Contoh baris: <code>2026-12-01,Transfer masuk,REF001,0,500000,1500000</code>. Baris duplikat (tanggal+deskripsi+nominal sama) dilewati otomatis.</div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-upload"></i>Impor</button>
            <a href="/app/bank-statements" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
