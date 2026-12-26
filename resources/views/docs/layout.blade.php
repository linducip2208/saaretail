@php
    $docsTitle = $pageTitle ?? config('docs.title', 'Dokumentasi SAARetail');
    $docsDescription = $pageDescription ?? config('docs.description', '');
    $docsCanonical = $canonical ?? route('docs');
    $docsCurrentSection = $currentSection ?? null;
    $docsCurrentPath = $currentPath ?? null;
    $docsToc = $toc ?? [];
    $docsQuery = $query ?? '';
    $docsNav = $navSections ?? [];
    $docsVersion = trim((string) @file_get_contents(base_path('VERSION'))) ?: '2.48.0';
    $docsArticleCount = 0;
    foreach ($docsNav as $navSection) {
        $docsArticleCount += count($navSection['articles'] ?? []);
    }
    $docsShotCount = count(glob(public_path('docs/screenshots') . '/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: []);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $docsTitle }}</title>
    <meta name="description" content="{{ $docsDescription }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ $docsCanonical }}">
    <meta property="og:title" content="{{ $docsTitle }}">
    <meta property="og:description" content="{{ $docsDescription }}">
    <meta property="og:url" content="{{ $docsCanonical }}">
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="SAARetail">
    <meta property="og:image" content="{{ asset('brand/logo-posretail.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $docsTitle }}">
    <meta name="twitter:description" content="{{ $docsDescription }}">
    <meta name="twitter:image" content="{{ asset('brand/logo-posretail.png') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0b1f4b">
    @fonts
    <link rel="stylesheet" href="{{ asset('docs/docs.css') }}?v={{ @filemtime(public_path('docs/docs.css')) ?: '1' }}">
    <script nonce="{{ csp_nonce() }}" type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'Dokumentasi SAARetail',
        'url' => route('docs'),
        'description' => config('docs.description'),
        'inLanguage' => 'id',
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => route('docs') . '?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
</head>
<body class="docs-body">
<a class="docs-skip" href="#docs-main">Lewati ke konten</a>

<header class="docs-topbar">
    <div class="docs-topbar-inner">
        <a class="docs-brand" href="{{ route('docs') }}" aria-label="SAARetail Dokumentasi">
            <span class="docs-brand-mark"><x-ti name="book" /></span>
            <span class="docs-brand-text">
                <strong>SAARetail</strong>
                <small>Dokumentasi</small>
            </span>
        </a>

        <nav class="docs-topnav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('saas.products') }}">Produk</a>
            <a href="{{ route('saas.pricing') }}">Harga</a>
            <a href="{{ route('docs') }}" class="{{ request()->routeIs('docs', 'docs.section', 'docs.show') ? 'active' : '' }}">Dokumentasi</a>
            <a href="{{ route('docs.api') }}" class="{{ request()->routeIs('docs.api') ? 'active' : '' }}">API</a>
            <a href="{{ route('saas.login') }}">Panel SaaS</a>
        </nav>

        <div class="docs-top-actions">
            <form class="docs-topsearch" action="{{ route('docs') }}" method="GET" role="search">
                <x-ti name="search" />
                <label class="docs-sr-only" for="docsTopSearch">Cari dokumentasi</label>
                <input id="docsTopSearch" type="search" name="q" value="{{ $docsQuery }}" placeholder="Cari dokumentasi..." autocomplete="off">
            </form>
            <a class="docs-btn docs-btn-primary docs-btn-login" href="{{ route('login') }}">
                <x-ti name="login" /> Masuk
            </a>
            <button type="button" class="docs-icon-btn docs-menu-toggle" id="docsMenuToggle" aria-label="Buka menu dokumentasi" aria-controls="docsSidebar" aria-expanded="false">
                <x-ti name="menu" />
            </button>
        </div>
    </div>
</header>

<div class="docs-shell">
    <div class="docs-backdrop" id="docsBackdrop"></div>

    <aside class="docs-sidebar" id="docsSidebar" aria-label="Navigasi dokumentasi">
        <div class="docs-sidebar-head">
            <strong>Semua Dokumentasi</strong>
            <button type="button" class="docs-icon-btn" id="docsSidebarClose" aria-label="Tutup menu dokumentasi">
                <x-ti name="x" />
            </button>
        </div>

        <div class="docs-sidebar-label">Panduan</div>
        <a class="docs-side-link {{ ! $docsCurrentSection ? 'active' : '' }}" href="{{ route('docs') }}">
            <x-ti name="book" /> Ringkasan Dokumentasi
        </a>

        @foreach($docsNav as $navSection)
            @php
                $isSectionActive = $docsCurrentSection === $navSection['key'];
                $firstArticle = $navSection['articles'][0] ?? null;
            @endphp
            <div class="docs-nav-group">
                <a class="docs-nav-section {{ $isSectionActive ? 'active-parent' : '' }}" href="{{ $firstArticle ? $firstArticle['url'] : route('docs.section', $navSection['key']) }}">
                    <x-ti :name="$navSection['icon'] ?? 'book'" /> {{ $navSection['title'] }}
                </a>
                <div class="docs-nav-items">
                    @foreach($navSection['articles'] as $navArticle)
                        <a class="docs-nav-link {{ $docsCurrentPath === $navSection['key'] . '/' . $navArticle['slug'] ? 'active' : '' }}" href="{{ $navArticle['url'] }}">
                            {{ $navArticle['title'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="docs-sidebar-foot">
            <div><strong>SAARetail</strong> v{{ $docsVersion }}</div>
            <div>{{ $docsArticleCount }} artikel &middot; {{ $docsShotCount }} screenshot asli</div>
            <div style="margin-top:0.55rem;display:flex;flex-direction:column;gap:0.3rem">
                <a href="{{ route('saas.login') }}" style="color:var(--docs-blue);font-weight:600">Panel SaaS /saas</a>
                <a href="{{ route('login') }}" style="color:var(--docs-blue);font-weight:600">Masuk aplikasi toko</a>
                <a href="{{ route('docs.api') }}" style="color:var(--docs-blue);font-weight:600">API Reference</a>
            </div>
        </div>
    </aside>

    <main class="docs-main {{ ! empty($docsToc) ? 'has-toc' : '' }}" id="docs-main">
        <div class="docs-main-inner">
            @yield('content')
        </div>

        @if(! empty($docsToc))
            <aside class="docs-toc" aria-label="Daftar isi halaman">
                <div class="docs-toc-title">Di halaman ini</div>
                <nav>
                    @foreach($docsToc as $tocItem)
                        <a class="docs-toc-link level-{{ $tocItem['level'] }}" href="#{{ $tocItem['id'] }}">{{ $tocItem['title'] }}</a>
                    @endforeach
                </nav>
            </aside>
        @endif
    </main>
</div>

<footer class="docs-footer">
    <div class="docs-footer-inner">
        <div>&copy; {{ date('Y') }} <strong>SAARetail</strong> &middot; Dokumentasi SAAS CORE v{{ $docsVersion }}</div>
        <div class="docs-footer-links">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('saas.products') }}">Produk</a>
            <a href="{{ route('saas.pricing') }}">Harga</a>
            <a href="{{ route('docs') }}">Dokumentasi</a>
            <a href="{{ route('docs.api') }}">API</a>
            <a href="{{ route('faq') }}">FAQ</a>
            <a href="{{ route('contact') }}">Kontak</a>
            <a href="{{ route('sitemap.html') }}">Sitemap</a>
        </div>
    </div>
</footer>

<div class="docs-lightbox" id="docsLightbox" hidden role="dialog" aria-modal="true" aria-label="Perbesar screenshot">
    <button type="button" class="docs-lightbox-close" id="docsLightboxClose" aria-label="Tutup pratinjau">
        <x-ti name="x" />
    </button>
    <img id="docsLightboxImg" src="" alt="" width="1440" height="900">
</div>

<script nonce="{{ csp_nonce() }}" src="{{ asset('docs/docs.js') }}?v={{ @filemtime(public_path('docs/docs.js')) ?: '1' }}"></script>
</body>
</html>
