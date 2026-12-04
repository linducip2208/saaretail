@extends('app.layout')
@section('title','Banner')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Website</li>
            <li class="breadcrumb-item active" aria-current="page">Banner</li>
        </ol></nav>
        <h1 class="page-title">Banner</h1>
        <p class="page-subtitle">Gambar pakai path dari Pustaka Media, mis. <code>cms/umum/promo.jpg</code>.</p>
    </div>
    <div class="page-actions"><a href="{{ route('website.banners.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Banner baru</a></div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th></th><th>Judul</th><th>Posisi</th><th>Aktif</th><th>Urutan</th><th></th></tr></thead>
            <tbody>
                @forelse($banners as $banner)
                <tr>
                    <td>@if($banner->image)<img src="{{ \Illuminate\Support\Facades\Storage::url($banner->image) }}" alt="" style="width:72px;height:44px;object-fit:cover;border-radius:8px;">@else <span class="text-muted">—</span>@endif</td>
                    <td class="fw-semibold">{{ $banner->title }}</td>
                    <td><span class="badge bg-secondary">{{ $banner->position }}</span></td>
                    <td>{!! $banner->is_active ? '<span class="badge bg-success">Ya</span>' : '<span class="badge bg-secondary">Tidak</span>' !!}</td>
                    <td class="text-muted">{{ $banner->sort_order }}</td>
                    <td class="col-actions text-end">
                        <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('website.banners.edit', $banner) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('website.banners.destroy', $banner) }}" class="d-inline" onsubmit="return confirm('Hapus banner ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6">
                    @include('app.partials.empty-cms', [
                        'icon' => 'bi-image',
                        'title' => 'Belum ada banner',
                        'body' => 'Banner adalah gambar promosi terjadwal (posisi hero/sidebar/promo/popup) dengan tombol ajakan. Tanpa banner, area promo website kosong.',
                        'steps' => [
                            'unggah dulu gambarnya di Pustaka Media, salin path-nya.',
                            'klik "Banner baru": isi judul, tempel path gambar, pilih posisi + urutan.',
                            'atur jadwal tayang + aktifkan; tombol CTA opsional (teks + link tujuan).',
                        ],
                        'createUrl' => route('website.banners.create'),
                        'createLabel' => 'Buat banner pertama',
                    ])
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
