@extends('app.layout')
@section('title','Halaman CMS')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Website</li>
            <li class="breadcrumb-item active" aria-current="page">Halaman</li>
        </ol></nav>
        <h1 class="page-title">Halaman</h1>
        <p class="page-subtitle">Konten publik di <code>/halaman/&lt;alamat-url&gt;</code>.</p>
    </div>
    <div class="page-actions"><a href="{{ route('website.pages.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Halaman baru</a></div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif

<div class="card table-card">
    <div class="table-toolbar">
        <form method="GET" action="{{ route('website.pages') }}" class="d-flex gap-2">
            <input name="q" class="form-control" placeholder="Cari judul..." value="{{ request('q') }}">
            <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Judul</th><th>Alamat URL</th><th>Status</th><th>Terbit</th><th></th></tr></thead>
            <tbody>
                @forelse($pages as $page)
                <tr>
                    <td class="fw-semibold">{{ $page->title }}</td>
                    <td class="text-muted">/halaman/{{ $page->slug }}</td>
                    <td><span class="badge {{ $page->status === 'published' ? 'bg-success' : 'bg-secondary' }}">{{ $page->status }}</span></td>
                    <td class="text-muted">{{ $page->published_at?->format('d M Y') ?? '—' }}</td>
                    <td class="col-actions text-end">
                        <a class="btn btn-ghost btn-icon btn-sm" target="_blank" href="{{ route('website.pages.preview', $page) }}" title="Pratinjau (termasuk draf)"><i class="bi bi-eye"></i></a>
                        <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('website.pages.edit', $page) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('website.pages.destroy', $page) }}" class="d-inline" onsubmit="return confirm('Hapus halaman ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5">
                    @include('app.partials.empty-cms', [
                        'icon' => 'bi-file-earmark-text',
                        'title' => 'Belum ada halaman — wajar untuk instalasi baru',
                        'body' => 'Halaman dipakai untuk konten statis website publik (profil usaha, syarat & ketentuan, kebijakan privasi, FAQ, halaman promo) yang tampil di alamat /halaman/nama-halaman. Daftar ini kosong karena belum ada halaman yang dibuat di instalasi ini.',
                        'steps' => [
                            'klik "Halaman baru" dan isi judul + konten (bisa pakai toolbar editor).',
                            'simpan sebagai Draf dulu, lalu cek lewat tombol Pratinjau (mata).',
                            'ubah status ke Published + isi tanggal terbit agar tampil publik.',
                        ],
                        'createUrl' => route('website.pages.create'),
                        'createLabel' => 'Buat halaman pertama',
                    ])
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">{{ $pages->links() }}</div>
</div>
@endsection
