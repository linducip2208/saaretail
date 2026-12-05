@extends('saas.layout')
@section('title', 'Tenant '.$tenant->slug)
@section('content')
<h1>{{ $tenant->company_name }} <span class="badge {{ $tenant->status === 'active' ? 'ok' : 'warn' }}">{{ $tenant->status }}</span></h1>
<p class="mut"><code>{{ $tenant->slug }}</code> · DB <code>{{ $tenant->database_name }}</code> (user DB: <code>{{ $tenant->connection?->username }}</code> — password tidak pernah ditampilkan)</p>
<div class="nav">
<form class="inline" method="POST" action="{{ route('saas.tenants.retry', $tenant->getKey()) }}">@csrf<button class="btn sec" type="submit">Ulangi provisioning</button></form>
@if($tenant->status !== 'suspended')
<form class="inline" method="POST" action="{{ route('saas.tenants.suspend', $tenant->getKey()) }}">@csrf<input type="hidden" name="reason" value="Suspended via panel"><button class="btn danger" type="submit" onclick="return confirm('Suspend tenant? Data tetap utuh.')">Suspend</button></form>
@else
<form class="inline" method="POST" action="{{ route('saas.tenants.reactivate', $tenant->getKey()) }}">@csrf<button class="btn" type="submit">Aktifkan kembali</button></form>
@endif
</div>
<div class="card"><h2>Domain</h2>
<table><tr><th>Domain</th><th>Primer</th><th>Terverifikasi</th></tr>
@foreach($tenant->domains as $d)<tr><td><code>{{ $d->domain }}</code></td><td>{{ $d->is_primary ? 'Ya' : '-' }}</td><td>{{ $d->verified ? 'Ya' : '-' }}</td></tr>@endforeach</table></div>
<div class="card"><h2>Langganan</h2>
<table><tr><th>Plan</th><th>Siklus</th><th>Status</th><th>Trial s.d.</th><th>Periode s.d.</th></tr>
@foreach($tenant->subscriptions as $s)<tr><td>{{ $s->plan?->name }}</td><td>{{ $s->billing_cycle }}</td><td>{{ $s->status }}</td><td>{{ $s->trial_ends_at }}</td><td>{{ $s->current_period_ends_at }}</td></tr>@endforeach</table>
<form method="POST" action="{{ route('saas.tenants.subscription', $tenant->getKey()) }}">@csrf
<label>Ganti plan</label>
<select name="plan_slug">@foreach(\App\Models\Saas\Plan::where('active', true)->get() as $p)<option value="{{ $p->slug }}">{{ $p->name }}</option>@endforeach</select>
<select name="billing_cycle"><option value="monthly">Bulanan</option><option value="yearly">Tahunan</option></select>
<button class="btn sec" type="submit">Simpan langganan</button></form></div>
<div class="card"><h2>Pemakaian vs batas plan</h2>
<table><tr><th>Metrik</th><th>Pakai</th><th>Batas</th><th>Status</th></tr>
@foreach($report as $r)<tr><td>{{ $r['label'] }}</td><td>{{ $r['value'] }}</td><td class="mut">{{ $r['limit'] }}</td><td>{{ $r['over'] ? '⚠ lewat batas' : 'OK' }}</td></tr>@endforeach</table>
<p class="mut">Snapshot harian <code>saas:collect-usage</code> (01:15). Transaksi & storage ditegakkan otomatis (402); outlet & user ditolak saat tambah.</p></div>
<div class="card"><h2>Status backup</h2>
@php($backups = array_slice(array_reverse(glob(storage_path('app/backups/'.$tenant->slug.'/*.sql.gz*')) ?: []), 0, 5))
@if(empty($backups))<p class="mut">Belum ada backup. Jalankan <code>php artisan saas:backup-tenant {{ $tenant->slug }}</code>.</p>
@else<table><tr><th>File</th><th>Ukuran</th><th>Waktu</th></tr>
@foreach($backups as $b)<tr><td><code>{{ basename($b) }}</code></td><td class="mut">{{ number_format(filesize($b)) }} byte</td><td class="mut">{{ date('Y-m-d H:i', filemtime($b)) }}</td></tr>@endforeach</table>@endif</div>
<div class="card"><h2>Provisioning</h2>
@foreach($tenant->provisioningJobs as $j)
<p><strong>Job {{ $j->id }}</strong> — <span class="badge">{{ $j->status }}</span> <span class="mut">{{ $j->last_error }}</span></p>
<ul>@foreach($j->logs as $l)<li class="mut">{{ $l->step }}: {{ $l->status }} {{ $l->detail }}</li>@endforeach</ul>
@endforeach</div>
<div class="card"><h2>Status migrasi tenant</h2>
<p class="mut">{{ $migrations->where('status', 'migrated')->count() }} sukses, {{ $migrations->where('status', 'failed')->count() }} gagal.</p></div>
<div class="card"><h2>Aktivitas ({{ $tenant->statuses->count() }})</h2>
<ul>@foreach($tenant->statuses as $s)<li class="mut">{{ $s->created_at }} — {{ $s->status }}: {{ $s->reason }}</li>@endforeach</ul></div>
@endsection
