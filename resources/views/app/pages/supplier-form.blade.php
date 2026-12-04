@extends('app.layout')
@section('title', ($supplier->exists ? 'Ubah' : 'Tambah') . ' Supplier')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/suppliers-list">Supplier</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $supplier->exists ? $supplier->name : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $supplier->exists ? 'Ubah supplier' : 'Supplier baru' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $supplier->exists ? route('tillora.store.supplier.update', $supplier) : route('tillora.store.supplier') }}">
            @csrf @if($supplier->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama *</label>
                    <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $supplier->name) }}" maxlength="255" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Narahubung</label>
                    <input name="contact_person" class="form-control" value="{{ old('contact_person', $supplier->contact_person) }}" maxlength="255">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Telepon</label>
                    <input name="phone" class="form-control" value="{{ old('phone', $supplier->phone) }}" maxlength="30">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $supplier->email) }}" maxlength="255">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <div class="form-check form-switch mt-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="supActive" name="active" value="1" {{ old('active', $supplier->active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="supActive">Aktif</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">Alamat</label>
                    <textarea name="address" rows="2" class="form-control">{{ old('address', $supplier->address) }}</textarea>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
                <a href="/app/suppliers-list" class="btn btn-light">Batal</a>
            </div>
        </form>
        @if($supplier->exists)
        <hr>
        <form method="POST" action="{{ route('tillora.store.supplier.destroy', $supplier) }}" onsubmit="return confirm('Hapus supplier ini? Batalkan bila ia punya order/hutang.')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Hapus supplier</button>
            <span class="form-text ms-2">Ditolak bila masih punya order pembelian atau hutang.</span>
        </form>
        @endif
    </div>
</div>
@endsection
