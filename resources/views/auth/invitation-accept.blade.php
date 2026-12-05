@php($brandName = \App\Services\BrandService::name())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Undangan Toko — {{ $brandName }}</title>
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-slate-50 antialiased">
    <div class="min-h-screen flex items-center justify-center p-8">
        <div class="w-full max-w-md">
            <h1 class="text-4xl font-extrabold text-slate-900 mb-2">Undangan Toko</h1>
            <p class="text-slate-500 mb-8">Anda diundang bergabung ke <strong>{{ $invite->tenant->company_name }}</strong> sebagai <strong>{{ $invite->role }}</strong>.</p>

            @if ($errors->any())
                <div class="mb-6 p-4 bg-[#d63939]/8 border border-red-200 rounded-xl text-sm text-[#b22b2b]">
                    @foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                </div>
            @endif

            @if($exists)
                <p class="mb-6 p-4 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700">
                    Email {{ $invite->email }} sudah terdaftar.
                    <a href="{{ route('login') }}" class="text-[#206bc4] font-semibold hover:underline">Masuk dulu</a>,
                    lalu buka tautan ini lagi untuk bergabung.
                </p>
            @else
                <form method="POST" action="{{ route('invitations.accept.store', $token ?? request()->route('token')) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Nama lengkap</label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                               class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Buat password</label>
                        <input type="password" name="password" required
                               class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Ulangi password</label>
                        <input type="password" name="password_confirmation" required
                               class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl outline-none">
                    </div>
                    <button type="submit" class="w-full py-3.5 bg-[#206bc4] text-white font-semibold rounded-lg min-h-[48px]">
                        Terima &amp; buat akun
                    </button>
                </form>
            @endif
        </div>
    </div>
</body>
</html>
