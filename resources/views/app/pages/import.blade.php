@extends('app.layout')
@section('title','Import Data')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Data</li>
            <li class="breadcrumb-item active" aria-current="page">Import</li>
        </ol></nav>
        <h1 class="page-title">Import Data (CSV)</h1>
        <p class="page-subtitle">Impor massal produk dan pelanggan dari file CSV. Baris tidak valid dan duplikat dilaporkan tanpa menghentikan proses.</p>
    </div>
</div>

@if(session('success'))<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>@endif
@if($errors->any())<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>@endif

@if($lastReport)
<div class="card mb-4">
    <div class="card-header"><div><h2 class="card-title">Hasil impor {{ $lastReport['type'] }}</h2></div></div>
    <div class="card-body">
        <p class="mb-2"><span class="badge bg-success">{{ $lastReport['imported'] }} masuk</span> <span class="badge bg-secondary">{{ $lastReport['skipped'] }} dilewati</span></p>
        @if(! empty($lastErrors))
        <p class="text-muted small mb-1">Catatan baris yang dilewati (maksimal 30):</p>
        <ul class="small mb-0">
            @foreach($lastErrors as $err)<li>{{ $err }}</li>@endforeach
        </ul>
        @endif
    </div>
</div>
@endif

<div class="row g-app">
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header"><div><h2 class="card-title">Import Produk</h2><p class="card-subtitle">Kolom: name, sku, barcode, cost_price, selling_price, current_stock, min_stock</p></div></div>
            <div class="card-body">
                <p class="small text-muted">Header boleh memakai nama Indonesia: nama, kode, harga_beli, harga_jual, stok, stok_minimum. Pemisah koma atau titik koma didukung.</p>
                <a class="btn btn-light btn-sm mb-3" href="{{ route('import.template', 'products') }}"><i class="bi bi-download"></i> Unduh template produk</a>
                <form method="POST" action="{{ route('import.products') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="importProductsFile">File CSV produk *</label>
                        <input id="importProductsFile" type="file" name="file" accept=".csv,text/csv,text/plain" class="form-control" required>
                        @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-upload"></i> Import Produk</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header"><div><h2 class="card-title">Import Pelanggan</h2><p class="card-subtitle">Kolom: name, phone, email, address</p></div></div>
            <div class="card-body">
                <p class="small text-muted">Header boleh memakai nama Indonesia: nama, telepon, email, alamat. Duplikat berdasarkan email atau nomor telepon dilewati.</p>
                <a class="btn btn-light btn-sm mb-3" href="{{ route('import.template', 'customers') }}"><i class="bi bi-download"></i> Unduh template pelanggan</a>
                <form method="POST" action="{{ route('import.customers') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="importCustomersFile">File CSV pelanggan *</label>
                        <input id="importCustomersFile" type="file" name="file" accept=".csv,text/csv,text/plain" class="form-control" required>
                        @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-upload"></i> Import Pelanggan</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
