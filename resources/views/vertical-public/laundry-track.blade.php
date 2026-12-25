<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Status Order {{ $order['number'] }} — {{ $tenantName }}</title>
<style>
body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Arial,sans-serif;background:#f6f8fb;color:#0f172a}
.wrap{max-width:600px;margin:0 auto;padding:16px}
.hero{background:#0e7490;color:#fff;border-radius:14px;padding:16px 18px;margin-bottom:14px}
.hero h1{margin:0;font-size:20px}.hero p{margin:4px 0 0;opacity:.9;font-size:13px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:14px 16px;margin-bottom:14px}
.status{display:inline-block;background:#ecfeff;color:#155e75;border:1px solid #a5f3fc;border-radius:999px;padding:4px 10px;font-weight:700;font-size:13px}
.row{display:flex;justify-content:space-between;gap:12px;padding:6px 0;font-size:14px;border-bottom:1px solid #f1f5f9}
.row:last-child{border-bottom:0}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{padding:7px 4px;border-bottom:1px solid #f1f5f9;text-align:left}
td.num,th.num{text-align:right}
.steps{list-style:none;margin:0;padding:0}
.steps li{display:flex;justify-content:space-between;gap:8px;padding:7px 0;border-bottom:1px solid #f1f5f9;font-size:13px}
.steps li:last-child{border-bottom:0}
.muted{color:#64748b;font-size:12px}
</style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <h1>{{ $tenantName }}</h1>
        <p>Status Order Laundry &middot; {{ $order['number'] }}</p>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
            <span style="font-size:14px">Status saat ini</span>
            <span class="status">{{ strtoupper($order['status']) }}</span>
        </div>
        <div style="margin-top:10px">
            <div class="row"><span>Total</span><strong>Rp{{ number_format((int) $order['total'], 0, ',', '.') }}</strong></div>
            <div class="row"><span>Sudah dibayar / deposit</span><span>Rp{{ number_format((int) $order['deposit'], 0, ',', '.') }}</span></div>
            <div class="row"><span>Sisa pembayaran</span><strong>Rp{{ number_format((int) $order['remaining'], 0, ',', '.') }}</strong></div>
            <div class="row"><span>Express</span><span>{{ $order['is_express'] ? 'Ya' : 'Tidak' }}</span></div>
            <div class="row"><span>Pickup / delivery</span><span>{{ $order['pickup_delivery'] ? 'Ya' : 'Tidak' }}</span></div>
        </div>
    </div>

    <div class="card">
        <h2 style="margin:0 0 8px;font-size:16px">Rincian Layanan</h2>
        <table>
            <tr><th>Layanan</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Subtotal</th></tr>
            @foreach($items as $it)
            <tr>
                <td>{{ $it['name'] }}</td>
                <td class="num">{{ rtrim(rtrim(number_format((float) $it['quantity'], 2, '.', ''), '0'), '.') }}</td>
                <td class="num">Rp{{ number_format((int) $it['unit_price'], 0, ',', '.') }}</td>
                <td class="num">Rp{{ number_format((int) $it['amount'], 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </table>
    </div>

    @php
        $stages = ['received' => 'Diterima', 'washing' => 'Dicuci', 'drying' => 'Dikeringkan', 'ironing' => 'Disetrika', 'packing' => 'Dikemas', 'qc' => 'QC', 'ready' => 'Siap', 'delivered' => 'Diantar', 'picked_up' => 'Diambil', 'paid' => 'Lunas'];
        $reached = collect($histories)->pluck('to_status')->all();
        $currentIndex = array_search($order['status'], array_keys($stages), true);
    @endphp
    <div class="card">
        <h2 style="margin:0 0 8px;font-size:16px">Tahapan Proses</h2>
        <div style="display:flex;flex-wrap:wrap;gap:6px">
            @foreach($stages as $key => $label)
                @php
                    $idx = array_search($key, array_keys($stages), true);
                    $done = in_array($key, $reached, true);
                    $current = $key === $order['status'];
                @endphp
                <span style="font-size:12px;padding:4px 8px;border-radius:999px;border:1px solid {{ $current ? '#0e7490' : ($done ? '#a5f3fc' : '#e2e8f0') }};background:{{ $current ? '#0e7490' : ($done ? '#ecfeff' : '#f8fafc') }};color:{{ $current ? '#fff' : ($done ? '#155e75' : '#94a3b8') }}">{{ $label }}</span>
            @endforeach
        </div>
    </div>

    <div class="card">
        <h2 style="margin:0 0 8px;font-size:16px">Riwayat Proses</h2>
        <ul class="steps">
            @foreach($histories as $h)
            <li>
                <span>{{ strtoupper($h['to_status']) }} @if(! empty($h['notes']))<span class="muted">— {{ $h['notes'] }}</span>@endif</span>
                <span class="muted">{{ $h['created_at'] }}</span>
            </li>
            @endforeach
        </ul>
    </div>
    <p class="muted" style="text-align:center">Simpan link ini untuk memantau status order Anda.</p>
</div>
</body>
</html>
