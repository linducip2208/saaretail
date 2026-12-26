<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>QR Meja {{ $table['code'] }} — {{ $tenantName }}</title>
<style>
body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Arial,sans-serif;background:#f6f8fb;color:#0f172a}
.wrap{max-width:520px;margin:0 auto;padding:20px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;text-align:center}
h1{margin:0 0 4px;font-size:22px}p{margin:4px 0 0;color:#475569;font-size:13px}
.qr{width:260px;height:260px;margin:18px auto;display:block}
.btn{display:inline-block;padding:10px 16px;border:0;border-radius:10px;background:#1d4ed8;color:#fff;font-weight:600;cursor:pointer;text-decoration:none}
.url{word-break:break-all;font-size:11px;color:#64748b;margin-top:10px}
@media print{body{background:#fff}.no-print{display:none}.card{border:0}}
</style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>{{ $tenantName }}</h1>
        <p>Scan untuk pesan dari <strong>{{ $table['name'] }} ({{ $table['code'] }})</strong></p>
        <img class="qr" src="{{ $qrDataUri }}" alt="QR Meja {{ $table['code'] }}">
        <div class="no-print">
            <a class="btn" href="{{ $orderUrl }}" target="_blank" rel="noopener">Buka Halaman Pesan</a>
        </div>
        <div class="url">{{ $orderUrl }}</div>
    </div>
</div>
</body>
</html>
