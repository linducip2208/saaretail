@php($brandName = \App\Services\BrandService::name())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email — {{ $brandName }}</title>
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-slate-50 antialiased">
    <div class="min-h-screen flex items-center justify-center p-8">
        <div class="w-full max-w-md">
            <h1 class="text-4xl font-extrabold text-slate-900 mb-2">Verifikasi Email</h1>
            <p class="text-slate-500 mb-8">Kami mengirim tautan verifikasi ke email Anda. Klik tautan itu (berlaku 24 jam) untuk mengaktifkan akun.</p>

            @if(session('status'))
                <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('central.verification.send') }}">
                @csrf
                <button type="submit" class="w-full py-3.5 bg-[#206bc4] text-white font-semibold rounded-lg min-h-[48px]">Kirim ulang tautan</button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
                @csrf
                <button class="text-sm text-slate-500 hover:underline">Keluar</button>
            </form>
        </div>
    </div>
</body>
</html>
