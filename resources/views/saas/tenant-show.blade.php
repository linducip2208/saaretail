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
@if($tenant->status !== 'archived' && $tenant->status !== 'deletion_pending')
<form class="inline" method="POST" action="{{ route('saas.tenants.archive', $tenant->getKey()) }}">@csrf<input type="hidden" name="reason" value="Diarsipkan via panel"><button class="btn sec" type="submit" onclick="return confirm('Arsipkan tenant? Data tetap tersimpan.')">Arsipkan</button></form>
@endif
@if($tenant->status === 'archived')
<form class="inline" method="POST" action="{{ route('saas.tenants.deletion', $tenant->getKey()) }}">@csrf<input type="hidden" name="reason" value="Diajukan via panel"><button class="btn danger" type="submit" onclick="return confirm('Ajukan penghapusan tenant?')">Ajukan penghapusan</button></form>
@endif
</div>
<div class="card"><h2>Profil Perusahaan</h2>
<form method="POST" action="{{ route('saas.tenants.profile', $tenant->getKey()) }}">@csrf
<div class="grid">
<div><label>Nama perusahaan</label><input name="company_name" value="{{ $tenant->company_name }}" required></div>
<div><label>Nama legal</label><input name="legal_name" value="{{ $tenant->legal_name }}"></div>
<div><label>NPWP / Tax ID</label><input name="tax_id" value="{{ $tenant->tax_id }}"></div>
<div><label>Jenis bisnis</label><input name="business_type" value="{{ $tenant->business_type }}"></div>
<div><label>Telepon</label><input name="phone" value="{{ $tenant->phone }}"></div>
<div><label>Website</label><input name="website_url" value="{{ $tenant->website_url }}"></div>
<div><label>Provinsi</label><input name="province" value="{{ $tenant->province }}"></div>
<div><label>Kota</label><input name="city" value="{{ $tenant->city }}"></div>
<div><label>Kecamatan</label><input name="district" value="{{ $tenant->district }}"></div>
<div><label>Kode pos</label><input name="postal_code" value="{{ $tenant->postal_code }}"></div>
<div><label>Timezone</label><input name="timezone" value="{{ $tenant->timezone ?: 'Asia/Jakarta' }}"></div>
<div><label>Email billing</label><input type="email" name="billing_email" value="{{ $tenant->billing_email }}"></div>
</div>
<label>Alamat perusahaan</label><textarea name="address" rows="2">{{ $tenant->address }}</textarea>
<label>Alamat billing</label><textarea name="billing_address" rows="2">{{ $tenant->billing_address }}</textarea>
<button class="btn" type="submit">Simpan profil</button></form></div>

