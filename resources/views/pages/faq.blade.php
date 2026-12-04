<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ — {{ \App\Services\BrandService::name() }}</title>
    <meta name="description" content="Pertanyaan yang sering diajukan tentang aplikasi POS Retail.">
    <link rel="canonical" href="{{ config('app.url') }}/faq">
    <meta property="og:title" content="FAQ — {{ \App\Services\BrandService::name() }}">
    <meta property="og:description" content="Pertanyaan yang sering diajukan tentang aplikasi POS Retail.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ config('app.url') }}/faq">
    <meta property="og:image" content="{{ config('app.url') }}/brand/logo-posretail.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="FAQ — {{ \App\Services\BrandService::name() }}">
    <meta name="twitter:description" content="Pertanyaan yang sering diajukan tentang aplikasi POS Retail.">
    <meta name="twitter:image" content="{{ config('app.url') }}/brand/logo-posretail.png">
    @fonts
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-stone-50 text-slate-800 antialiased">
    <nav class="sticky top-0 z-50 bg-white/80 backdrop-blur-lg border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-xl text-slate-900"><span><x-ti name="building-store" class="w-6 h-6" /></span> {{ \App\Services\BrandService::name() }}</a>
            <div class="flex items-center gap-4">
                <a href="{{ route('home') }}" class="text-sm text-slate-600 hover:text-blue-600 transition">Beranda</a>
                <a href="{{ route('blog.index') }}" class="text-sm text-slate-600 hover:text-blue-600 transition">Blog</a>
                <a href="/docs" class="text-sm text-slate-600 hover:text-blue-600 transition">Dokumentasi</a>
                <a href="{{ route('login') }}" class="text-sm px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">Masuk</a>
            </div>
        </div>
    </nav>

    <section class="bg-gradient-to-br from-blue-700 via-blue-800 to-slate-900 text-white py-16">
        <div class="max-w-3xl mx-auto px-4 text-center">
            <h1 class="text-4xl font-extrabold mb-4">FAQ</h1>
            <p class="text-blue-200 text-lg">Pertanyaan yang sering diajukan tentang aplikasi POS Retail.</p>
        </div>
    </section>

    <div class="max-w-3xl mx-auto px-4 py-16">
        @php
        $faqs = [
            ['q' => 'Apa itu POS Retail?', 'a' => 'POS Retail adalah aplikasi Point of Sale lengkap untuk bisnis retail di Indonesia. Mencakup manajemen produk, inventori, transaksi penjualan, pembelian, laporan keuangan, dan program loyalitas pelanggan.'],
            ['q' => 'Apakah bisa multi-outlet?', 'a' => 'Ya, POS Retail mendukung multi-outlet (cabang). Setiap outlet bisa punya stok, karyawan, dan transaksi terpisah namun tetap terintegrasi dalam satu dashboard.'],
            ['q' => 'Payment gateway apa yang didukung?', 'a' => 'POS Retail mendukung provider payment berbasis format REST Redirect, REST API, dan QR. Tambahkan nama, endpoint, credential, dan header sendiri melalui admin panel.'],
            ['q' => 'Apakah ada fitur loyalitas pelanggan?', 'a' => 'Ya, POS Retail memiliki fitur loyalty points dan membership tier. Pelanggan otomatis mendapat poin setiap transaksi dan bisa naik tier untuk mendapatkan benefit lebih.'],
            ['q' => 'Bagaimana dengan laporan keuangan?', 'a' => 'Tersedia 3 laporan utama: Laporan Penjualan (revenue, top produk), Laporan Keuangan (P&L, cash flow), dan Laporan Stok (nilai inventori, low stock alert). Semua bisa diexport ke PDF.'],
            ['q' => 'Apakah ada API untuk integrasi?', 'a' => 'Ya, tersedia REST API v1 untuk integrasi dengan aplikasi mobile atau third-party. Meliputi produk, kategori, pesanan, pelanggan, dan payment gateway.'],
            ['q' => 'Bagaimana cara instalasi?', 'a' => 'POS Retail adalah aplikasi Laravel standar. Clone repository, jalankan composer install dan npm install, setup .env, migrate database, dan seed demo data. Lihat halaman /docs untuk tutorial lengkap.'],
            ['q' => 'Apakah bisa custom/modifikasi?', 'a' => 'Source code POS Retail bisa dibeli untuk dimodifikasi sesuai kebutuhan bisnis Anda. Hubungi kami via WhatsApp untuk informasi lebih lanjut.'],
        ];
        @endphp
        <div class="space-y-4">
            @foreach($faqs as $faq)
                <details class="group bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <summary class="flex items-center justify-between px-6 py-5 cursor-pointer hover:bg-slate-50 transition">
                        <span class="font-semibold text-slate-800">{{ $faq['q'] }}</span>
                        <x-ti name="chevron-down" class="w-5 h-5 text-slate-400 group-open:rotate-180 transition-transform" />
                    </summary>
                    <div class="px-6 pb-5 text-slate-600 leading-relaxed">{{ $faq['a'] }}</div>
                </details>
            @endforeach
        </div>
    </div>

    <footer class="bg-slate-900 text-slate-400 py-10 text-sm">
        <div class="max-w-6xl mx-auto px-4 text-center">
            <p class="mb-3">
                <a href="/privacy" class="hover:text-white transition">Kebijakan Privasi</a>
                <span class="mx-2">&middot;</span>
                <a href="/terms" class="hover:text-white transition">Syarat &amp; Ketentuan</a>
                <span class="mx-2">&middot;</span>
                <a href="/contact" class="hover:text-white transition">Kontak</a>
                <span class="mx-2">&middot;</span>
                <a href="/faq" class="hover:text-white transition">FAQ</a>
            </p>
            <p>&copy; {{ date('Y') }} {{ \App\Services\BrandService::name() }} &middot; Powered by Laravel</p>
        </div>
    </footer>
</body>
</html>
