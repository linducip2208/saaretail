@extends('saas.layout')
@section('title', 'Dashboard Produk & Audit')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Product Management &amp; Application Audit</h1>
        <p class="mut" style="margin:2px 0 0">Pusat pengelolaan seluruh produk POS SAAS CORE. SAAS CORE adalah platform induk; aplikasi POS tetap berdiri sendiri di repository &amp; database masing-masing.</p>
    </div>
    @if(auth('saas')->user()->hasPermission('products.manage'))
    <a class="btn" href="{{ route('saas.products.list') }}"><i class="bi bi-list-ul"></i> Daftar Produk</a>
    @endif
    @if(auth('saas')->user()->hasPermission('products.audit'))
    <a class="btn sec" href="{{ route('saas.audits.create') }}"><i class="bi bi-clipboard2-plus"></i> Audit Baru</a>
    @endif
</div>

<div class="grid">
    <div class="card stat"><div class="n">{{ $totalProducts }}</div><div class="l">Total produk ({{ $platformCount }} platform induk, {{ $relatedCount }} repository terkait)</div></div>
    <div class="card stat"><div class="n">{{ $activeProducts }}</div><div class="l">Produk POS aktif</div></div>
    <div class="card stat"><div class="n">{{ $productionReady }}</div><div class="l">Siap produksi</div></div>
    <div class="card stat"><div class="n">{{ $notAudited }}</div><div class="l">Belum diaudit / NOT AUDITED</div></div>
    <div class="card stat"><div class="n" style="color:{{ $criticalFindings > 0 ? '#dc2626' : '#16a34a' }}">{{ $criticalFindings }}</div><div class="l">Produk dengan temuan kritis (FAIL)</div></div>
    <div class="card stat"><div class="n">{{ $averageReadiness !== null ? $averageReadiness.'/100' : 'N/A' }}</div><div class="l">Rata-rata skor kesiapan</div></div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Skor kesiapan per produk</h2>
        @foreach($products as $p)
        @php($a = $p->latestAudit)
        @php($score = $a?->overall_score)
        @php($st = $a?->overall_status ?? 'not_audited')
        <div class="chart-row">
            <span title="{{ $p->name }}">{{ \Illuminate\Support\Str::limit($p->name, 18) }}</span>
            <div class="chart-track"><div class="chart-fill {{ $st }}" style="width:{{ $score ?? 0 }}%"></div></div>
            <span class="mut">{{ $score !== null ? $score : 'N/A' }}</span>
        </div>
        @endforeach
    </div>
    <div class="card">
        <h2>Rata-rata skor per kategori audit</h2>
        @foreach($categoryStats as $key => $c)
        <div class="chart-row">
            <span title="{{ $c['label'] }}">{{ \Illuminate\Support\Str::limit($c['label'], 20) }}</span>
            <div class="chart-track"><div class="chart-fill {{ $c['status'] }}" style="width:{{ $c['score'] ?? 0 }}%"></div></div>
            <span class="mut">{{ $c['score'] !== null ? $c['score'] : 'N/A' }}</span>
        </div>
        @endforeach
        <p class="mut" style="margin-top:8px">Skor hanya dihitung dari kategori yang memiliki bukti audit; kategori NOT AUDITED tidak diberi skor.</p>
    </div>
</div>

<div class="card">
    <h2>Perbandingan seluruh produk</h2>
    <div class="table-responsive">
    <table>
        <thead><tr><th>Produk</th><th>Repository</th><th>Versi / Framework</th><th>Pengembangan</th><th>Produksi</th><th>Integrasi SAAS CORE</th><th>Skor Kesiapan</th><th>Audit Terakhir</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($products as $p)
        @php($a = $p->latestAudit)
        <tr>
            <td><strong>{{ $p->name }}</strong><br><code>{{ $p->product_code ?? $p->slug }}</code> @if($p->is_platform)<span class="badge">PLATFORM INDUK</span>@endif @if($p->is_related_repository)<span class="badge warn">REPOSITORY TERKAIT</span>@endif</td>
            <td>
                @if($p->repository_url)<a href="{{ $p->repository_url }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://github.com/#', '', $p->repository_url) }}</a>@else<span class="mut">-</span>@endif
                <br><span class="badge {{ $p->repository_visibility === 'public' ? 'ok' : 'muted' }}">{{ $p->repository_visibility }}</span>
                <span class="badge {{ $p->repository_status === 'accessible' ? 'ok' : ($p->repository_status === 'not_synced' ? 'muted' : 'warn') }}">{{ $p->repository_status }}</span>
            </td>
            <td>{{ $p->version ?? '-' }}<br><span class="mut">{{ $p->framework ?? '-' }}</span></td>
            <td><span class="badge {{ $p->development_status === 'stable' ? 'ok' : ($p->development_status === 'archived' ? 'muted' : 'warn') }}">{{ $p->development_status }}</span></td>
            <td><span class="badge {{ in_array($p->production_status, ['ready','live']) ? 'ok' : ($p->production_status === 'maintenance' ? 'warn' : 'muted') }}">{{ $p->production_status }}</span></td>
            <td><span class="badge {{ $p->integration_status === 'integrated' ? 'ok' : ($p->integration_status === 'blocked' ? 'bad' : ($p->integration_status === 'in_progress' ? 'warn' : 'muted')) }}">{{ $p->integration_status }}</span></td>
            <td>
                @if($a && $a->overall_score !== null)
                <strong>{{ $a->overall_score }}/100</strong><br><span class="badge {{ $a->overall_status }}">{{ str_replace('_', ' ', strtoupper($a->overall_status)) }}</span>
                @else
                <span class="badge not_audited">NOT AUDITED</span>
                @endif
            </td>
            <td class="mut">{{ $p->last_audit_at?->format('Y-m-d H:i') ?? '-' }}</td>
            <td><a class="btn sec sm" href="{{ route('saas.products.show', $p->getKey()) }}">Detail</a></td>
        </tr>
        @empty
        <tr><td colspan="9" class="mut">Belum ada produk terdaftar.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

<div class="card">
    <h2>Aktivitas audit terbaru</h2>
    <div class="table-responsive">
    <table>
        <thead><tr><th>Waktu</th><th>Produk</th><th>Judul</th><th>Skor</th><th>Status</th><th>Sumber</th><th>Auditor</th><th></th></tr></thead>
        <tbody>
        @forelse($recentAudits as $a)
        <tr>
            <td class="mut">{{ $a->audited_at?->format('Y-m-d H:i') }}</td>
            <td>{{ $a->product?->name }}</td>
            <td>{{ $a->title }}</td>
            <td>{{ $a->overall_score !== null ? $a->overall_score.'/100' : 'N/A' }}</td>
            <td><span class="badge {{ $a->overall_status }}">{{ str_replace('_', ' ', strtoupper($a->overall_status)) }}</span></td>
            <td class="mut">{{ $a->source }}</td>
            <td class="mut">{{ $a->auditor?->name ?? 'sistem' }}</td>
            <td><a href="{{ route('saas.audits.show', $a->getKey()) }}">Lihat</a></td>
        </tr>
        @empty
        <tr><td colspan="8" class="mut">Belum ada audit. Jalankan audit repository dari detail produk atau buat audit manual.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
