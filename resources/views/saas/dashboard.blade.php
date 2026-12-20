@extends('saas.layout')
@section('title', 'Dashboard SaaS')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Dashboard SaaS</h1>
        <p class="mut" style="margin:2px 0 0">Ringkasan platform SAAS CORE: tenant, langganan, pendapatan, adopsi produk, dan kesehatan layanan.</p>
    </div>
    @if(auth('saas')->user()->hasPermission('tenants.view'))
    <a class="btn sec" href="{{ route('saas.tenants') }}"><i class="ki-filled ki-office-bag"></i> Tenant</a>
    @endif
    @if(auth('saas')->user()->hasPermission('billing.view'))
    <a class="btn sec" href="{{ route('saas.billing') }}"><i class="ki-filled ki-cheque"></i> Billing</a>
    @endif
</div>

@if($isSuper)
<div class="grid-2">
    <div class="card">
        <h2>Kesehatan server DB (TCP)</h2>
        <div class="table-responsive">
        <table>
            <thead><tr><th>Server</th><th>Host</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($servers as $s)
            <tr>
                <td><strong>{{ $s->name }}</strong></td>
                <td><code>{{ $s->host }}:{{ $s->port }}</code></td>
                <td><span class="badge {{ $s->reachable ? 'ok' : 'bad' }}">{{ $s->reachable ? 'terjangkau' : 'tidak terjangkau' }}</span></td>
            </tr>
            @empty
            <tr><td colspan="3" class="mut">Belum ada server DB terdaftar.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
    <div class="card">
        <h2>Monitoring sistem</h2>
        <div class="table-responsive">
        <table>
            <tbody>
            <tr><td>Queue driver</td><td><code>{{ $queueDriver }}</code></td></tr>
            <tr><td>Failed queue jobs</td><td>{{ $failedQueueJobs }}</td></tr>
            <tr><td>Job provisioning menunggu/berjalan</td><td>{{ $pendingJobs }}</td></tr>
            <tr><td>Job provisioning gagal</td><td>{{ $tenantsFailed }}</td></tr>
            <tr><td>Event keamanan 24 jam</td><td>{{ $securityEvents24h }}</td></tr>
            <tr><td>Tenant dengan folder backup</td><td>{{ $backupTenants }}</td></tr>
            <tr><td>Maintenance mode</td><td><span class="badge {{ $maintenanceMode ? 'warn' : 'ok' }}">{{ $maintenanceMode ? 'AKTIF' : 'nonaktif' }}</span></td></tr>
            </tbody>
        </table>
        </div>
    </div>
</div>
@if($failedJobs->isNotEmpty())
<div class="card" style="border-color:color-mix(in oklab, #dc2626 35%, var(--border))">
    <h2>Provisioning gagal (butuh aksi)</h2>
    <div class="table-responsive">
    <table>
        <thead><tr><th>Job</th><th>Tenant</th><th>Error</th><th></th></tr></thead>
        <tbody>
        @foreach($failedJobs as $j)
        <tr>
            <td>{{ $j->id }}</td>
            <td>{{ $j->tenant?->slug }}</td>
            <td class="mut">{{ \Illuminate\Support\Str::limit($j->last_error, 80) }}</td>
            <td><a href="{{ route('saas.tenants.show', $j->tenant_id) }}">Lihat</a></td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endif
@endif

<div class="grid">
    <div class="card stat"><div class="n">{{ $tenantsTotal }}</div><div class="l">Total tenant</div></div>
    <div class="card stat"><div class="n">{{ $tenantsActive }}</div><div class="l">Tenant aktif</div></div>
    <div class="card stat"><div class="n">{{ $tenantsTrial }}</div><div class="l">Trial</div></div>
    <div class="card stat"><div class="n">{{ $tenantsSuspended }}</div><div class="l">Suspended</div></div>
    <div class="card stat"><div class="n">{{ $tenantsExpired }}</div><div class="l">Expired</div></div>
    <div class="card stat"><div class="n">{{ $tenantsArchived }}</div><div class="l">Archived</div></div>
    <div class="card stat"><div class="n">{{ $activeSubscriptions }}</div><div class="l">Langganan aktif</div></div>
    <div class="card stat"><div class="n">{{ $totalUsers }}</div><div class="l">Total user (direktori)</div></div>
    <div class="card stat"><div class="n">{{ $totalBranches }}</div><div class="l">Total cabang (snapshot bulan ini)</div></div>
    <div class="card stat"><div class="n">{{ $plansActive }}</div><div class="l">Plan aktif</div></div>
    <div class="card stat"><div class="n">Rp{{ number_format($mrr) }}</div><div class="l">MRR</div></div>
    <div class="card stat"><div class="n">Rp{{ number_format($arr) }}</div><div class="l">ARR</div></div>
    <div class="card stat"><div class="n">Rp{{ number_format($revenuePaid) }}</div><div class="l">Total pendapatan lunas</div></div>
    <div class="card stat"><div class="n">Rp{{ number_format($outstanding) }}</div><div class="l">Outstanding ({{ $invoicesPending }} invoice)</div></div>
    <div class="card stat"><div class="n">{{ $failedPayments }}</div><div class="l">Pembayaran gagal</div></div>
    <div class="card stat"><div class="n">{{ $churnCount }}</div><div class="l">Churn (cancelled/expired/suspended)</div></div>
</div>

<div class="grid-2">
    <div class="card">
        <h2>Pertumbuhan tenant (6 bulan)</h2>
        <div class="table-responsive">
        <table>
            <thead><tr><th>Bulan</th><th>Tenant baru</th></tr></thead>
            <tbody>
            @forelse($growth as $month => $count)
            <tr><td>{{ $month }}</td><td><strong>{{ $count }}</strong></td></tr>
            @empty
            <tr><td colspan="2" class="mut">Belum ada data pertumbuhan.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
    <div class="card">
        <h2>Adopsi produk</h2>
        <div class="table-responsive">
        <table>
            <thead><tr><th>Produk</th><th>Tenant aktif</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($productAdoption as $p)
            <tr>
                <td>{{ $p->name }} <code>{{ $p->slug }}</code></td>
                <td>{{ $p->enabled_count }}</td>
                <td><span class="badge {{ $p->isAvailable() ? 'ok' : 'warn' }}">{{ $p->status }}</span></td>
            </tr>
            @empty
            <tr><td colspan="3" class="mut">Belum ada produk.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>

<div class="card">
    <h2>Tenant terbaru</h2>
    <div class="table-responsive">
    <table>
        <thead><tr><th>Perusahaan</th><th>ID Toko</th><th>Status</th><th>Provisioned</th><th></th></tr></thead>
        <tbody>
        @forelse($recentTenants as $t)
        <tr>
            <td><strong>{{ $t->company_name }}</strong></td>
            <td><code>{{ $t->slug }}</code></td>
            <td><span class="badge {{ $t->status === 'active' ? 'ok' : ($t->status === 'pending' ? 'warn' : 'bad') }}">{{ $t->status }}</span></td>
            <td class="mut">{{ $t->provisioned_at?->toDateTimeString() ?? '-' }}</td>
            <td><a href="{{ route('saas.tenants.show', $t->getKey()) }}">Lihat</a></td>
        </tr>
        @empty
        <tr><td colspan="5" class="mut">Belum ada tenant.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
