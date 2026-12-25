<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Persetujuan Estimasi {{ $wo['number'] }} — {{ $tenantName }}</title>
<style>
body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Arial,sans-serif;background:#f6f8fb;color:#0f172a}
.wrap{max-width:640px;margin:0 auto;padding:16px}
.hero{background:#0f172a;color:#fff;border-radius:14px;padding:16px 18px;margin-bottom:14px}
.hero h1{margin:0;font-size:20px}.hero p{margin:4px 0 0;opacity:.85;font-size:13px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:14px 16px;margin-bottom:14px}
.row{display:flex;justify-content:space-between;gap:12px;padding:6px 0;font-size:14px;border-bottom:1px solid #f1f5f9}
.row:last-child{border-bottom:0}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{padding:7px 4px;border-bottom:1px solid #f1f5f9;text-align:left}
td.num,th.num{text-align:right}
.total{font-size:18px;font-weight:700;text-align:right;margin-top:10px}
.alert{padding:10px 12px;border-radius:10px;margin-bottom:12px;font-size:13px}
.ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}.err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.actions{display:flex;gap:10px;margin-top:8px}
.btn{flex:1;padding:12px 16px;border:0;border-radius:10px;font-size:15px;font-weight:600;cursor:pointer}
.approve{background:#059669;color:#fff}.reject{background:#fee2e2;color:#991b1b}
.muted{color:#64748b;font-size:12px}
</style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <h1>{{ $tenantName }}</h1>
        <p>Persetujuan Estimasi Servis &middot; {{ $wo['number'] }}</p>
    </div>

    @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

    <div class="card">
        <div class="row"><span>Pelanggan</span><strong>{{ $wo['customer_name'] ?? '-' }}</strong></div>
        <div class="row"><span>Telepon</span><span>{{ $wo['phone'] ?? '-' }}</span></div>
        <div class="row"><span>Kendaraan</span><strong>{{ $wo['plate_number'] ?? '-' }} &middot; {{ $wo['brand'] ?? '-' }}</strong></div>
        <div class="row"><span>Status</span><strong>{{ $wo['status'] }}</strong></div>
    </div>

    <div class="card">
        <h2 style="margin:0 0 8px;font-size:16px">Rincian Estimasi</h2>
        <table>
            <tr><th>Item</th><th>Tipe</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Subtotal</th></tr>
            @foreach($items as $it)
            <tr>
                <td>{{ $it['name'] }}</td>
                <td>{{ $it['item_type'] === 'part' ? 'Sparepart' : 'Jasa' }}</td>
                <td class="num">{{ $it['quantity'] }}</td>
                <td class="num">Rp{{ number_format((int) $it['unit_price'], 0, ',', '.') }}</td>
                <td class="num">Rp{{ number_format((int) $it['amount'], 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </table>
        <div class="total">Estimasi Total: Rp{{ number_format((int) $wo['estimated_total'], 0, ',', '.') }}</div>
        @if((int) $wo['approved_total'] > 0)
        <p class="muted">Total disetujui: Rp{{ number_format((int) $wo['approved_total'], 0, ',', '.') }}</p>
        @endif
    </div>

    @if($wo['status'] === 'estimated')
    <div class="card">
        <p style="margin:0 0 6px;font-size:14px">Apakah Anda menyetujui estimasi perbaikan di atas?</p>
        <form method="POST" action="{{ $actionUrl }}">
            @csrf
            <div class="actions">
                <button class="btn approve" type="submit" name="decision" value="approve">Setujui</button>
                <button class="btn reject" type="submit" name="decision" value="reject">Tolak</button>
            </div>
        </form>
        <p class="muted" style="margin-top:10px">Setelah disetujui, mekanik akan mulai mengerjakan kendaraan Anda.</p>
    </div>
    @elseif($wo['status'] === 'approved')
    <div class="alert ok">Estimasi sudah disetujui. Terima kasih.</div>
    @elseif($wo['status'] === 'rejected')
    <div class="alert err">Estimasi ditolak.</div>
    @else
    <div class="card"><p class="muted" style="margin:0">Link ini hanya dapat digunakan saat work order berstatus <strong>estimated</strong> (status saat ini: {{ $wo['status'] }}).</p></div>
    @endif
</div>
</body>
</html>
