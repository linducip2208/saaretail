@extends('app.layout')
@section('title','Menu Navigasi')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Website</li>
            <li class="breadcrumb-item active" aria-current="page">Menu navigasi</li>
        </ol></nav>
        <h1 class="page-title">Menu navigasi</h1>
        <p class="page-subtitle">Lokasi <code>header</code>, <code>footer</code>, atau <code>sidebar</code> — satu menu per lokasi.</p>
    </div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card table-card mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Nama</th><th>Lokasi</th><th>Item</th><th></th></tr></thead>
            <tbody>
                @forelse($menus as $menu)
                <tr>
                    <td class="fw-semibold">{{ $menu->name }}</td>
                    <td><span class="badge bg-secondary">{{ $menu->location }}</span></td>
                    <td class="text-muted">{{ $menu->items_count }}</td>
                    <td class="col-actions text-end">
                        <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('website.menus.edit', $menu) }}" title="Kelola item"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('website.menus.destroy', $menu) }}" class="d-inline" onsubmit="return confirm('Hapus menu beserta itemnya?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4">
                    @include('app.partials.empty-cms', [
                        'icon' => 'bi-menu-button',
                        'title' => 'Belum ada menu navigasi',
                        'body' => 'Menu mengatur tautan header/footer/sidebar website publik. Tanpa menu header, pengunjung hanya bisa lewat tombol statis; tanpa menu footer, halaman legal sulit ditemukan.',
                        'steps' => [
                            'buat menu dengan lokasi header (navigasi atas) dan footer (tautan bawah).',
                            'tambah item: label + URL (/halaman/..., /artikel/..., atau link luar) + urutan.',
                            'aktifkan itemnya; menu langsung tampil di website publik.',
                        ],
                        'createUrl' => '#menu-baru',
                        'createLabel' => 'Buat menu pertama',
                    ])
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="menu-baru">
    <div class="card-header"><div><h2 class="card-title">Menu baru</h2></div></div>
    <div class="card-body">
        <form method="POST" action="{{ route('website.menus.store') }}" class="row g-3">
            @csrf
            <div class="col-md-6">
                <label class="form-label">Nama</label>
                <input name="name" class="form-control" maxlength="255" required placeholder="Menu Header">
            </div>
            <div class="col-md-4">
                <label class="form-label">Lokasi</label>
                <select name="location" class="form-select">
                    <option value="header">header</option>
                    <option value="footer">footer</option>
                    <option value="sidebar">sidebar</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-plus-lg"></i> Buat</button>
            </div>
        </form>
    </div>
</div>
@endsection
