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
<p><a class="btn" href="{{ route('workspace.plans') }}">Paket Aplikasi &amp; Cabang</a> <a class="btn sec" href="{{ route('workspace.support') }}">Support Center</a> <a class="btn sec" href="{{ route('workspace.reports') }}">Report Center</a></p>
</div>

@if($notifications->isNotEmpty())
<div class="card"><h2>Notifikasi terbaru</h2>
<ul>@foreach($notifications as $n)<li><strong>{{ $n->title }}</strong> <span class="mut">{{ $n->created_at }}</span><br>{{ $n->body }}</li>@endforeach</ul></div>
@endif

<div class="card"><h2>Saldo Wallet Prabayar</h2>
<p>Saldo saat ini: <strong>Rp{{ number_format((int) ($wallet->balance ?? 0), 0, ',', '.') }}</strong></p>
<p class="mut">Saldo dipakai otomatis untuk melunasi invoice langganan. Top-up dilakukan oleh admin platform.</p>
@if($walletTransactions->isNotEmpty())
<table><tr><th>Waktu</th><th>Tipe</th><th class="table-num">Nominal</th><th class="table-num">Saldo</th><th>Catatan</th></tr>
@foreach($walletTransactions as $t)
<tr><td class="mut">{{ $t->created_at }}</td><td><span class="badge">{{ $t->type }}</span></td><td class="table-num">{{ $t->amount >= 0 ? '+' : '-' }}Rp{{ number_format(abs((int) $t->amount), 0, ',', '.') }}</td><td class="table-num">Rp{{ number_format((int) $t->balance_after, 0, ',', '.') }}</td><td class="mut">{{ $t->note ?? $t->reference ?? '-' }}</td></tr>
@endforeach</table>
@else<p class="mut">Belum ada riwayat transaksi wallet.</p>@endif
</div>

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
<div><label>Checkout plan<select name="plan_slug">@foreach($plans as $pl)<option value="{{ $pl->slug }}">{{ $pl->name }}</option>@endforeach</select></label></div>
<div><label>Siklus<select name="billing_cycle"><option value="monthly">Bulanan</option><option value="quarterly">Kuartalan</option><option value="yearly">Tahunan</option></select></label></div>
<div><label>Catatan<input name="note"></label></div>
</div>
<button class="btn" type="submit">Buat invoice checkout</button>
</form>
<form method="POST" action="{{ route('workspace.subscription.request') }}">@csrf
<div class="grid gap-2">
<div><label>Jenis permintaan<select name="type"><option value="upgrade">Upgrade</option><option value="downgrade">Downgrade</option><option value="renew">Perpanjang</option><option value="cancel">Batalkan</option><option value="addon">Tambah add-on</option></select></label></div>
<div><label>Plan tujuan<select name="plan_slug"><option value="">-</option>@foreach($plans as $pl)<option value="{{ $pl->slug }}">{{ $pl->name }}</option>@endforeach</select></label></div>
<div><label>Add-on<select name="addon_slug"><option value="">-</option>@foreach($addons as $ad)<option value="{{ $ad->code }}">{{ $ad->name }} (+Rp{{ number_format($ad->price_monthly) }}/bln)</option>@endforeach</select></label></div>
<div><label>Siklus<select name="billing_cycle"><option value="monthly">Bulanan</option><option value="quarterly">Kuartalan</option><option value="yearly">Tahunan</option></select></label></div>
<div><label>Catatan<input name="note"></label></div>
</div>
<button class="btn sec" type="submit">Kirim permintaan ke admin</button>
</form>
@endif
@if($requests->isNotEmpty())
<table><tr><th>Tipe</th><th>Plan/Add-on</th><th>Siklus</th><th>Status</th><th>Waktu</th></tr>
@foreach($requests as $r)<tr><td>{{ $r->type }}</td><td>{{ $r->plan?->name ?? $r->addon?->name ?? '-' }}</td><td>{{ $r->billing_cycle }}</td><td><span class="badge">{{ $r->status }}</span></td><td class="mut">{{ $r->created_at }}</td></tr>@endforeach</table>
@endif
</div>

