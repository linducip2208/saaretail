@php($brandName = \App\Services\BrandService::name())
@php($logoUrl = \App\Models\SystemSetting::getLogoUrl())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Toko — {{ $brandName }}</title>
    @vite('resources/css/portal.css')
</head>
<body class="font-sans bg-slate-50 antialiased">
    <div class="min-h-screen flex items-center justify-center p-8">
        <div class="w-full max-w-md">
            <h1 class="text-4xl font-extrabold text-slate-900 mb-2">Pilih Toko</h1>
            <p class="text-slate-500 mb-8">Halo, {{ $user->name }} — akun Anda terdaftar di {{ $memberships->count() }} toko.</p>

            @if ($errors->any())
                <div class="mb-6 p-4 bg-[#d63939]/8 border border-red-200 rounded-xl text-sm text-[#b22b2b]">
                    @foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                </div>
            @endif

            <div class="space-y-3">
                @foreach($memberships as $m)
                <form method="POST" action="{{ route('tenant.pick.store') }}">
                    @csrf
                    <input type="hidden" name="tenant_id" value="{{ $m->tenant->getKey() }}">
                    <button type="submit" class="w-full text-left p-4 bg-white border border-slate-200 rounded-xl hover:border-[#206bc4] hover:shadow-sm transition">
                        <div class="font-bold text-slate-800">{{ $m->tenant->company_name }}</div>
                        <div class="text-xs text-slate-500 mt-1">Peran: {{ $m->role }} · Langganan: {{ $m->tenant->subscription_status }}</div>
                    </button>
                </form>
                @endforeach
            </div>

            <form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">
                @csrf
                <button class="text-sm text-slate-500 hover:underline">Bukan Anda? Keluar</button>
            </form>
        </div>
    </div>
</body>
</html>
