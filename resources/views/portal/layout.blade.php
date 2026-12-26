<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Portal Pelanggan') — {{ \App\Services\BrandService::name() }}</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ \App\Services\BrandService::name() }}">
    @fonts
    @vite('resources/css/portal.css')
    @stack('styles')
</head>
<body class="bg-gray-50 min-h-screen font-sans antialiased" style="padding-top:env(safe-area-inset-top);padding-bottom:env(safe-area-inset-bottom)">

    <header class="bg-white border-b border-gray-200">
        <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between">
            <a href="{{ route('portal.index') }}" class="text-lg font-bold" style="color:{{ \App\Services\BrandService::color('primary_color') }}">{{ \App\Services\BrandService::name() }}</a>
            <div class="flex items-center gap-4">
                @auth('customer')
                    <span class="text-sm text-gray-600">{{ auth('customer')->user()->name }}</span>
                    <form action="{{ route('portal.logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="text-sm text-gray-400 hover:text-[#d63939] transition">
                            Keluar
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="border-t border-gray-200 mt-16">
        <div class="max-w-4xl mx-auto px-4 py-6 text-center text-xs text-gray-400">
            &copy; {{ date('Y') }} {{ \App\Services\BrandService::name() }}. Seluruh hak cipta dilindungi.
        </div>
    </footer>

    @include('app.partials.pwa')
@include('partials.safe-ui')
</body>
</html>
