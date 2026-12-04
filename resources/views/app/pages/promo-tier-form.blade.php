@extends('app.layout')
@section('title', ($tier->exists ? 'Ubah' : 'Tambah') . ' Tier')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/loyalty-program">Loyalitas</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $tier->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $tier->exists ? 'Ubah tier' : 'Tambah tier' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $tier->exists ? route('promo.tiers.update', $tier) : route('promo.tiers.store') }}">
        @csrf @if($tier->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nama tier *</label>
                <input name="name" class="form-control" value="{{ old('name', $tier->name) }}" maxlength="255" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Min. belanja (Rp)</label>
                <input type="number" name="min_spent" min="0" step="0.01" class="form-control" value="{{ old('min_spent', $tier->min_spent ?? 0) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Min. order</label>
                <input type="number" name="min_orders" min="0" class="form-control" value="{{ old('min_orders', $tier->min_orders ?? 0) }}">
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Diskon (%)</label>
                <input type="number" name="discount_percent" min="0" max="100" step="0.01" class="form-control" value="{{ old('discount_percent', $tier->discount_percent ?? 0) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Pengali poin</label>
                <input type="number" name="point_multiplier" min="0" step="0.01" class="form-control" value="{{ old('point_multiplier', $tier->point_multiplier ?? 1) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Urutan</label>
                <input type="number" name="sort_order" min="0" class="form-control" value="{{ old('sort_order', $tier->sort_order ?? 0) }}">
            </div>
        </div>
        <div class="mt-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="tierActive" name="active" value="1" {{ old('active', $tier->active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="tierActive">Aktif</label>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/loyalty-program" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
