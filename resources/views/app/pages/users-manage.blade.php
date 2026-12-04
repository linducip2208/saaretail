@extends('app.layout')
@section('title','Users & Tim')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Admin</li>
            <li class="breadcrumb-item active" aria-current="page">Users & tim</li>
        </ol></nav>
        <h1 class="page-title">Users & tim</h1>
        <p class="page-subtitle">Tambah, ubah role/outlet, aktif-nonaktif, hapus pengguna.</p>
    </div>
    <div class="page-actions"><a href="/app/team/roles" class="btn btn-light"><i class="bi bi-key"></i>Hak akses role</a></div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card table-card mb-4">
    <div class="table-toolbar">
        <form method="GET" action="{{ route('team.users') }}" class="d-flex gap-2">
            <input name="q" class="form-control" placeholder="Cari nama/email..." value="{{ request('q') }}">
            <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Outlet</th><th>Aktif</th><th></th></tr></thead>
            <tbody>
                @forelse($users as $u)
                <tr>
                    <td class="fw-semibold">{{ $u->name }}</td>
                    <td class="text-muted">{{ $u->email }}</td>
                    <td><span class="badge bg-secondary">{{ $u->role }}</span></td>
                    <td class="text-muted">{{ $u->outlets->pluck('code')->join(', ') ?: '—' }}</td>
                    <td>{!! $u->active ? '<span class="badge bg-success">Ya</span>' : '<span class="badge bg-danger">Tidak</span>' !!}</td>
                    <td class="col-actions text-end">
                        <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('team.users.edit', $u) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('team.users.toggle', $u) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-ghost btn-icon btn-sm" title="{{ $u->active ? 'Nonaktifkan' : 'Aktifkan' }}"><i class="bi bi-{{ $u->active ? 'pause-circle' : 'play-circle' }}"></i></button>
                        </form>
                        <form method="POST" action="{{ route('team.users.destroy', $u) }}" class="d-inline" onsubmit="return confirm('Hapus {{ $u->name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengguna.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">{{ $users->links() }}</div>
</div>

<div class="card">
    <div class="card-header"><div><h2 class="card-title">Tambah pengguna</h2></div></div>
    <div class="card-body">
        <form method="POST" action="{{ route('team.users.store') }}">
            @csrf
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Nama *</label>
                    <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" maxlength="255" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" maxlength="255" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Password * (min 8)</label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Role *</label>
                    <select name="role" class="form-select">
                        @foreach($roles as $r)
                        <option value="{{ $r->slug }}" {{ old('role') === $r->slug ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8 mb-3">
                    <label class="form-label">Outlet (kosongkan = ikut role)</label>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($outlets as $o)
                        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" name="outlet_ids[]" value="{{ $o->id }}" {{ in_array($o->id, old('outlet_ids', [])) ? 'checked' : '' }}>{{ $o->code }} — {{ $o->name }}</label>
                        @endforeach
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Buat pengguna</button>
        </form>
    </div>
</div>
@endsection
