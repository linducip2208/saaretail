<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $seoTitle ?? $post->title . ' — ' . \App\Services\BrandService::name() }}</title>
    <meta name="description" content="{{ $seoDescription ?? $post->excerpt }}">
    <link rel="canonical" href="{{ route('blog.show', $post->slug) }}">
    <meta property="og:title" content="{{ $seoTitle ?? $post->title }}">
    <meta property="og:description" content="{{ $seoDescription ?? $post->excerpt }}">
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ route('blog.show', $post->slug) }}">
    <meta property="og:image" content="{{ $post->featured_image ? asset($post->featured_image) : config('app.url') . '/brand/logo-posretail.png' }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle ?? $post->title }}">
    <meta name="twitter:description" content="{{ $seoDescription ?? $post->excerpt }}">
    <meta name="twitter:image" content="{{ $post->featured_image ? asset($post->featured_image) : config('app.url') . '/brand/logo-posretail.png' }}">
    <script nonce="{{ csp_nonce() }}" type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @fonts
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-stone-50 text-slate-800 antialiased">
    {{-- Navbar --}}
    <nav class="sticky top-0 z-50 bg-white/80 backdrop-blur-lg border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-xl text-slate-900">
                <span><x-ti name="building-store" class="w-6 h-6" /></span> {{ \App\Services\BrandService::name() }}
            </a>
            <div class="flex items-center gap-4">
                <x-cms-menu location="header" class="contents" link-class="text-sm text-slate-600 hover:text-blue-600 transition">
                <a href="{{ route('home') }}" class="text-sm text-slate-600 hover:text-blue-600 transition">Beranda</a>
                <a href="{{ route('blog.index') }}" class="text-sm text-blue-600 font-semibold">Blog</a>
                <a href="/docs" class="text-sm text-slate-600 hover:text-blue-600 transition">Dokumentasi</a>
                </x-cms-menu>
                <a href="{{ route('login') }}" class="text-sm px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">Masuk</a>
            </div>
        </div>
    </nav>

    {{-- Article Header --}}
    <section class="bg-gradient-to-br from-blue-700 via-blue-800 to-slate-900 text-white py-16">
        <div class="max-w-3xl mx-auto px-4 text-center">
            <a href="{{ route('blog.category', $post->category?->slug ?? '#') }}" class="inline-block text-xs bg-white/20 backdrop-blur text-white px-3 py-1 rounded-full font-semibold uppercase tracking-wider mb-4">
                {{ $post->category?->name ?? 'Umum' }}
            </a>
            <h1 class="text-3xl lg:text-4xl font-extrabold mb-4 leading-tight">{{ $post->title }}</h1>
            <div class="flex items-center justify-center gap-3 text-blue-200 text-sm">
                <span>{{ $post->author?->name ?? \App\Services\BrandService::name() }}</span>
                <span>&middot;</span>
                <span>{{ $post->published_at?->format('d M Y') }}</span>
            </div>
        </div>
    </section>

    {{-- Article Content --}}
    <div class="max-w-6xl mx-auto px-4 py-12">
        <div class="grid lg:grid-cols-4 gap-8">
            <div class="lg:col-span-3">
                @if($post->featured_image)
                    <img src="{{ asset($post->featured_image) }}" alt="{{ $post->title }}" class="w-full rounded-2xl mb-8 shadow-lg">
                @endif
                <article class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 lg:p-12">
                    <div class="prose max-w-none text-slate-700 leading-relaxed text-[15px]">
                        {!! strip_tags($post->content, '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><blockquote><a><img><table><thead><tbody><tr><th><td><pre><code><hr>') !!}
                    </div>
                </article>

                {{-- Related Posts --}}
                @if($relatedPosts->count())
                    <div class="mt-10">
                        <h3 class="text-xl font-bold text-slate-900 mb-6">Artikel Terkait</h3>
                        <div class="grid md:grid-cols-3 gap-4">
                            @foreach($relatedPosts as $rp)
                                <a href="{{ route('blog.show', $rp->slug) }}" class="group bg-white rounded-xl shadow-sm border border-slate-200 p-4 hover:shadow-md hover:-translate-y-1 transition">
                                    <h4 class="font-semibold text-sm group-hover:text-blue-600 transition line-clamp-2">{{ $rp->title }}</h4>
                                    <span class="text-xs text-slate-400 mt-2 block">{{ $rp->published_at?->format('d M Y') }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                    <h4 class="font-bold text-sm uppercase tracking-wider text-slate-500 mb-4">Kategori</h4>
                    <div class="space-y-1">
                        @foreach($categories as $cat)
                            <a href="{{ route('blog.category', $cat->slug) }}"
                               class="flex items-center justify-between px-3 py-2 rounded-lg text-sm hover:bg-blue-50 hover:text-blue-600 transition {{ $post->category_id == $cat->id ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600' }}">
                                <span>{{ $cat->name }}</span>
                                <span class="text-xs bg-slate-100 px-2 py-0.5 rounded-full">{{ $cat->posts_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                    <h4 class="font-bold text-sm uppercase tracking-wider text-slate-500 mb-4">Terbaru</h4>
                    <div class="space-y-3">
                        @foreach($recentPosts as $rp)
                            <a href="{{ route('blog.show', $rp->slug) }}" class="block group">
                                <h5 class="text-sm font-semibold text-slate-700 group-hover:text-blue-600 transition line-clamp-2">{{ $rp->title }}</h5>
                                <span class="text-xs text-slate-400">{{ $rp->published_at?->format('d M Y') }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="bg-gradient-to-br from-blue-600 to-blue-800 rounded-2xl shadow-lg p-6 text-white text-center">
                    <div class="text-4xl mb-3">💻</div>
                    <h4 class="font-bold mb-2">Butuh Aplikasi POS?</h4>
                    <p class="text-sm text-blue-100 mb-4">{{ \App\Services\BrandService::name() }} siap pakai. Integrasi payment gateway, inventori, laporan lengkap.</p>
                    <a href="https://wa.me/{{ \App\Services\BrandService::get('whatsapp') }}" target="_blank" class="inline-block w-full py-2.5 bg-white text-blue-700 rounded-xl font-semibold text-sm hover:bg-blue-50 transition">
                        Chat WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Footer --}}
    <footer class="bg-slate-900 text-slate-400 py-10 text-sm">
        <div class="max-w-6xl mx-auto px-4 text-center">
            <p>&copy; {{ date('Y') }} {{ \App\Services\BrandService::name() }} &middot; Powered by Laravel</p>
        </div>
    </footer>
@include('partials.safe-ui')
</body>
</html>
