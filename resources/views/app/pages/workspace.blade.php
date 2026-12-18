@extends('app.layout')
@section('title','Tenant Dashboard')
@section('content')
<div class="card">
<h2>{{ $tenant->company_name }} <span class="badge">{{ $tenant->status }}</span></h2>
<p class="mut">Tenant <code>{{ $tenant->slug }}</code> — {{ $branches->count() }} cabang, {{ $userCount }} pengguna, plan
<strong>{{ $plan?->name ?? '-' }}</strong> ({{ $subscription?->status ?? '-' }})</p>
@if($subscription?->trial_ends_at && $subscription->status === 'trial')
<p class="mut">Trial berakhir {{ $subscription->trial_ends_at->toDateTimeString() }}</p>
@endif
<p><a class="btn" href="{{ route('workspace.support') }}">Support Center</a></p>
</div>

@if($notifications->isNotEmpty())
<div class="card"><h2>Notifikasi terbaru</h2>
<ul>@foreach($notifications as $n)<li><strong>{{ $n->title }}</strong> <span class="mut">{{ $n->created_at }}</span><br>{{ $n->body }}</li>@endforeach</ul></div>
@endif

<div class="card"><h2>Pemakaian &amp; batas plan</h2>
<table><tr><th>Metrik</th><th>Pakai</th><th>Batas</th><th>Status</th></tr>
@foreach($report as $r)<tr><td>{{ $r['label'] }}</td><td>{{ $r['value'] }}</td><td>{{ $r['limit'] }}</td><td>{{ $r['over'] ? 'Lewat batas' : 'OK' }}</td></tr>@endforeach
</table></div>

<div class="card"><h2>Aplikasi &amp; Produk</h2>
<table><tr><th>Produk</th><th>Status</th><th>Aksi</th></tr>
@foreach($products as $p)
<tr><td><strong>{{ $p->name }}</strong> <span class="mut">{{ $p->slug }} v{{ $p->version }}</span></td>
<td><span class="badge">{{ $p->getAttribute('entitled') ? 'aktif' : 'belum aktif' }}</span></td>
<td>
@if($p->getAttribute('entitled'))
@if($p->slug !== 'pos-retail' && $isManager)
<form class="inline" method="POST" action="{{ route('workspace.products.deactivate', $p->slug) }}">@csrf<button class="btn sec" type="submit">Nonaktifkan</button></form>
@endif
@elseif($isManager)
<form class="inline" method="POST" action="{{ route('workspace.products.activate', $p->slug) }}">@csrf<button class="btn" type="submit">Aktifkan</button></form>
@endif
</td></tr>
@endforeach</table>
@unless($isManager)<p class="mut">Hanya owner/admin yang dapat mengubah produk.</p>@endunless
</div>

<div class="card"><h2>Marketplace &amp; Plan</h2>
<table><tr><th>Plan</th><th>Bulanan</th><th>Kuartalan</th><th>Tahunan</th><th>Batas</th></tr>
@foreach($plans as $pl)
<tr @if($plan && $pl->getKey() === $plan->getKey()) style="background:#eef6ff" @endif>
<td><strong>{{ $pl->name }}</strong> @if($plan && $pl->getKey() === $plan->getKey())<span class="badge">plan aktif</span>@endif<br><span class="mut">{{ $pl->description }}</span></td>
<td>Rp{{ number_format($pl->price_monthly) }}</td><td>Rp{{ number_format($pl->price_quarterly) }}</td><td>Rp{{ number_format($pl->price_yearly) }}</td>
<td class="mut">outlet {{ $pl->max_outlets }} · user {{ $pl->max_users }} · produk {{ $pl->max_products ?? '∞' }} · storage {{ $pl->max_storage_mb !== null ? $pl->max_storage_mb.' MB' : '∞' }} · API {{ $pl->api_quota_monthly ? number_format($pl->api_quota_monthly).'/bln' : '∞' }}</td>
</tr>
@endforeach</table>
@if($isManager)
<form method="POST" action="{{ route('workspace.checkout') }}">@csrf
<div class="grid gap-2">
<div><label>Checkout plan</label><select name="plan_slug">@foreach($plans as $pl)<option value="{{ $pl->slug }}">{{ $pl->name }}</option>@endforeach</select></div>
<div><label>Siklus</label><select name="billing_cycle"><option value="monthly">Bulanan</option><option value="quarterly">Kuartalan</option><option value="yearly">Tahunan</option></select></div>
<div><label>Catatan</label><input name="note"></div>
</div>
<button class="btn" type="submit">Buat invoice checkout</button>
</form>
<form method="POST" action="{{ route('workspace.subscription.request') }}">@csrf
<div class="grid gap-2">
<div><label>Jenis permintaan</label><select name="type"><option value="upgrade">Upgrade</option><option value="downgrade">Downgrade</option><option value="renew">Perpanjang</option><option value="cancel">Batalkan</option><option value="addon">Tambah add-on</option></select></div>
<div><label>Plan tujuan</label><select name="plan_slug"><option value="">-</option>@foreach($plans as $pl)<option value="{{ $pl->slug }}">{{ $pl->name }}</option>@endforeach</select></div>
<div><label>Add-on</label><select name="addon_slug"><option value="">-</option>@foreach($addons as $ad)<option value="{{ $ad->code }}">{{ $ad->name }} (+Rp{{ number_format($ad->price_monthly) }}/bln)</option>@endforeach</select></div>
<div><label>Siklus</label><select name="billing_cycle"><option value="monthly">Bulanan</option><option value="quarterly">Kuartalan</option><option value="yearly">Tahunan</option></select></div>
<div><label>Catatan</label><input name="note"></div>
</div>
<button class="btn sec" type="submit">Kirim permintaan ke admin</button>
</form>
@endif
@if($requests->isNotEmpty())
<table><tr><th>Tipe</th><th>Plan/Add-on</th><th>Siklus</th><th>Status</th><th>Waktu</th></tr>
@foreach($requests as $r)<tr><td>{{ $r->type }}</td><td>{{ $r->plan?->name ?? $r->addon?->name ?? '-' }}</td><td>{{ $r->billing_cycle }}</td><td><span class="badge">{{ $r->status }}</span></td><td class="mut">{{ $r->created_at }}</td></tr>@endforeach</table>
@endif
</div>