<div class="card"><h2>Product Tenant &amp; Database Terisolasi</h2>
<p class="mut">Setiap kombinasi Company + Produk POS memiliki Product Tenant dan database sendiri. Status di bawah hanya untuk company ini.</p>
<table><tr><th>Produk</th><th>Product Tenant</th><th>Database</th><th>Status</th><th>Health</th><th>Aksi</th></tr>
@foreach($products as $p)
@php($pt = $productTenants->firstWhere('product_id', $p->getKey()))
<tr>
    <td><strong>{{ $p->name }}</strong><br><span class="mut">{{ $p->slug }}</span></td>
    <td>@if($pt)<code>{{ $pt->slug }}</code>@else<span class="mut">belum diprovisioning</span>@endif</td>
    <td class="mut">@if($pt)<code>{{ $pt->database_name }}</code>@else - @endif</td>
    <td>@if($pt)<span class="badge {{ $pt->status === 'active' ? 'ok' : ($pt->status === 'failed' ? 'bad' : 'warn') }}">{{ $pt->status }}</span>@else<span class="badge muted">-</span>@endif</td>
    <td>@if($pt)<span class="badge {{ $pt->health_status === 'ok' ? 'ok' : ($pt->health_status === 'error' ? 'bad' : 'muted') }}">{{ $pt->health_status }}</span>@else - @endif</td>
    <td>
        @if($pt && $pt->status === 'active' && in_array($p->slug, ['pos-resto', 'pos-bengkel', 'pos-laundry', 'pos-apotek'], true) && (auth()->user()?->canAccessProduct($p->slug) ?? true))
        <a class="btn sec sm" href="{{ route('workspace.vertical.show', $p->slug) }}">Buka Operasional</a>
        @endif
        @if($pt && $pt->last_error)<span class="mut">{{ \Illuminate\Support\Str::limit($pt->last_error, 60) }}</span>@endif
        @if($isManager && ! $pt && $p->getAttribute('entitled'))
        <form class="inline" method="POST" action="{{ route('workspace.product-tenants.provision', $p->slug) }}">@csrf<button class="btn sm" type="submit">Provision</button></form>
        @endif
    </td>
</tr>
@endforeach</table>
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
@if($isManager)
<form method="POST" action="{{ route('workspace.addons.purchase') }}" style="margin-top:10px">@csrf
<div class="grid gap-2">
<div><label>Top-up kuota / add-on<select name="addon_code">@forelse($addons as $ad)<option value="{{ $ad->code }}">{{ $ad->name }} ({{ $ad->feature_key }} {{ $ad->limit_value }}) — Rp{{ number_format($ad->price_monthly) }}/bln</option>@empty<option value="">Belum ada add-on tersedia</option>@endforelse</select></label></div>
<div><label>Siklus<select name="billing_cycle"><option value="monthly">Bulanan</option><option value="quarterly">Kuartalan</option><option value="yearly">Tahunan</option></select></label></div>
</div>
<p class="mut">Saldo wallet saat ini: <strong>Rp{{ number_format((int) ($wallet->balance ?? 0)) }}</strong> — pembelian add-on otomatis memakai saldo wallet.</p>
<button class="btn sm" type="submit">Beli / Aktifkan Add-on</button>
</form>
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
<div><label>Nama cabang<input name="name" required></label></div>
<div><label>Kode<input name="code" required></label></div>
<div><label>Alamat<input name="address"></label></div>
<div><label>Provinsi<input name="province"></label></div>
<div><label>Kota<input name="city"></label></div>
<div><label>Kecamatan<input name="district"></label></div>
<div><label>Kode pos<input name="postal_code"></label></div>
<div><label>Timezone<input name="timezone" placeholder="Asia/Jakarta"></label></div>
<div><label>Telepon<input name="phone"></label></div>
<div><label>Catatan lokasi<input name="location_notes"></label></div>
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

