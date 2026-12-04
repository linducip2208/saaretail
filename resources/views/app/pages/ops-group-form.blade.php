@extends('app.layout')
@section('title', ($group->exists ? 'Ubah' : 'Tambah') . ' Grup Pelanggan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/customer-groups">Grup</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $group->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $group->exists ? 'Ubah grup pelanggan' : 'Tambah grup pelanggan' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $group->exists ? route('ops.groups.update', $group) : route('ops.groups.store') }}">
        @csrf @if($group->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nama grup *</label>
                <input name="name" class="form-control" value="{{ old('name', $group->name) }}" maxlength="255" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Diskon (%)</label>
                <input type="number" name="discount_percent" min="0" max="100" step="0.01" class="form-control" value="{{ old('discount_percent', $group->discount_percent ?? 0) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Min. belanja (Rp)</label>
                <input type="number" name="min_spent" min="0" step="0.01" class="form-control" value="{{ old('min_spent', $group->min_spent ?? 0) }}">
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Deskripsi</label>
            <textarea name="description" rows="2" maxlength="1000" class="form-control">{{ old('description', $group->description) }}</textarea>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/customer-groups" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
