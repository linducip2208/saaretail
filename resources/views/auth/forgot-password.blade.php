{{-- Lupa password — alur reset mandiri via email --}}
@php($brandName = \App\Services\BrandService::name())
@php($logoUrl = \App\Models\SystemSetting::getLogoUrl())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa password — {{ $brandName }}</title>
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-slate-50 antialiased">
    <div class="min-h-screen flex items-center justify-center p-8">
        <div class="w-full max-w-md">
            <a href="{{ route('home') }}" class="flex items-center gap-3 mb-8">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-9 w-auto">
                @else
                    <div class="w-10 h-10 bg-[#206bc4] rounded-xl flex items-center justify-center"><x-ti name="building-store" class="w-6 h-6 text-white" /></div>
                @endif
                <span class="font-semibold text-xl tracking-tight text-slate-900">{{ $brandName }}</span>
            </a>
            <h1 class="text-4xl font-extrabold text-slate-900 mb-2">Lupa password</h1>
            <p class="text-slate-500 mb-8">Masukkan email akun Anda. Kami kirim tautan reset bila email terdaftar.</p>

            @if(session('status'))
                <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl text-sm text-green-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-6 p-4 bg-[#d63939]/8 border border-red-200 rounded-xl text-sm text-[#b22b2b]">
                    @foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="email@example.com"
                           class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl focus:ring-4 focus:ring-[#206bc4]/10 focus:border-[#206bc4] transition outline-none">
                </div>
                <button type="submit" class="w-full py-3.5 bg-[#206bc4] hover:bg-[#1a569d] text-white font-semibold rounded-lg shadow-sm active:scale-[0.98] transition min-h-[48px]">
                    Kirim tautan reset &rarr;
                </button>
            </form>
            <p class="mt-6 text-sm text-slate-500"><a href="{{ route('login') }}" class="text-[#206bc4] font-semibold hover:underline">&larr; Kembali masuk</a></p>
        </div>
    </div>
</body>
</html>
