@extends('app.layout')
@section('title', ($outlet->exists ? 'Ubah' : 'Tambah') . ' Toko')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/stores-list">Toko</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $outlet->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $outlet->exists ? 'Ubah toko' : 'Tambah toko' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $outlet->exists ? route('ops.outlets.update', $outlet) : route('ops.outlets.store') }}">
        @csrf @if($outlet->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label">Nama toko *</label>
                <input name="name" class="form-control" value="{{ old('name', $outlet->name) }}" maxlength="255" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Kode *</label>
                <input name="code" class="form-control" value="{{ old('code', $outlet->code) }}" maxlength="50" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Alamat</label>
                <input name="address" class="form-control" value="{{ old('address', $outlet->address) }}" maxlength="500">
            </div>
            <div class="col-md-6">
                <label class="form-label">Telepon</label>
                <input name="phone" class="form-control" value="{{ old('phone', $outlet->phone) }}" maxlength="50">
            </div>
        </div>
        <div class="mt-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="outActive" name="active" value="1" {{ old('active', $outlet->active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="outActive">Aktif</label>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/stores-list" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