<div class="card"><h2>API Credentials &amp; Webhook</h2>
@if(session('api_key_plain'))<div class="alert ok">API key baru (hanya tampil sekali): <code>{{ session('api_key_plain') }}</code></div>@endif
@if(session('webhook_secret_plain'))<div class="alert ok">Secret webhook baru (hanya tampil sekali, dipakai untuk verifikasi header <code>X-Core-Signature</code>): <code>{{ session('webhook_secret_plain') }}</code></div>@endif
<div class="grid-2">
<div>
<h3>API Keys</h3>
@if($isManager)
<form method="POST" action="{{ route('workspace.api-keys.store') }}">@csrf
<div class="grid gap-2"><div><label>Nama key<input name="name" required placeholder="Integrasi ERP"></label></div><div><label>Batas request/menit (opsional, default {{ config('saas.core_api_rate_limit_per_minute', 120) }})<input type="number" name="rate_limit_per_minute" min="1" max="10000" placeholder="{{ config('saas.core_api_rate_limit_per_minute', 120) }}"></label></div></div>
<button class="btn sec" type="submit">Buat API key</button></form>
@endif
<table><tr><th>Nama</th><th>Prefix</th><th>Rate limit</th><th>Dibuat</th><th>Status</th><th></th></tr>
@forelse($apiKeys as $k)
<tr><td>{{ $k->name }}</td><td><code>{{ $k->key_prefix }}…</code></td><td class="mut">{{ $k->rate_limit_per_minute ? number_format($k->rate_limit_per_minute).'/menit' : 'default' }}</td><td class="mut">{{ $k->created_at }}</td>
<td>@if($k->revoked_at)<span class="badge bad">dicabut</span>@else<span class="badge ok">aktif</span>@endif</td>
<td>@if($isManager && ! $k->revoked_at)<form method="POST" action="{{ route('workspace.api-keys.revoke', $k->getKey()) }}">@csrf<button class="btn sec sm" type="submit">Cabut</button></form>@endif</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada API key.</td></tr>@endforelse</table>
</div>
<div>
<h3>Webhooks</h3>
@if($isManager)
<form method="POST" action="{{ route('workspace.webhooks.store') }}">@csrf
<div class="grid gap-2">
<div><label>URL webhook<input name="url" required placeholder="https://contoh.id/webhook"></label></div>
<div><label>Event (pisahkan koma, kosong = semua)<input name="events" placeholder="sale.completed,payment.received"></label></div>
</div>
<button class="btn sec" type="submit">Tambah webhook</button></form>
@endif
<table><tr><th>URL</th><th>Event</th><th>Status</th><th>Terakhir</th><th></th></tr>
@forelse($webhooks as $w)
<tr><td><code>{{ \Illuminate\Support\Str::limit($w->url, 40) }}</code></td><td class="mut">{{ $w->events ? implode(', ', $w->events) : 'semua' }}</td>
<td><span class="badge {{ $w->active ? 'ok' : 'muted' }}">{{ $w->active ? 'aktif' : 'nonaktif' }}</span></td>
<td class="mut">{{ $w->last_status ?? '-' }} {{ $w->last_called_at }}</td>
<td>@if($isManager)<form class="inline" method="POST" action="{{ route('workspace.webhooks.toggle', $w->getKey()) }}">@csrf<button class="btn sec sm" type="submit">Toggle</button></form>
<form class="inline" method="POST" action="{{ route('workspace.webhooks.rotate', $w->getKey()) }}">@csrf<button class="btn sec sm" type="submit" title="Buat secret baru; secret lama langsung tidak berlaku">Rotasi secret</button></form>
<form class="inline" method="POST" action="{{ route('workspace.webhooks.destroy', $w->getKey()) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form>@endif</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada webhook.</td></tr>@endforelse</table>
<p class="mut">Event dikirim dengan header <code>X-Core-Event</code>, <code>X-Core-Event-Id</code>, dan <code>X-Core-Signature</code> (HMAC-SHA256 raw body dengan secret webhook).</p>
</div>
</div>
</div>