<div class="card"><h2>Add-on &amp; Pemakaian API</h2>
<p>Pemakaian API bulan ini: <strong>{{ number_format($apiUsage) }}</strong> request
@if($plan?->api_quota_monthly) dari kuota {{ number_format($plan->api_quota_monthly) }}@else (tanpa batas plan)@endif</p>
<table><tr><th>Add-on aktif</th><th>Feature</th><th>Nilai</th><th>Berlaku s.d.</th></tr>
@forelse($tenantAddons as $ta)
<tr><td>{{ $ta->addon?->name }} <code>{{ $ta->addon?->code }}</code></td><td>{{ $ta->addon?->feature_key }}</td><td>{{ $ta->addon?->limit_value ?? 'aktifkan fitur' }}</td><td class="mut">{{ $ta->expires_at?->toDateString() ?? 'selamanya' }}</td></tr>
@empty<tr><td colspan="4" class="mut">Belum ada add-on aktif.</td></tr>@endforelse</table>
@if($usageMetrics->isNotEmpty())
<table><tr><th>Periode usage</th><th>Metrik</th><th>Nilai</th></tr>
@foreach($usageMetrics as $um)<tr><td class="mut">{{ $um->period?->toDateString() }}</td><td>{{ $um->metric_key }}</td><td>{{ number_format($um->value) }}</td></tr>@endforeach</table>
@endif
</div>

<div class="card"><h2>Cabang</h2>
<table><tr><th>Cabang</th><th>Kode</th><th>Produk</th><th>Mapping produk</th></tr>
@forelse($branches as $b)
<tr><td>{{ $b->name }}</td><td><code>{{ $b->code }}</code></td>
<td class="mut">{{ implode(', ', $branchMap[$b->getKey()] ?? []) ?: '-' }}</td>
<td>
@if($isManager)
<form method="POST" action="{{ route('workspace.branches.products', $b->getKey()) }}" class="grid gap-2">
@csrf
@foreach($products->where('entitled', true) as $p)
<label><input type="checkbox" name="product_slugs[]" value="{{ $p->slug }}" @checked(in_array($p->slug, $branchMap[$b->getKey()] ?? [], true))> {{ $p->name }}</label>
@endforeach
<button class="btn sec" type="submit">Simpan</button>
</form>
@endif
</td></tr>
@empty<tr><td colspan="4" class="mut">Belum ada cabang.</td></tr>
@endforelse</table>
@if($isManager)
<form method="POST" action="{{ route('workspace.branches.store') }}">
@csrf
<div class="grid gap-2">
<div><label>Nama cabang</label><input name="name" required></div>
<div><label>Kode</label><input name="code" required></div>
<div><label>Alamat</label><input name="address"></div>
<div><label>Telepon</label><input name="phone"></div>
</div>
<button class="btn" type="submit">Tambah cabang</button>
</form>
@endif
</div>

<div class="card"><h2>Langganan &amp; Invoice</h2>
<table><tr><th>Nomor</th><th>Jumlah</th><th>Status</th><th>Jatuh tempo</th></tr>
@forelse($invoices as $inv)
<tr><td><code>{{ $inv->number }}</code></td><td>Rp{{ number_format($inv->amount) }}</td><td>{{ $inv->status }}</td><td class="mut">{{ $inv->due_at }}</td></tr>
@empty<tr><td colspan="4" class="mut">Belum ada invoice.</td></tr>
@endforelse</table>
</div>

<div class="card"><h2>Preferensi notifikasi</h2>
@if($globalUser)
<form method="POST" action="{{ route('workspace.notifications.preferences') }}">@csrf
<table><tr><th>Event</th>@foreach($prefChannels as $ch)<th>{{ $ch }}</th>@endforeach</tr>
@foreach($prefEvents as $ev)
<tr><td><code>{{ $ev }}</code></td>
@foreach($prefChannels as $ch)
@php($pref = $preferences->get($ev.'|'.$ch))
<td><input type="checkbox" name="prefs[{{ $ev }}][{{ $ch }}]" value="1" style="width:auto" @checked($pref ? $pref->enabled : true)></td>
@endforeach
</tr>
@endforeach</table>
<button class="btn sec" type="submit">Simpan preferensi</button>
</form>
@else<p class="mut">Preferensi tersedia setelah identitas pusat terhubung.</p>@endif
</div>
@endsection
