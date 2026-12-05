@php($brandName = \App\Services\BrandService::name())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Dua Langkah — {{ $brandName }}</title>
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-slate-50 antialiased">
    <div class="min-h-screen flex items-center justify-center p-8">
        <div class="w-full max-w-md">
            <h1 class="text-4xl font-extrabold text-slate-900 mb-2">Kode Keamanan</h1>
            <p class="text-slate-500 mb-8">Masukkan 6 digit dari aplikasi authenticator Anda, atau salah satu kode pemulihan.</p>

            @if ($errors->any())
                <div class="mb-6 p-4 bg-[#d63939]/8 border border-red-200 rounded-xl text-sm text-[#b22b2b]">
                    @foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('central.mfa.verify') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Kode 6 digit</label>
                    <input type="text" name="code" required autofocus autocomplete="one-time-code" inputmode="numeric" placeholder="123456"
                           class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl text-center text-2xl tracking-[0.5em] outline-none">
                </div>
                <button type="submit" class="w-full py-3.5 bg-[#206bc4] hover:bg-[#1a569d] text-white font-semibold rounded-lg shadow-sm min-h-[48px]">
                    Verifikasi &rarr;
                </button>
            </form>
        </div>
    </div>
</body>
</html>