@if($isManager)
<div class="card"><h2>Gudang &amp; Area Kerja (Lokasi Fisik)</h2>
<table><tr><th>Cabang/Outlet</th><th>Nama Lokasi</th><th>Kode</th><th>Tipe</th><th>Alamat</th><th>Catatan</th><th>Status</th></tr>
@forelse($warehouses as $w)
<tr><td>{{ $w->outlet?->name ?? '-' }}</td><td>{{ $w->name }}</td><td><code>{{ $w->code }}</code></td><td>{{ $w->type }}</td><td class="mut">{{ $w->address }}</td><td class="mut">{{ $w->location_notes }}</td><td><span class="badge {{ $w->active ? 'ok' : 'muted' }}">{{ $w->active ? 'aktif' : 'nonaktif' }}</span></td></tr>
@empty<tr><td colspan="7" class="mut">Belum ada gudang/area kerja.</td></tr>@endforelse</table>
@if($isManager)
<form method="POST" action="{{ route('workspace.warehouses.store') }}">@csrf
<div class="grid">
<div><label>Cabang/Outlet<select name="outlet_id" required>@foreach($branches as $b)<option value="{{ $b->getKey() }}">{{ $b->name }} ({{ $b->code }})</option>@endforeach</select></label></div>
<div><label>Nama lokasi<input name="name" required></label></div>
<div><label>Kode<input name="code" required></label></div>
<div><label>Tipe<select name="type"><option value="warehouse">warehouse</option><option value="work_area">work_area</option><option value="storage">storage</option></select></label></div>
<div><label>Alamat lokasi<input name="address"></label></div>
<div><label>Catatan<input name="location_notes"></label></div>
</div>
<button class="btn sec" type="submit">Tambah gudang/area kerja</button></form>
@endif
</div>

<div class="card"><h2>Profil Perusahaan</h2>
<form method="POST" action="{{ route('workspace.company-profile.update') }}">@csrf
<div class="grid">
<div><label>Nama perusahaan<input name="company_name" value="{{ $tenant->company_name }}" required></label></div>
<div><label>Nama legal<input name="legal_name" value="{{ $tenant->legal_name }}"></label></div>
<div><label>NPWP / Tax ID<input name="tax_id" value="{{ $tenant->tax_id }}"></label></div>
<div><label>Jenis bisnis<input name="business_type" value="{{ $tenant->business_type }}"></label></div>
<div><label>Telepon<input name="phone" value="{{ $tenant->phone }}"></label></div>
<div><label>Website<input name="website_url" value="{{ $tenant->website_url }}"></label></div>
<div><label>Provinsi<input name="province" value="{{ $tenant->province }}"></label></div>
<div><label>Kota<input name="city" value="{{ $tenant->city }}"></label></div>
<div><label>Kecamatan<input name="district" value="{{ $tenant->district }}"></label></div>
<div><label>Kode pos<input name="postal_code" value="{{ $tenant->postal_code }}"></label></div>
<div><label>Timezone<input name="timezone" value="{{ $tenant->timezone ?: 'Asia/Jakarta' }}"></label></div>
<div><label>Email billing<input type="email" name="billing_email" value="{{ $tenant->billing_email }}"></label></div>
</div>
<label>Alamat perusahaan<textarea name="address" rows="2">{{ $tenant->address }}</textarea></label>
<label>Alamat billing<textarea name="billing_address" rows="2">{{ $tenant->billing_address }}</textarea></label>
<button class="btn" type="submit">Simpan profil perusahaan</button></form></div>
@endif

<div class="card"><h2>Product Blueprint (Produk Aktif)</h2>
<p class="mut">Ringkasan fitur, workflow, area akuntansi, dan event contract produk yang entitled untuk company ini.</p>
@forelse($productBlueprints as $slug => $bp)
<div style="border-top:1px solid var(--line);padding:10px 0">
    <strong>{{ $bp['product_name'] }}</strong> <code>{{ $slug }}</code>
    <span class="badge {{ ($bp['readiness']['platform_status'] ?? '') === 'blueprint_complete' ? 'ok' : 'warn' }}">platform {{ $bp['readiness']['platform_score'] }}/100</span>
    <span class="badge {{ ($bp['readiness']['implementation_status'] ?? '') === 'verified' ? 'ok' : 'muted' }}">implementasi {{ $bp['readiness']['implementation_score'] }}/100</span>
    <div class="mut">{{ $bp['tagline'] }}</div>
    <div class="mut">{{ count($bp['features']) }} fitur · {{ count($bp['workflows']) }} workflow · {{ count($bp['accounting_areas']) }} area akuntansi · event: {{ implode(', ', $bp['event_contracts']) }}</div>
</div>
@empty<p class="mut">Belum ada produk entitled.</p>@endforelse
</div>

