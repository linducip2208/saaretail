@extends('app.layout')
@section('title', ($provider->exists ? 'Ubah' : 'Tambah') . ' Provider')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/providers">Provider</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $provider->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $provider->exists ? 'Ubah provider' : 'Tambah provider' }}</h1>
        <p class="page-subtitle">Kunci API tersimpan terenkripsi; kosongkan bila tidak diganti.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $provider->exists ? route('ops.providers.update', $provider) : route('ops.providers.store') }}">
        @csrf @if($provider->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nama provider *</label>
                <input name="name" class="form-control" value="{{ old('name', $provider->name) }}" maxlength="255" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Tipe *</label>
                <select name="type" class="form-select" required>
                    @foreach(['payment' => 'Payment', 'sms' => 'SMS', 'email' => 'Email', 'storage' => 'Storage'] as $v => $l)
                    <option value="{{ $v }}" {{ old('type', $provider->type ?? 'payment') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Format API *</label>
                <select name="api_format" class="form-select" required>
                    @foreach(['rest-redirect' => 'REST Redirect', 'rest-api' => 'REST API', 'qr-static' => 'QR Static', 'tripay' => 'Tripay (Closed Payment)'] as $v => $l)
                    <option value="{{ $v }}" {{ old('api_format', $provider->api_format ?? 'rest-redirect') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Base URL *</label>
            <input name="base_url" type="url" class="form-control" value="{{ old('base_url', $provider->base_url) }}" maxlength="500" required>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">API key {{ $provider->exists ? '(kosongkan = tetap)' : '' }}</label>
                <input name="api_key" type="password" class="form-control" autocomplete="new-password">
            </div>
            <div class="col-md-4">
                <label class="form-label">API secret {{ $provider->exists ? '(kosongkan = tetap)' : '' }}</label>
                <input name="api_secret" type="password" class="form-control" autocomplete="new-password">
            </div>
            <div class="col-md-4">
                <label class="form-label">Webhook secret {{ $provider->exists ? '(kosongkan = tetap)' : '' }}</label>
                <input name="webhook_secret" type="password" class="form-control" autocomplete="new-password">
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Merchant ID</label>
                <input name="merchant_id" class="form-control" value="{{ old('merchant_id', $provider->merchant_id) }}" maxlength="255">
            </div>
            <div class="col-md-6">
                <label class="form-label">Client ID</label>
                <input name="client_id" class="form-control" value="{{ old('client_id', $provider->client_id) }}" maxlength="255">
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="provActive" name="is_active" value="1" {{ old('is_active', $provider->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="provActive">Aktif</label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="provDefault" name="is_default" value="1" {{ old('is_default', $provider->is_default ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="provDefault">Jadikan default</label>
                </div>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/providers" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection
