<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pesan di Meja {{ $table['name'] }} — {{ $tenantName }}</title>
<style>
body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Arial,sans-serif;background:#f6f8fb;color:#0f172a}
.wrap{max-width:640px;margin:0 auto;padding:16px}
.hero{background:#1d4ed8;color:#fff;border-radius:14px;padding:16px 18px;margin-bottom:14px}
.hero h1{margin:0;font-size:20px}.hero p{margin:4px 0 0;opacity:.9;font-size:13px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:14px;margin-bottom:14px}
.cat{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#64748b;margin:12px 0 6px}
.item{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #f1f5f9;align-items:center}
.item:last-child{border-bottom:0}
.item strong{display:block;font-size:14px}.item small{color:#64748b}
.qty{width:76px;padding:6px 8px;border:1px solid #cbd5e1;border-radius:8px;text-align:right;font-size:14px}
.btn{display:inline-block;width:100%;padding:12px 16px;border:0;border-radius:10px;background:#1d4ed8;color:#fff;font-size:15px;font-weight:600;cursor:pointer}
.alert{padding:10px 12px;border-radius:10px;margin-bottom:12px;font-size:13px}
.ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
.err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.muted{color:#64748b;font-size:12px}
</style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <h1>{{ $tenantName }}</h1>
        <p>Self-order &middot; {{ $table['name'] }} ({{ $table['code'] }}) &middot; Area {{ $table['area'] ?? '-' }}</p>
    </div>

    @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ $actionUrl }}">
        @csrf
        <div class="card">
            <div class="item">
                <div><strong>Jumlah tamu</strong><small>Perkiraan jumlah orang di meja</small></div>
                <input class="qty" type="number" name="guests" min="1" max="50" value="{{ old('guests', 2) }}">
            </div>
        </div>
        <div class="card">
            @php $lastCat = null; @endphp
            @forelse($menu as $m)
                @if($lastCat !== ($m['category_name'] ?? 'Lainnya'))
                    @php $lastCat = $m['category_name'] ?? 'Lainnya'; @endphp
                    <div class="cat">{{ $lastCat }}</div>
                @endif
                <div class="item">
                    <div>
                        <strong>{{ $m['name'] }}</strong>
                        <small>Rp{{ number_format((int) $m['price'], 0, ',', '.') }}</small>
                    </div>
                    <input class="qty" type="number" name="qty[{{ $m['id'] }}]" min="0" max="99" value="{{ old('qty.'.$m['id'], 0) }}" aria-label="Jumlah {{ $m['name'] }}">
                </div>
            @empty
                <p class="muted">Menu belum tersedia.</p>
            @endforelse
        </div>
        <button class="btn" type="submit" @if($menu === []) disabled @endif>Kirim Pesanan</button>
        <p class="muted" style="text-align:center;margin-top:10px">Harga sudah termasuk service &amp; pajak sesuai aplikasi. Pesanan diproses setelah dikirim.</p>
    </form>
</div>
</body>
</html>
