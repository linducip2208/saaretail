@extends('app.layout')
@section('title', ($asset->exists ? 'Ubah' : 'Tambah') . ' Aset')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/company-assets">Aset</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $asset->exists ? $asset->asset_code : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $asset->exists ? 'Ubah aset' : 'Tambah aset' }}</h1>
        <p class="page-subtitle">Kode aset dibuat otomatis (AST-tanggal-urut).</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $asset->exists ? route('finance.assets.update', $asset) : route('finance.assets.store') }}">
        @csrf @if($asset->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label">Nama aset *</label>
                <input name="name" class="form-control" value="{{ old('name', $asset->name) }}" maxlength="255" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id', $asset->outlet_id ?? '') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Kategori *</label>
                <select name="category" class="form-select" required>
                    @foreach(['equipment' => 'Peralatan', 'furniture' => 'Furnitur', 'vehicle' => 'Kendaraan', 'building' => 'Bangunan', 'it' => 'IT'] as $v => $l)
                    <option value="{{ $v }}" {{ old('category', $asset->category) === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Tanggal beli *</label>
                <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', ($asset->purchase_date ?? now())->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Kondisi *</label>
                <select name="status" class="form-select" required>
                    @foreach(['active' => 'Aktif', 'maintenance' => 'Perawatan', 'disposed' => 'Dilepas'] as $v => $l)
                    <option value="{{ $v }}" {{ old('status', $asset->status) === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Nilai perolehan (Rp) *</label>
                <input type="number" name="purchase_value" min="0" step="0.01" class="form-control" value="{{ old('purchase_value', $asset->purchase_value) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Nilai sisa (Rp)</label>
                <input type="number" name="salvage_value" min="0" step="0.01" class="form-control" value="{{ old('salvage_value', $asset->salvage_value ?? 0) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Umur manfaat (bulan) *</label>
                <input type="number" name="useful_life_months" min="1" max="600" class="form-control" value="{{ old('useful_life_months', $asset->useful_life_months ?? 48) }}" required>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Lokasi</label>
                <input name="location" class="form-control" value="{{ old('location', $asset->location) }}" maxlength="255">
            </div>
            <div class="col-md-6">
                <label class="form-label">Dipakai oleh</label>
                <select name="assigned_to" class="form-select">
                    <option value="">— Tidak ada —</option>
                    @foreach($users as $u)
                    <option value="{{ $u->id }}" {{ (string) old('assigned_to', $asset->assigned_to ?? '') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Catatan</label>
            <textarea name="notes" rows="2" maxlength="1000" class="form-control">{{ old('notes', $asset->notes) }}</textarea>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/company-assets" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
