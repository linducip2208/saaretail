<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reservasi Meja — {{ $tenantName }}</title>
@if(!empty($pushPublicKey) && !empty($pushTokenUrl))
<meta name="vapid-public-key" content="{{ $pushPublicKey }}">
<meta name="push-token-url" content="{{ $pushTokenUrl }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
@endif
<style>
body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Arial,sans-serif;background:#f6f8fb;color:#0f172a}
.wrap{max-width:560px;margin:0 auto;padding:16px}
.hero{background:#b45309;color:#fff;border-radius:14px;padding:16px 18px;margin-bottom:14px}
.hero h1{margin:0;font-size:20px}.hero p{margin:4px 0 0;opacity:.9;font-size:13px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:14px 16px;margin-bottom:14px}
label{display:block;font-size:13px;font-weight:600;margin-bottom:10px}
input,textarea,select{width:100%;box-sizing:border-box;padding:9px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px;margin-top:4px}
.btn{display:block;width:100%;padding:12px 16px;border:0;border-radius:10px;background:#b45309;color:#fff;font-size:15px;font-weight:600;cursor:pointer}
.alert{padding:10px 12px;border-radius:10px;margin-bottom:12px;font-size:13px}
.ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}.err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.muted{color:#64748b;font-size:12px}
</style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <h1>{{ $tenantName }}</h1>
        <p>Reservasi Meja Online &middot; pilih meja dan waktu kedatangan Anda.</p>
    </div>

    @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

    @if(!empty($pushPublicKey) && !empty($pushTokenUrl))
    <div class="card" style="padding:12px 16px">
        <button type="button" id="pushEnableBtn" class="btn" style="background:#0f766e;margin-bottom:6px">Aktifkan Notifikasi Perangkat</button>
        <div id="pushStatus" class="muted">Isi email/WhatsApp di form lalu aktifkan notifikasi agar update reservasi langsung masuk ke perangkat Anda.</div>
    </div>
    @endif

    <form method="POST" action="{{ $actionUrl }}">
        @csrf
        <div class="card">
            <label>Nama lengkap *<input name="customer_name" required maxlength="190" value="{{ old('customer_name') }}"></label>
            <label>Nomor WhatsApp / telepon<input name="phone" maxlength="40" value="{{ old('phone') }}" placeholder="0812..."></label>
            <label>Email (untuk konfirmasi)<input type="email" name="email" maxlength="190" value="{{ old('email') }}" placeholder="nama@email.com"></label>
            <label>Jumlah tamu *<input type="number" name="party_size" required min="1" max="50" value="{{ old('party_size', 2) }}"></label>
        </div>
        <div class="card">
            <label>Pilih meja (opsional)
                <select name="table_id">
                    <option value="">Tanpa preferensi meja</option>
                    @foreach($tables as $t)
                    <option value="{{ $t['id'] }}" @selected((string) old('table_id') === (string) $t['id'])>{{ $t['code'] }} - {{ $t['name'] }} ({{ $t['area'] ?? '-' }}, kapasitas {{ $t['capacity'] }})</option>
                    @endforeach
                </select>
            </label>
            <label>Tanggal kedatangan *<input type="date" name="reserved_date" required value="{{ old('reserved_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}"></label>
            <label>Jam kedatangan *<input type="time" name="reserved_time" required value="{{ old('reserved_time', '19:00') }}"></label>
            <label>Catatan<input name="notes" maxlength="500" value="{{ old('notes') }}" placeholder="Ulang tahun, alergi, meja outdoor..."></label>
        </div>
        <button class="btn" type="submit" @if($tables === []) disabled @endif>Kirim Reservasi</button>
        <p class="muted" style="text-align:center;margin-top:10px">Reservasi dikonfirmasi oleh tim kami. Meja ditahan setelah konfirmasi.</p>
    </form>
</div>
@if(!empty($pushPublicKey) && !empty($pushTokenUrl))
<script nonce="{{ csp_nonce() }}" src="{{ asset('app-assets/js/vertical-push.js') }}"></script>
@endif
</body>
</html>
