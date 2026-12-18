@extends('saas.layout')
@section('title', 'Finalization Readiness — SAAS CORE')
@section('content')
<div class="top">
    <h1>Finalization Readiness (100/100 Evidence)</h1>
    <a href="{{ route('saas.readiness', ['format' => 'json']) }}" target="_blank">JSON</a>
</div>
<p class="mut">Pemeriksaan read-only dari konfigurasi, skema, data MySQL/tenant, backup, dan daftar blocker. Skor di bawah adalah skor aktual berbasis bukti — tidak ada nilai 100 tanpa verifikasi.</p>

<div class="grid">
    <div class="card stat"><div class="n">{{ $report['summary']['OK'] }}</div><div class="l">OK</div></div>
    <div class="card stat"><div class="n">{{ $report['summary']['WARN'] }}</div><div class="l">WARN</div></div>
    <div class="card stat"><div class="n">{{ $report['summary']['FAIL'] }}</div><div class="l">FAIL</div></div>
    <div class="card stat"><div class="n">{{ $report['summary']['blockers_total'] }}</div><div class="l">Blocker/TODO</div></div>
</div>

<div class="card">
    <h2>Pemeriksaan Sistem ({{ $report['summary']['checks_total'] }} item)</h2>
    <p class="mut">Generated: {{ $report['generated_at'] }}</p>
    @php($groups = collect($report['checks'])->groupBy('group'))
    @foreach($groups as $group => $checks)
    <h3 style="font-size:14px;margin:14px 0 6px">{{ $group }}</h3>
    <table>
        <thead><tr><th>Item</th><th>Status</th><th>Detail</th></tr></thead>
        <tbody>
        @foreach($checks as $c)
        <tr>
            <td><strong>{{ $c['item'] }}</strong></td>
            <td><span class="badge {{ $c['status'] === 'OK' ? 'ok' : ($c['status'] === 'FAIL' ? 'bad' : 'warn') }}">{{ $c['status'] }}</span></td>
            <td class="mut">{{ $c['detail'] }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
    @endforeach
</div>

<div class="card">
    <h2>Tenant Aktif &amp; Status Akses</h2>
    <table>
        <thead><tr><th>Tenant</th><th>Status</th><th>Langganan</th><th>Trial s.d.</th><th>Subscription Aktif</th><th>POS Retail</th><th>DB Tenant</th></tr></thead>
        <tbody>
        @forelse($report['tenants'] as $t)
        <tr>
            <td><code>{{ $t['slug'] }}</code></td>
            <td><span class="badge {{ $t['status'] === 'active' ? 'ok' : 'warn' }}">{{ $t['status'] }}</span></td>
            <td>{{ $t['subscription_status'] ?? '-' }}</td>
            <td class="mut">{{ $t['trial_ends_at'] ?? '-' }}</td>
            <td><span class="badge {{ $t['subscription_active'] ? 'ok' : 'bad' }}">{{ $t['subscription_active'] ? 'aktif' : 'nonaktif' }}</span></td>
            <td><span class="badge {{ $t['has_pos_retail'] ? 'ok' : 'bad' }}">{{ $t['has_pos_retail'] ? 'enabled' : 'missing' }}</span></td>
            <td><span class="badge {{ $t['db_ok'] ? 'ok' : 'bad' }}">{{ $t['db_ok'] ? 'OK' : $t['db_note'] }}</span></td>
        </tr>
        @empty
        <tr><td colspan="7" class="mut">Belum ada tenant.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Skor Fitur Aktual ({{ $report['summary']['features_total'] }} fitur)</h2>
    <table>
        <thead><tr><th>ID</th><th>Modul</th><th>Skor</th><th>Status</th><th>Bukti</th></tr></thead>
        <tbody>
        @foreach($report['features'] as $f)
        <tr>
            <td class="mut">{{ $f['id'] }}</td>
            <td><strong>{{ $f['module'] }}</strong></td>
            <td><strong>{{ $f['score'] }}</strong>/100</td>
            <td><span class="badge {{ $f['score'] >= 80 ? 'ok' : ($f['score'] >= 50 ? 'warn' : 'bad') }}">{{ $f['status'] }}</span></td>
            <td class="mut">{{ $f['evidence'] }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Blocker &amp; TODO Finalisasi</h2>
    <table>
        <thead><tr><th>ID</th><th>Item</th><th>Status</th><th>Detail / syarat penutup</th></tr></thead>
        <tbody>
        @foreach($report['blockers'] as $b)
        <tr>
            <td class="mut">{{ $b['id'] }}</td>
            <td><strong>{{ $b['item'] }}</strong></td>
            <td><span class="badge {{ $b['status'] === 'BLOCKED' ? 'bad' : 'warn' }}">{{ $b['status'] }}</span></td>
            <td class="mut">{{ $b['detail'] }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
    <p class="mut">Referensi: {{ implode(', ', $report['docs']) }}</p>
</div>
@endsection
