<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $article->seo_title ?: $article->title }} — {{ \App\Services\BrandService::get('business_name') }}</title>
    <meta name="description" content="{{ $article->seo_description ?: $article->excerpt ?: \App\Models\SystemSetting::getValue('site_description', '') }}">
    <link rel="canonical" href="{{ route('cms.article', $article->slug) }}">
    <meta property="og:title" content="{{ $article->seo_title ?: $article->title }}">
    <meta property="og:description" content="{{ $article->seo_description ?: $article->excerpt ?: '' }}">
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ route('cms.article', $article->slug) }}">
    @if($article->og_image)<meta property="og:image" content="{{ $article->og_image }}">@endif
    @if($article->cover)<meta property="og:image" content="{{ asset('storage/' . $article->cover) }}">@endif
    @vite('resources/css/portal.css')
    <style>:root { --brand: {{ \App\Services\BrandService::color('primary_color') }}; } .brand-link { color: var(--brand); } .brand-cat { color: var(--brand); }</style>
</head>
<body class="font-sans bg-stone-50 text-slate-800 antialiased">
    <nav class="sticky top-0 z-50 bg-white/80 backdrop-blur-lg border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-xl text-slate-900">
                @if($logo = \App\Services\BrandService::logoUrl())
                    <img src="{{ $logo }}" alt="{{ \App\Services\BrandService::get('business_name') }}" class="h-8">
                @endif
                <span>{{ \App\Services\BrandService::get('business_name') }}</span>
            </a>
            <x-cms-menu location="header" class="flex items-center gap-5" link-class="text-sm text-slate-600 hover:text-blue-600 transition brand-link">
            <a href="{{ route('home') }}" class="text-sm text-slate-600 hover:text-blue-600 transition brand-link">Beranda</a>
            </x-cms-menu>
        </div>
    </nav>

    <div class="max-w-3xl mx-auto px-4 py-16">
        @if($article->category)
            <p class="text-sm font-semibold brand-cat mb-2">{{ $article->category->name }}</p>
        @endif
        <h1 class="text-4xl font-extrabold text-slate-900 mb-4">{{ $article->title }}</h1>
        <p class="text-sm text-slate-500 mb-8">{{ $article->published_at?->format('d F Y') }}</p>
        @if($article->cover)
            <img src="{{ asset('storage/' . $article->cover) }}" alt="{{ $article->title }}" class="rounded-2xl mb-8 w-full">
        @endif
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 md:p-10 leading-relaxed text-slate-600 prose max-w-none">
            {!! $article->content !!}
        </div>
        @if(($related ?? collect())->isNotEmpty())
        <div class="mt-10">
            <h2 class="text-xl font-bold text-slate-900 mb-4">Artikel terkait</h2>
            <div class="grid md:grid-cols-3 gap-4">
                @foreach($related as $rel)
                <a href="{{ route('cms.article', $rel->slug) }}" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:shadow-md transition">
                    <p class="text-xs font-semibold text-blue-600 mb-1">{{ $rel->category?->name ?? 'Artikel' }}</p>
                    <p class="font-bold text-slate-900">{{ $rel->title }}</p>
                </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    <footer class="bg-slate-900 text-slate-400 py-10 text-sm">
        <div class="max-w-6xl mx-auto px-4 text-center">
            <x-cms-menu location="footer" class="flex items-center justify-center gap-5 mb-4 flex-wrap" link-class="hover:text-white transition">
            <a href="/privacy" class="hover:text-white transition">Kebijakan Privasi</a>
            <a href="/terms" class="hover:text-white transition">Syarat &amp; Ketentuan</a>
            <a href="/contact" class="hover:text-white transition">Kontak</a>
            </x-cms-menu>
            <p>&copy; {{ date('Y') }} {{ \App\Services\BrandService::get('business_name') }} &middot; {{ \App\Services\BrandService::get('legal_name') }}</p>
        </div>
    </footer>
</body>
</html>
