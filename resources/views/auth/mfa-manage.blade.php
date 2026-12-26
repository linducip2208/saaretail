@php($brandName = \App\Services\BrandService::name())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola MFA — {{ $brandName }}</title>
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-slate-50 antialiased">
    <div class="min-h-screen flex items-center justify-center p-8">
        <div class="w-full max-w-md">
            <h1 class="text-4xl font-extrabold text-slate-900 mb-2">Autentikasi Dua Faktor</h1>
            <p class="text-slate-500 mb-8">Status: <strong>{{ $user->mfa_enabled ? 'AKTIF' : 'NONAKTIF' }}</strong>
                @if($user->mfa_enabled)· {{ $remaining }} kode pemulihan tersisa.@endif
                <br><span class="text-xs">Masuk terakhir: {{ $user->last_login_at?->format('d M Y H:i') ?? '-' }}@if($user->last_login_ip) · IP {{ $user->last_login_ip }}@endif</span></p>

            @if(session('status'))
                <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl text-sm text-green-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-6 p-4 bg-[#d63939]/8 border border-red-200 rounded-xl text-sm text-[#b22b2b]">
                    @foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                </div>
            @endif

            @isset($plainCodes)
                <div class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm">
                    <div class="font-bold mb-2">Kode pemulihan (sekali tampil!):</div>
                    <div class="font-mono space-y-1">@foreach($plainCodes as $c)<div>{{ $c }}</div>@endforeach</div>
                </div>
            @endisset

            @if(!$user->mfa_enabled && $secret)
                <div class="mb-6 p-4 bg-white border border-slate-200 rounded-xl text-sm">
                    <div class="font-bold mb-2">1. Pindai / masukkan manual di aplikasi authenticator:</div>
                    <div class="font-mono break-all bg-slate-50 p-3 rounded-lg">{{ $secret }}</div>
                    <div class="mt-2 text-xs text-slate-500 break-all">otpauth: <span class="font-mono">{{ $otpauth }}</span></div>
                    <div class="font-bold mt-4 mb-2">2. Masukkan kode 6 digit yang muncul:</div>
                    <form method="POST" action="{{ route('central.mfa.enable') }}" class="space-y-4">
                        @csrf
                        <input type="text" name="code" required autocomplete="one-time-code" inputmode="numeric" placeholder="123456"
                               class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl text-center text-2xl tracking-[0.5em] outline-none">
                        <button type="submit" class="w-full py-3.5 bg-[#206bc4] text-white font-semibold rounded-lg min-h-[48px]">Aktifkan MFA</button>
                    </form>
                </div>
            @endif

            @if($user->mfa_enabled)
                <form method="POST" action="{{ route('central.mfa.disable') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Password (untuk menonaktifkan)</label>
                        <input type="password" name="password" required class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl outline-none">
                    </div>
                    <button type="submit" class="w-full py-3 bg-red-600 text-white font-semibold rounded-lg min-h-[48px]">Nonaktifkan MFA</button>
                </form>
                <form method="POST" action="{{ route('central.mfa.logout_others') }}" class="mt-4" data-confirm="Cabut semua token API di semua perangkat?">
                    @csrf
                    <button class="w-full py-3 bg-slate-800 text-white font-semibold rounded-lg min-h-[48px]">Keluar dari semua perangkat</button>
                </form>
            @endif

            <p class="mt-6 text-sm text-slate-500"><a href="/app" class="text-[#206bc4] font-semibold hover:underline">&larr; Kembali ke dashboard</a></p>
        </div>
    </div>
@include('partials.safe-ui')
</body>
</html>
