@extends('app.layout')
@section('title','Status Lisensi')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item">Website</li>
            <li class="breadcrumb-item active" aria-current="page">Status lisensi</li>
        </ol></nav>
        <h1 class="page-title">Status lisensi</h1>
        <p class="page-subtitle">1 lisensi = 1 domain = 1 instalasi = 1 brand.</p>
    </div>
</div>

@if(session('success'))
<div class="alert-strip is-success mb-4"><i class="bi bi-check-circle"></i><span class="small">{{ session('success') }}</span></div>
@endif

<div class="card">
    <div class="card-header"><div><h2 class="card-title">Detail lisensi</h2><p class="card-subtitle">Domain: <code>{{ $domain }}</code></p></div></div>
    <div class="card-body">
        <ul class="legend-list">
            <li><span>Status</span><strong>
                @if($payload)
                <span class="badge bg-success">AKTIF</span>
                @else
                <span class="badge bg-danger">BELUM PAIRING / TIDAK VALID</span>
                @endif
            </strong></li>
            @if($payload)
            <li><span>Installation ID</span><strong class="font-monospace small">{{ $payload['data']['installation_id'] ?? '—' }}</strong></li>
            <li><span>Berlaku hingga</span><strong>{{ $payload['data']['expires_at'] ?? '—' }}</strong></li>
            @endif
            <li><span>Heartbeat terakhir</span><strong>{{ $heartbeat['last'] ? date('Y-m-d H:i:s', $heartbeat['last']) : '—' }}</strong></li>
            <li><span>Offline sejak</span><strong>{{ $heartbeat['offline_since'] ? date('Y-m-d H:i:s', $heartbeat['offline_since']) : '—' }}</strong></li>
        </ul>
        <p class="text-muted small mt-3">Kasir tetap berjalan offline selama grace period ({{ (int) ($heartbeat['grace'] ?? 604800) / 86400 }} hari) bila server lisensi tidak terjangkau. Pindah domain = pairing ulang.</p>
        <form method="POST" action="{{ route('website.license.deactivate') }}" onsubmit="return confirm('Nonaktifkan lisensi? Aplikasi akan meminta pairing ulang.')">
            @csrf
            <button type="submit" class="btn btn-danger"><i class="bi bi-key"></i>Nonaktifkan lisensi</button>
        </form>
    </div>
</div>
@endsection
