<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page->seo_title ?: $page->title }} — {{ \App\Services\BrandService::get('business_name') }}</title>
    <meta name="description" content="{{ $page->seo_description ?: $page->excerpt ?: \App\Models\SystemSetting::getValue('site_description', '') }}">
    <link rel="canonical" href="{{ route('cms.page', $page->slug) }}">
    <meta property="og:title" content="{{ $page->seo_title ?: $page->title }}">
    <meta property="og:description" content="{{ $page->seo_description ?: $page->excerpt ?: '' }}">
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ route('cms.page', $page->slug) }}">
    @if($page->og_image)<meta property="og:image" content="{{ $page->og_image }}">@endif
    @vite('resources/css/portal.css')
    <style>:root { --brand: {{ \App\Services\BrandService::color('primary_color') }}; } .brand-link { color: var(--brand); }</style>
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
        <h1 class="text-4xl font-extrabold text-slate-900 mb-6">{{ $page->title }}</h1>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 md:p-10 leading-relaxed text-slate-600 prose max-w-none">
            {!! $page->content !!}
        </div>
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