<div class="card"><h2>Produk &amp; Entitlement</h2>
<table><tr><th>Produk</th><th>Status</th><th>Sumber</th><th></th></tr>
@foreach($availableProducts as $p)
@php($ent = $tenant->productEntitlements->firstWhere('product_id', $p->getKey()))
<tr><td>{{ $p->name }} <code class="mut">{{ $p->slug }}</code></td>
<td><span class="badge {{ $ent && $ent->isEnabled() ? 'ok' : '' }}">{{ $ent ? $ent->status : 'belum aktif' }}</span></td>
<td class="mut">{{ $ent?->source ?? '-' }}</td>
<td>
@if($ent && $ent->isEnabled())
<form class="inline" method="POST" action="{{ route('saas.tenants.products.deactivate', [$tenant->getKey(), $p->getKey()]) }}">@csrf @method('DELETE')<button class="btn sec" type="submit">Nonaktifkan</button></form>
@else
<form class="inline" method="POST" action="{{ route('saas.tenants.products.activate', $tenant->getKey()) }}">@csrf<input type="hidden" name="product_slug" value="{{ $p->slug }}"><button class="btn" type="submit">Aktifkan</button></form>
@endif
</td></tr>
@endforeach</table></div>
<div class="card"><h2>Lisensi</h2>
<table><tr><th>Produk</th><th>Status</th><th>Perangkat</th><th>Kedaluwarsa</th></tr>
@forelse($tenant->licenses as $l)
<tr><td>{{ $l->product?->name }}</td><td><span class="badge {{ $l->isUsable() ? 'ok' : 'bad' }}">{{ $l->status }}</span></td>
<td class="mut">{{ $l->devices->whereNull('revoked_at')->count() }}/{{ $l->device_limit }}</td>
<td class="mut">{{ $l->expires_at?->toDateString() ?? '-' }}</td></tr>
@empty<tr><td colspan="4" class="mut">Belum ada lisensi.</td></tr>
@endforelse</table>
<form method="POST" action="{{ route('saas.licenses.store', $tenant->getKey()) }}">@csrf
<div class="grid">
<div><label>Produk</label><select name="product_slug">@foreach($availableProducts as $p)<option value="{{ $p->slug }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label>Batas perangkat</label><input type="number" name="device_limit" value="1" min="1"></div>
<div><label>Berlaku (hari)</label><input type="number" name="expires_days" value="365" min="1"></div>
</div>
<button class="btn" type="submit">Terbitkan lisensi</button></form></div>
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
<div class="card"><h2>Add-on &amp; Jadwal Ganti Plan</h2>
<table><tr><th>Add-on</th><th>Feature</th><th>Nilai</th><th>Harga/bln</th><th>Status</th><th></th></tr>
@foreach($availableAddons as $a)
@php($ta = $tenant->addons->firstWhere('addon_id', $a->getKey()))
<tr><td>{{ $a->name }} <code>{{ $a->code }}</code></td><td>{{ $a->feature_key }}</td><td>{{ $a->limit_value ?? 'aktifkan' }}</td><td>Rp{{ number_format($a->price_monthly) }}</td>
<td><span class="badge {{ $ta && $ta->isActive() ? 'ok' : '' }}">{{ $ta ? $ta->status : 'nonaktif' }}</span></td>
<td>
@if($ta && $ta->isActive())
<form class="inline" method="POST" action="{{ route('saas.tenants.addons.deactivate', [$tenant->getKey(), $a->getKey()]) }}">@csrf @method('DELETE')<button class="btn sec" type="submit">Nonaktifkan</button></form>
@else
<form class="inline" method="POST" action="{{ route('saas.tenants.addons.activate', $tenant->getKey()) }}">@csrf<input type="hidden" name="addon_id" value="{{ $a->getKey() }}"><button class="btn" type="submit">Aktifkan</button></form>
@endif
</td></tr>
@endforeach</table>
@php($activeSub = $tenant->activeSubscription)
@if($activeSub?->scheduled_at)
<p class="mut">Terjadwal: {{ $activeSub->scheduledPlan?->name }} ({{ $activeSub->scheduled_billing_cycle }}) pada {{ $activeSub->scheduled_at }}</p>
@endif
<form method="POST" action="{{ route('saas.tenants.schedule', $tenant->getKey()) }}">@csrf
<div class="grid">
<div><label>Plan tujuan</label><select name="plan_slug">@foreach(\App\Models\Saas\Plan::where('active', true)->get() as $p)<option value="{{ $p->slug }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label>Siklus</label><select name="billing_cycle"><option value="monthly">Bulanan</option><option value="quarterly">Kuartalan</option><option value="yearly">Tahunan</option></select></div>
<div><label>Efektif pada</label><input type="datetime-local" name="effective_at" required></div>
</div>
<button class="btn sec" type="submit">Jadwalkan ganti plan</button></form></div>
<div class="card"><h2>Status migrasi tenant</h2>
<p class="mut">{{ $migrations->where('status', 'migrated')->count() }} sukses, {{ $migrations->where('status', 'failed')->count() }} gagal.</p></div>
<div class="card"><h2>Aktivitas ({{ $tenant->statuses->count() }})</h2>
<ul>@foreach($tenant->statuses as $s)<li class="mut">{{ $s->created_at }} — {{ $s->status }}: {{ $s->reason }}</li>@endforeach</ul></div>
@endsection
