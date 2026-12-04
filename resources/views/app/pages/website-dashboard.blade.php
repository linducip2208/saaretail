@extends('app.layout')
@section('title', 'Dashboard Website')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Website</li>
        </ol></nav>
        <h1 class="page-title">Dashboard Website</h1>
        <p class="page-subtitle">CMS, brand & lisensi dalam satu tempat. Homepage publik: <a href="/" target="_blank">buka website <i class="bi bi-box-arrow-up-right"></i></a></p>
    </div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif

@if(!$cmsEnabled)
<div class="alert-strip is-warning mb-4"><i class="bi bi-eye-slash"></i><span class="small">Halaman CMS publik <strong>nonaktif</strong> — hanya landing yang tampil. Aktifkan di <a href="{{ route('website.site') }}">Pengaturan Website</a>.</span></div>
@endif

@if(count($brandMissing))
<div class="alert-strip is-warning mb-4"><i class="bi bi-palette"></i><span class="small">Identitas brand belum lengkap: <strong>{{ implode(', ', $brandMissing) }}</strong>. <a href="{{ route('website.brand') }}">Lengkapi sekarang</a>.</span></div>
@endif

<div class="row g-app mb-4">
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-indigo">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Halaman tayang</div><div class="kpi-value">{{ number_format($pagePublished) }}/{{ number_format($pageTotal) }}</div></div><span class="icon-box tone-primary"><i class="bi bi-file-earmark-text"></i></span></div>
            <div class="kpi-foot"><a href="{{ route('website.pages') }}">Kelola halaman</a></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-cyan">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Artikel tayang</div><div class="kpi-value">{{ number_format($articlePublished) }}/{{ number_format($articleTotal) }}</div></div><span class="icon-box tone-cyan"><i class="bi bi-newspaper"></i></span></div>
            <div class="kpi-foot"><a href="{{ route('website.articles') }}">Kelola artikel</a></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-mint">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Banner aktif</div><div class="kpi-value">{{ number_format($bannerActive) }}</div></div><span class="icon-box tone-success"><i class="bi bi-image"></i></span></div>
            <div class="kpi-foot"><a href="{{ route('website.banners') }}">Kelola banner</a></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card grad-amber">
            <div class="kpi-top"><div class="min-w-0"><div class="kpi-label">Media tersimpan</div><div class="kpi-value">{{ number_format($mediaTotal) }}</div></div><span class="icon-box tone-warning"><i class="bi bi-images"></i></span></div>
            <div class="kpi-foot"><span>{{ number_format($mediaBytes / 1048576, 1) }} MB · <a href="{{ route('website.media') }}">Pustaka media</a></span></div>
        </div>
    </div>
</div>

<div class="row g-app">
    <div class="col-12 col-xl-6">
        <div class="card">
            <div class="card-header"><div><h2 class="card-title">Jalan pintas CMS</h2><p class="card-subtitle">Tugas paling sering</p></div></div>
            <div class="card-body">
                <div class="d-grid gap-2 d-md-flex flex-wrap">
                    <a class="btn btn-light" href="{{ route('website.pages.create') }}"><i class="bi bi-plus-lg"></i>Halaman</a>
                    <a class="btn btn-light" href="{{ route('website.articles.create') }}"><i class="bi bi-plus-lg"></i>Artikel</a>
                    <a class="btn btn-light" href="{{ route('website.banners.create') }}"><i class="bi bi-plus-lg"></i>Banner</a>
                    <a class="btn btn-light" href="{{ route('website.menus') }}"><i class="bi bi-menu-button"></i>Menu ({{ $menuTotal }} menu, {{ $menuItemTotal }} item)</a>
                    <a class="btn btn-light" href="{{ route('website.site') }}"><i class="bi bi-sliders"></i>Homepage builder</a>
                    <a class="btn btn-light" href="{{ route('website.brand') }}"><i class="bi bi-palette"></i>Brand</a>
                    <a class="btn btn-light" href="{{ route('website.license') }}"><i class="bi bi-key"></i>Lisensi</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="card">
            <div class="card-header"><div><h2 class="card-title">Status lisensi</h2><p class="card-subtitle">1 lisensi = 1 domain = 1 brand</p></div></div>
            <div class="card-body">
                <ul class="legend-list">
                    <li><span>Domain</span><strong>{{ request()->getHost() }}</strong></li>
                    <li><span>Status</span><strong>{{ $licensePayload ? 'Terpasang' : 'Belum pairing' }}</strong></li>
                    <li><span>Brand</span><span class="text-muted">{{ \App\Services\BrandService::get('business_name', '—') }}</span></li>
                </ul>
                <a class="btn btn-light btn-sm mt-2" href="{{ route('website.license') }}">Detail lisensi<i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="card table-card">
            <div class="card-header"><div><h2 class="card-title">Halaman terbaru</h2></div><div><a class="btn btn-light btn-sm" href="{{ route('website.pages') }}">Semua</a></div></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>Judul</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse($recentPages as $p)
                    <tr>
                        <td class="fw-semibold">{{ $p->title }}<small class="d-block text-muted">/{{ $p->slug }}</small></td>
                        <td><span class="badge {{ $p->status === 'published' ? 'bg-success' : 'bg-secondary' }}">{{ $p->status }}</span></td>
                        <td class="text-end"><a class="btn btn-ghost btn-sm" href="{{ route('website.pages.preview', $p) }}" target="_blank" title="Pratinjau"><i class="bi bi-eye"></i></a></td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">Belum ada halaman.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="card table-card">
            <div class="card-header"><div><h2 class="card-title">Artikel terbaru</h2></div><div><a class="btn btn-light btn-sm" href="{{ route('website.articles') }}">Semua</a></div></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>Judul</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse($recentArticles as $a)
                    <tr>
                        <td class="fw-semibold">{{ $a->title }}<small class="d-block text-muted">/{{ $a->slug }}</small></td>
                        <td><span class="badge {{ $a->status === 'published' ? 'bg-success' : 'bg-secondary' }}">{{ $a->status }}</span></td>
                        <td class="text-end"><a class="btn btn-ghost btn-sm" href="{{ route('website.articles.preview', $a) }}" target="_blank" title="Pratinjau"><i class="bi bi-eye"></i></a></td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">Belum ada artikel.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
