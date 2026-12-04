@extends('app.layout')
@section('title', ($coupon->exists ? 'Ubah' : 'Tambah') . ' Kupon')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/coupons">Kupon</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $coupon->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $coupon->exists ? 'Ubah kupon' : 'Tambah kupon' }}</h1>
        <p class="page-subtitle">Kode unik, sekali pakai atau berkali-kali.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $coupon->exists ? route('promo.coupons.update', $coupon) : route('promo.coupons.store') }}">
        @csrf @if($coupon->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Kode *</label>
                <input name="code" class="form-control font-monospace" value="{{ old('code', $coupon->code) }}" maxlength="50" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Tipe *</label>
                <select name="type" class="form-select" required>
                    <option value="nominal" {{ old('type', $coupon->type ?? 'nominal') === 'nominal' ? 'selected' : '' }}>Nominal (Rp)</option>
                    <option value="discount_percent" {{ old('type', $coupon->type) === 'discount_percent' ? 'selected' : '' }}>Diskon (%)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Nilai *</label>
                <input type="number" name="value" min="0" step="0.01" class="form-control" value="{{ old('value', $coupon->value) }}" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Min. belanja (Rp)</label>
                <input type="number" name="min_purchase" min="0" step="0.01" class="form-control" value="{{ old('min_purchase', $coupon->min_purchase ?? 0) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Berlaku dari *</label>
                <input type="date" name="valid_from" class="form-control" value="{{ old('valid_from', ($coupon->valid_from ?? now())->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Berlaku sampai *</label>
                <input type="date" name="valid_until" class="form-control" value="{{ old('valid_until', ($coupon->valid_until ?? now()->addMonths(3))->format('Y-m-d')) }}" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Maks. pemakaian *</label>
                <input type="number" name="max_usage" min="1" class="form-control" value="{{ old('max_usage', $coupon->max_usage ?? 1) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Pelanggan (kosong = umum)</label>
                <select name="customer_id" class="form-select">
                    <option value="">— Umum —</option>
                    @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ (string) old('customer_id', $coupon->customer_id ?? '') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Status *</label>
                <select name="status" class="form-select" required>
                    @foreach(['active' => 'Aktif', 'used' => 'Terpakai', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan'] as $v => $l)
                    <option value="{{ $v }}" {{ old('status', $coupon->status ?? 'active') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/coupons" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
