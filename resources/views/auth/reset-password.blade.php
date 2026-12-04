{{-- Buat password baru dari tautan email --}}
@php($brandName = \App\Services\BrandService::name())
@php($logoUrl = \App\Models\SystemSetting::getLogoUrl())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password baru — {{ $brandName }}</title>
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
            <h1 class="text-4xl font-extrabold text-slate-900 mb-2">Password baru</h1>
            <p class="text-slate-500 mb-8">Minimal 8 karakter.</p>

            @if ($errors->any())
                <div class="mb-6 p-4 bg-[#d63939]/8 border border-red-200 rounded-xl text-sm text-[#b22b2b]">
                    @foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Email</label>
                    <input type="email" name="email" value="{{ old('email', $email ?? '') }}" required autofocus placeholder="email@example.com"
                           class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl focus:ring-4 focus:ring-[#206bc4]/10 focus:border-[#206bc4] transition outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Password baru</label>
                    <input type="password" name="password" required placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                           class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl focus:ring-4 focus:ring-[#206bc4]/10 focus:border-[#206bc4] transition outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Ulangi password baru</label>
                    <input type="password" name="password_confirmation" required placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                           class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl focus:ring-4 focus:ring-[#206bc4]/10 focus:border-[#206bc4] transition outline-none">
                </div>
                <button type="submit" class="w-full py-3.5 bg-[#206bc4] hover:bg-[#1a569d] text-white font-semibold rounded-lg shadow-sm active:scale-[0.98] transition min-h-[48px]">
                    Simpan password &rarr;
                </button>
            </form>
        </div>
    </div>
</body>
</html>
