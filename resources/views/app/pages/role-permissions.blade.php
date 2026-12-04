@extends('app.layout')
@section('title','Hak Akses Role')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Admin</li>
            <li class="breadcrumb-item active" aria-current="page">Hak akses role</li>
        </ol></nav>
        <h1 class="page-title">Hak akses role</h1>
        <p class="page-subtitle">Centang permission untuk role <strong>{{ $selected?->name ?? '—' }}</strong>. Struktur role diatur di halaman ini.</p>
    </div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('team.roles') }}" class="d-flex gap-2 align-items-end">
            <div class="flex-grow-1">
                <label class="form-label">Role</label>
                <select name="role" class="form-select" onchange="this.form.submit()">
                    @foreach($roles as $r)
                    <option value="{{ $r->slug }}" {{ $selected && $selected->id === $r->id ? 'selected' : '' }}>{{ $r->name }} ({{ $r->permissions->count() }} hak)</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>
</div>

@if($selected)
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('team.roles.update', $selected) }}">
            @csrf @method('PUT')
            @php $has = $selected->permissions->pluck('id')->all(); @endphp
            @foreach($grouped as $group => $perms)
            <h3 class="h6 mt-3">{{ $groupLabels[$group] ?? ucfirst($group) }} <span class="text-muted">({{ $perms->count() }})</span></h3>
            <div class="d-flex flex-wrap gap-3 mb-2">
                @foreach($perms as $p)
                <label class="form-check-label small"><input type="checkbox" class="form-check-input me-1" name="permissions[]" value="{{ $p->id }}" {{ in_array($p->id, old('permissions', $has)) ? 'checked' : '' }}>{{ $p->name }}</label>
                @endforeach
            </div>
            @endforeach
            <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-check-lg"></i>Simpan hak akses</button>
        </form>
    </div>
</div>
@endif
@endsection