<div class="card"><h2>White-Label &amp; Custom Domain</h2>
<p class="mut">Branding aktif: <strong>{{ $branding['brand_name'] ?? $tenant->company_name }}</strong> (sumber: {{ $branding['source'] ?? 'default' }}) · warna utama <code>{{ $branding['primary_color'] ?? '#2563eb' }}</code> · hide platform branding: {{ ($branding['hide_platform_branding'] ?? false) ? 'ya' : 'tidak' }}</p>
@if($brandingProfile)
@if($brandingProfile->custom_domain)
<div style="padding:8px;background:#f8fafc;border-radius:8px;margin-bottom:10px">
    <strong>Custom domain:</strong> <code>{{ $brandingProfile->custom_domain }}</code>
    @if($brandingProfile->domain_verified_at)<span class="badge ok">terverifikasi {{ $brandingProfile->domain_verified_at }}</span>@else<span class="badge warn">belum terverifikasi</span>@endif
    <div class="mut">TXT record: <code>{{ $brandingProfile->domain_token ? 'saas-verify='.$brandingProfile->domain_token : '-' }}</code> · atau endpoint <code>/.well-known/saas-domain-verification/{{ $brandingProfile->domain_token }}</code></div>
    @if($isManager)
    <form method="POST" action="{{ route('workspace.branding.verify-domain') }}">@csrf<button class="btn sec sm" type="submit">Verifikasi Domain</button></form>
    @endif
</div>
@endif
@endif
@if($isManager)
<form method="POST" action="{{ route('workspace.branding.update') }}">@csrf
<div class="grid">
<div><label>Nama tampilan<input name="display_name" value="{{ $brandingProfile?->display_name }}"></label></div>
<div><label>Logo URL<input name="logo_url" value="{{ $brandingProfile?->logo_url }}"></label></div>
<div><label>Favicon URL<input name="favicon_url" value="{{ $brandingProfile?->favicon_url }}"></label></div>
<div><label>Warna utama<input name="primary_color" value="{{ $brandingProfile?->primary_color }}" placeholder="#2563eb"></label></div>
<div><label>Warna sekunder<input name="secondary_color" value="{{ $brandingProfile?->secondary_color }}" placeholder="#0f172a"></label></div>
<div><label>Warna aksen<input name="accent_color" value="{{ $brandingProfile?->accent_color }}" placeholder="#3b82f6"></label></div>
<div><label>Email from name<input name="email_from_name" value="{{ $brandingProfile?->email_from_name }}"></label></div>
<div><label>Email from address<input type="email" name="email_from_address" value="{{ $brandingProfile?->email_from_address }}"></label></div>
<div><label>Invoice prefix<input name="invoice_prefix" value="{{ $brandingProfile?->invoice_prefix }}"></label></div>
<div><label>Custom domain<input name="custom_domain" value="{{ $brandingProfile?->custom_domain }}" placeholder="pos.perusahaan.id"></label></div>
</div>
<label>Email footer<textarea name="email_footer" rows="2">{{ $brandingProfile?->email_footer }}</textarea></label>
<label style="display:inline"><input type="checkbox" name="hide_platform_branding" value="1" @checked($brandingProfile?->hide_platform_branding)> sembunyikan branding platform</label>
<label style="display:inline"><input type="checkbox" name="active" value="1" @checked($brandingProfile?->active ?? true)> aktif</label>
<button class="btn" type="submit">Simpan white-label</button>
</form>
@else
<p class="mut">Hanya owner/admin yang dapat mengubah white-label.</p>
@endif
</div>

<div class="card"><h2>Preferensi notifikasi</h2>
@if($globalUser)
<form method="POST" action="{{ route('workspace.notifications.preferences') }}">@csrf
<table><tr><th>Event</th>@foreach($prefChannels as $ch)<th>{{ $ch }}</th>@endforeach</tr>
@foreach($prefEvents as $ev)
<tr><td><code>{{ $ev }}</code></td>
@foreach($prefChannels as $ch)
@php($pref = $preferences->get($ev.'|'.$ch))
<td><input type="checkbox" name="prefs[{{ $ev }}][{{ $ch }}]" aria-label="Notifikasi {{ $ev }} via {{ $ch }}" value="1" style="width:auto" @checked($pref ? $pref->enabled : true)></td>
@endforeach
</tr>
@endforeach</table>
<button class="btn sec" type="submit">Simpan preferensi</button>
</form>
@else<p class="mut">Preferensi tersedia setelah identitas pusat terhubung.</p>@endif
</div>
@endsection
