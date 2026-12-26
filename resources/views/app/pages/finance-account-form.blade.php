@extends('app.layout')
@section('title', ($account->exists ? 'Ubah' : 'Tambah') . ' Akun')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/accounts">Accounts</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $account->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $account->exists ? 'Ubah akun' : 'Tambah akun' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app">
    <div class="col-lg-8">
        <div class="card"><div class="card-body">
            <form method="POST" action="{{ $account->exists ? route('finance.accounts.update', $account) : route('finance.accounts.store') }}">
                @csrf @if($account->exists) @method('PUT') @endif
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Kode *</label>
                        <input name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $account->code) }}" maxlength="20" required>
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Nama *</label>
                        <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $account->name) }}" maxlength="255" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <label class="form-label">Tipe *</label>
                        <select name="type" id="accType" class="form-select">
                            @foreach(['asset' => 'Aset', 'liability' => 'Kewajiban', 'equity' => 'Ekuitas', 'revenue' => 'Pendapatan', 'expense' => 'Beban', 'cogs' => 'HPP'] as $v => $l)
                            <option value="{{ $v }}" {{ old('type', $account->type) === $v ? 'selected' : '' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Saldo normal *</label>
                        <select name="normal_balance" id="accNormal" class="form-select">
                            <option value="debit" {{ old('normal_balance', $account->normal_balance) === 'debit' ? 'selected' : '' }}>Debit</option>
                            <option value="credit" {{ old('normal_balance', $account->normal_balance) === 'credit' ? 'selected' : '' }}>Kredit</option>
                        </select>
                        <div class="form-text">Otomatis mengikuti tipe; bisa diubah manual.</div>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label">Akun induk</label>
                    <select name="parent_id" class="form-select">
                        <option value="">— Tanpa induk —</option>
                        @foreach($parents as $p)
                        <option value="{{ $p->id }}" {{ (string) old('parent_id', $account->parent_id ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->code }} · {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mt-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" rows="2" maxlength="1000" class="form-control">{{ old('description', $account->description) }}</textarea>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="accActive" name="active" value="1" {{ old('active', $account->active ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="accActive">Aktif</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="accLock" name="is_locked" value="1" {{ old('is_locked', $account->is_locked ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label" for="accLock">Kunci (akun sistem — tidak bisa dihapus)</label>
                        </div>
                    </div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
                    <a href="/app/accounts" class="btn btn-light">Batal</a>
                </div>
            </form>
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function(){
  var map = {asset:'debit', liability:'credit', equity:'credit', revenue:'credit', expense:'debit', cogs:'debit'};
  var t = document.getElementById('accType'), n = document.getElementById('accNormal');
  if (t && n) t.addEventListener('change', function(){ n.value = map[t.value] || 'debit'; });
})();
</script>
@endpush
