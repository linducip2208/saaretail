@extends('app.layout')
@section('title','Ubah Pengguna')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('team.users') }}">Users & tim</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $user->name }}</li>
        </ol></nav>
        <h1 class="page-title">Ubah pengguna</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('team.users.update', $user) }}">
            @csrf @method('PUT')
            <input type="hidden" name="product_scopes_present" value="1">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label" for="edit-user-name">Nama *</label>
                    <input id="edit-user-name" name="name" class="form-control" value="{{ old('name', $user->name) }}" maxlength="255" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label" for="edit-user-email">Email *</label>
                    <input id="edit-user-email" type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" maxlength="255" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label" for="edit-user-password">Password baru (kosongkan = tetap)</label>
                    <input id="edit-user-password" type="password" name="password" class="form-control" minlength="8">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label" for="edit-user-role">Role *</label>
                    <select id="edit-user-role" name="role" class="form-select">
                        @foreach($roles as $r)
                        <option value="{{ $r->slug }}" {{ old('role', $user->role) === $r->slug ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Pivot hak akses ikut disinkronkan otomatis.</div>
                </div>
                <div class="col-md-8 mb-3">
                    <label class="form-label">Outlet / cabang</label>
                    <div class="d-flex flex-wrap gap-3">
                        @php $mine = old('outlet_ids', $user->outlets->pluck('id')->all()); @endphp
                        @foreach($outlets as $o)
                        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" name="outlet_ids[]" value="{{ $o->id }}" {{ in_array($o->id, (array) $mine) ? 'checked' : '' }}>{{ $o->code }} — {{ $o->name }}</label>
                        @endforeach
                    </div>
                </div>
            </div>
            @if(($products ?? collect())->isNotEmpty())
                @php
                    $currentScopes = $user->accessibleProductSlugs();
                    $selectedScopes = old('product_scopes', $currentScopes !== [] ? $currentScopes : $products->pluck('slug')->all());
                @endphp
                <div class="mb-3">
                    <label class="form-label">Aplikasi / produk yang boleh diakses <span class="text-muted">(kosongkan = semua aplikasi aktif tenant)</span></label>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($products as $p)
                        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" name="product_scopes[]" value="{{ $p->slug }}" {{ in_array($p->slug, (array) $selectedScopes) ? 'checked' : '' }}>{{ $p->name }}</label>
                        @endforeach
                    </div>
                    <div class="form-text">Batasi karyawan hanya ke aplikasi yang ditugaskan (mis. POS RestO). Owner selalu dapat mengakses semua aplikasi.</div>
                </div>
            @endif
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan pengguna</button>
            <a href="{{ route('team.users') }}" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>
@endsection
