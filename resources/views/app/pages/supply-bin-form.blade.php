@extends('app.layout')
@section('title', ($bin->exists ? 'Ubah' : 'Tambah') . ' Lokasi Bin')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/bin-locations">Bin</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $bin->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $bin->exists ? 'Ubah lokasi bin' : 'Tambah lokasi bin' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $bin->exists ? route('supply.bins.update', $bin) : route('supply.bins.store') }}">
        @csrf @if($bin->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Kode *</label>
                <input name="code" class="form-control" value="{{ old('code', $bin->code) }}" maxlength="50" required>
            </div>
            <div class="col-md-8">
                <label class="form-label">Nama *</label>
                <input name="name" class="form-control" value="{{ old('name', $bin->name) }}" maxlength="200" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id', $bin->outlet_id ?? '') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Zona *</label>
                <select name="zone" class="form-select" required>
                    @foreach(\App\Http\Controllers\SupplyController::BIN_ZONES as $z)
                    <option value="{{ $z }}" {{ old('zone', $bin->zone) === $z ? 'selected' : '' }}>{{ $z }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="binActive" name="active" value="1" {{ old('active', $bin->active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="binActive">Aktif</label>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/bin-locations" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
