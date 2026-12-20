@extends('app.layout')
@section('title','Artikel CMS')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Website</li>
            <li class="breadcrumb-item active" aria-current="page">Artikel CMS</li>
        </ol></nav>
        <h1 class="page-title">Artikel CMS</h1>
        <p class="page-subtitle">Konten publik di <code>/artikel/&lt;alamat-url&gt;</code>.</p>
    </div>
    <div class="page-actions"><a href="{{ route('website.articles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Artikel baru</a></div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="row g-app">
    <div class="col-xl-8">
        <div class="card table-card">
            <div class="table-toolbar">
                <form method="GET" action="{{ route('website.articles') }}" class="d-flex gap-2">
                    <input name="q" class="form-control" placeholder="Cari judul..." value="{{ request('q') }}">
                    <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Judul</th><th>Kategori</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse($articles as $article)
                        <tr>
                            <td class="fw-semibold">{{ $article->title }}</td>
                            <td class="text-muted">{{ $article->category?->name ?? '—' }}</td>
                            <td><span class="badge {{ $article->status === 'published' ? 'bg-success' : 'bg-secondary' }}">{{ $article->status }}</span></td>
                            <td class="col-actions text-end">
                                <a class="btn btn-ghost btn-icon btn-sm" target="_blank" href="{{ route('website.articles.preview', $article) }}" title="Pratinjau (termasuk draf)"><i class="bi bi-eye"></i></a>
                                <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('website.articles.edit', $article) }}" title="Ubah"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('website.articles.destroy', $article) }}" class="d-inline" onsubmit="return confirm('Hapus artikel ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4">
                            @include('app.partials.empty-cms', [
                                'icon' => 'bi-newspaper',
                                'title' => 'Belum ada artikel',
                                'body' => 'Artikel dipakai untuk konten dinamis yang terbit berkala (berita, promo, tips) di alamat /artikel/judul-artikel dan tampil di halaman Blog.',
                                'steps' => [
                                    'klik "Artikel baru", pilih kategori, isi konten + gambar utama.',
                                    'simpan sebagai Draf, cek lewat Pratinjau.',
                                    'ubah status ke Published + isi tanggal terbit agar tampil publik.',
                                ],
                                'createUrl' => route('website.articles.create'),
                                'createLabel' => 'Tulis artikel pertama',
                            ])
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="table-footer">{{ $articles->links() }}</div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header"><div><h2 class="card-title">Kategori</h2></div></div>
            <div class="card-body">
                <ul class="legend-list mb-3">
                    @foreach($categories as $cat)
                    <li><span>{{ $cat->name }} <small class="text-muted">({{ $cat->articles_count ?? $cat->articles()->count() }})</small></span>
                        <form method="POST" action="{{ route('website.categories.destroy', $cat) }}" class="d-inline" onsubmit="return confirm('Hapus kategori ini? Artikelnya tidak ikut terhapus.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('website.categories.store') }}" class="d-flex gap-2">
                    @csrf
                    <input name="name" class="form-control" placeholder="Kategori baru..." maxlength="255" required>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i></button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
