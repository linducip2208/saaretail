@php($brandName = \App\Services\BrandService::name())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Langganan Nonaktif — {{ $brandName }}</title>
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-slate-50 antialiased">
    <div class="min-h-screen flex items-center justify-center p-8">
        <div class="w-full max-w-md text-center">
            <h1 class="text-4xl font-extrabold text-slate-900 mb-2">Langganan Tidak Aktif</h1>
            <p class="text-slate-500 mb-8">Masa trial atau langganan toko <strong>{{ $tenant->company_name }}</strong> telah berakhir. Data aman — hubungi pemilik toko untuk memperpanjang.</p>
            <a href="/pilih-toko" class="inline-block py-3 px-6 bg-[#206bc4] text-white font-semibold rounded-lg">Pilih toko lain</a>
        </div>
    </div>
</body>
</html>
