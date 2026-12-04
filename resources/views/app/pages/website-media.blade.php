@extends('app.layout')
@section('title','Pustaka Media')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Website</li>
            <li class="breadcrumb-item active" aria-current="page">Pustaka media</li>
        </ol></nav>
        <h1 class="page-title">Pustaka media</h1>
        <p class="page-subtitle">Gambar &amp; dokumen (maks 5 MB). File yang dirujuk konten published/brand tidak bisa dihapus.</p>
    </div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif
@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><span class="small">{{ $errors->first() }}</span></div>
@endif

<div class="card mb-4">
    <div class="card-header"><div><h2 class="card-title">Unggah</h2></div></div>
    <div class="card-body">
        <form method="POST" action="{{ route('website.media.upload') }}" enctype="multipart/form-data" class="row g-3">
            @csrf
            <div class="col-md-5">
                <label class="form-label">File * (bisa pilih banyak, maks 10)</label>
                <input type="file" name="files[]" multiple class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Folder</label>
                <input name="folder" class="form-control" value="umum" maxlength="50" pattern="[A-Za-z0-9\-_]+" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Teks alt</label>
                <input name="alt" class="form-control" maxlength="255">
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-upload"></i></button>
            </div>
        </form>
    </div>
</div>

<div class="card table-card">
    <div class="table-toolbar">
        <form method="GET" action="{{ route('website.media') }}" class="d-flex gap-2">
            <input name="q" class="form-control" placeholder="Cari nama file..." value="{{ request('q') }}">
            <select name="type" class="form-select" onchange="this.form.submit()">
                <option value="">Semua tipe</option>
                <option value="image" {{ request('type') === 'image' ? 'selected' : '' }}>Gambar</option>
                <option value="video" {{ request('type') === 'video' ? 'selected' : '' }}>Video</option>
                <option value="other" {{ request('type') === 'other' ? 'selected' : '' }}>Lainnya</option>
            </select>
            <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th></th><th>Nama file</th><th>Path</th><th>Folder</th><th>Ukuran</th><th>Dimensi</th><th>Alt</th><th></th></tr></thead>
            <tbody>
                @forelse($files as $file)
                <tr>
                    <td style="width:64px">
                        @if(str_starts_with((string) $file->mime, 'image/'))
                        <img src="{{ Storage::url($file->path) }}" alt="" style="width:56px;height:40px;object-fit:cover;border-radius:6px;">
                        @else
                        <span class="badge bg-secondary">{{ $file->mime }}</span>
                        @endif
                    </td>
                    <td class="fw-semibold">{{ $file->filename }}</td>
                    <td><code class="small">{{ $file->path }}</code></td>
                    <td class="text-muted">{{ $file->folder }}</td>
                    <td class="text-muted">{{ number_format($file->size / 1024, 1) }} KB</td>
                    <td class="text-muted small">{{ $file->width && $file->height ? $file->width . '×' . $file->height : '—' }}</td>
                    <td style="min-width:140px">
                        <form method="POST" action="{{ route('website.media.update', $file) }}" class="d-flex gap-1">
                            @csrf @method('PUT')
                            <input name="alt" class="form-control form-control-sm" value="{{ $file->alt }}" maxlength="255" placeholder="Alt text">
                            <button class="btn btn-light btn-sm" type="submit" title="Simpan alt"><i class="bi bi-check"></i></button>
                        </form>
                    </td>
                    <td class="col-actions text-end">
                        <form method="POST" action="{{ route('website.media.destroy', $file) }}" class="d-inline" onsubmit="return confirm('Hapus file ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8">
                    @include('app.partials.empty-cms', [
                        'icon' => 'bi-images',
                        'title' => 'Belum ada media',
                        'body' => 'Pustaka media menyimpan semua gambar/dokumen website (banner, hero, gambar artikel). Path file dipakai di form banner/artikel/halaman.',
                        'steps' => [
                            'klik Unggah, pilih sampai 10 file sekaligus (maks 5 MB/file), pilih folder.',
                            'isi teks alt agar gambar ramah SEO dan aksesibilitas.',
                            'salin path file untuk ditempel di form banner/artikel; file yang dipakai konten terbit tidak bisa dihapus.',
                        ],
                        'createUrl' => null,
                        'createLabel' => '',
                    ])
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">{{ $files->links() }}</div>
</div>
@endsection
