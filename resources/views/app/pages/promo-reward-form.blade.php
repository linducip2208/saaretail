@extends('app.layout')
@section('title', ($reward->exists ? 'Ubah' : 'Tambah') . ' Reward')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/loyalty-program">Loyalitas</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $reward->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $reward->exists ? 'Ubah reward' : 'Tambah reward' }}</h1>
        <p class="page-subtitle">Tukar poin pelanggan dengan diskon.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $reward->exists ? route('promo.rewards.update', $reward) : route('promo.rewards.store') }}">
        @csrf @if($reward->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nama reward *</label>
                <input name="name" class="form-control" value="{{ old('name', $reward->name) }}" maxlength="255" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Poin dibutuhkan *</label>
                <input type="number" name="points_required" min="1" class="form-control" value="{{ old('points_required', $reward->points_required) }}" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Tipe diskon *</label>
                <select name="discount_type" class="form-select" required>
                    <option value="percent" {{ old('discount_type', $reward->discount_type ?? 'percent') === 'percent' ? 'selected' : '' }}>Persen (%)</option>
                    <option value="fixed" {{ old('discount_type', $reward->discount_type) === 'fixed' ? 'selected' : '' }}>Nominal (Rp)</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nilai diskon *</label>
                <input type="number" name="discount_value" min="0" step="0.01" class="form-control" value="{{ old('discount_value', $reward->discount_value) }}" required>
            </div>
        </div>
        <div class="mt-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="rwActive" name="active" value="1" {{ old('active', $reward->active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="rwActive">Aktif</label>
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
