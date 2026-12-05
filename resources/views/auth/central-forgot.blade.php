@php($brandName = \App\Services\BrandService::name())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password — {{ $brandName }}</title>
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-slate-50 antialiased">
    <div class="min-h-screen flex items-center justify-center p-8">
        <div class="w-full max-w-md">
            <h1 class="text-4xl font-extrabold text-slate-900 mb-2">Lupa Password</h1>
            <p class="text-slate-500 mb-8">Masukkan email akun pusat Anda. Kami kirim tautan reset bila email terdaftar.</p>

            @if(session('status'))
                <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl text-sm text-green-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-6 p-4 bg-[#d63939]/8 border border-red-200 rounded-xl text-sm text-[#b22b2b]">
                    @foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('central.password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="email@example.com"
                           class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl outline-none">
                </div>
                <button type="submit" class="w-full py-3.5 bg-[#206bc4] text-white font-semibold rounded-lg min-h-[48px]">
                    Kirim tautan reset &rarr;
                </button>
            </form>
            <p class="mt-6 text-sm text-slate-500"><a href="{{ route('login') }}" class="text-[#206bc4] font-semibold hover:underline">&larr; Kembali masuk</a></p>
        </div>
    </div>
</body>
</html>
