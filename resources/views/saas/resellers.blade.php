@extends('saas.layout')
@section('title', 'Reseller & White-Label')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Reseller, Referral &amp; White-Label</h1>
        <p class="mut" style="margin:2px 0 0">Branding reseller lengkap (logo, favicon, tema, email, invoice, custom domain) + komisi & payout.</p>
    </div>
</div>
<div class="card"><h2>Tambah reseller</h2>
<form method="POST" action="{{ route('saas.resellers.store') }}">@csrf
<div class="grid">
<div><label>Nama</label><input name="name" required></div>
<div><label>Kode referral</label><input name="code" required placeholder="MAJU"></div>
<div><label>Email</label><input type="email" name="email"></div>
<div><label>Telepon</label><input name="phone"></div>
<div><label>Komisi (%)</label><input type="number" name="commission_percent" value="10" min="0" max="100" step="0.01" required></div>
<div><label>User login (opsional)</label><select name="user_id"><option value="">-</option>@foreach($resellerUsers as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach</select></div>
<div><label>Brand name (white-label)</label><input name="brand_name"></div>
<div><label>Brand tagline</label><input name="brand_tagline"></div>
<div><label>Logo URL</label><input name="logo_url"></div>
<div><label>Favicon URL</label><input name="favicon_url"></div>
<div><label>Login background URL</label><input name="login_background_url"></div>
<div><label>Warna utama</label><input name="primary_color" placeholder="#2563eb"></div>
<div><label>Warna sekunder</label><input name="secondary_color" placeholder="#0f172a"></div>
<div><label>Warna aksen</label><input name="accent_color" placeholder="#3b82f6"></div>
<div><label>Email from name</label><input name="email_from_name"></div>
<div><label>Email from address</label><input type="email" name="email_from_address"></div>
<div><label>Support email</label><input type="email" name="support_email"></div>
<div><label>Support phone</label><input name="support_phone"></div>
<div><label>Website</label><input name="website_url"></div>
<div><label>Invoice prefix</label><input name="invoice_prefix" placeholder="INV"></div>
<div><label>Custom domain (white-label)</label><input name="custom_domain" placeholder="pos.brandanda.id"></div>
<div><label>Email footer</label><input name="email_footer"></div>
</div>
<label>Deskripsi brand</label><textarea name="brand_description" rows="2"></textarea>
<label style="display:inline"><input type="checkbox" name="white_label_enabled" value="1" checked> white-label aktif</label>
<label style="display:inline"><input type="checkbox" name="hide_platform_branding" value="1"> sembunyikan branding platform</label>
<label style="display:inline"><input type="checkbox" name="active" value="1" checked> reseller aktif</label>
<button class="btn" type="submit">Simpan reseller</button></form></div>

<div class="card"><h2>Daftar reseller</h2>
@forelse($resellers as $r)
<div style="border-top:1px solid var(--line);padding:12px 0">
<div class="top" style="margin-bottom:8px">
    <div style="flex:1"><strong>{{ $r->name }}</strong> <code>{{ $r->code }}</code> · komisi {{ $r->commission_percent }}% · {{ $r->tenants_count }} tenant
    <span class="badge {{ $r->active ? 'ok' : 'muted' }}">{{ $r->active ? 'aktif' : 'nonaktif' }}</span>
    <span class="badge {{ $r->white_label_enabled ? 'ok' : 'muted' }}">{{ $r->white_label_enabled ? 'white-label' : 'standar' }}</span>
    </div>
</div>
<form method="POST" action="{{ route('saas.resellers.update', $r->getKey()) }}">@csrf @method('PATCH')
<div class="grid">
<div><label>Nama</label><input name="name" value="{{ $r->name }}" required></div>
<div><label>Kode</label><input name="code" value="{{ $r->code }}" required></div>
<div><label>Email</label><input name="email" value="{{ $r->email }}"></div>
<div><label>Telepon</label><input name="phone" value="{{ $r->phone }}"></div>
<div><label>Komisi (%)</label><input type="number" name="commission_percent" value="{{ $r->commission_percent }}" min="0" max="100" step="0.01"></div>
<div><label>User login</label><select name="user_id"><option value="">-</option>@foreach($resellerUsers as $u)<option value="{{ $u->id }}" @selected($r->user_id===$u->id)>{{ $u->name }} ({{ $u->email }})</option>@endforeach</select></div>
<div><label>Brand name</label><input name="brand_name" value="{{ $r->brand_name }}"></div>
<div><label>Tagline</label><input name="brand_tagline" value="{{ $r->brand_tagline }}"></div>
<div><label>Logo URL</label><input name="logo_url" value="{{ $r->logo_url }}"></div>
<div><label>Favicon URL</label><input name="favicon_url" value="{{ $r->favicon_url }}"></div>
<div><label>Login background</label><input name="login_background_url" value="{{ $r->login_background_url }}"></div>
<div><label>Primary color</label><input name="primary_color" value="{{ $r->primary_color }}"></div>
<div><label>Secondary color</label><input name="secondary_color" value="{{ $r->secondary_color }}"></div>
<div><label>Accent color</label><input name="accent_color" value="{{ $r->accent_color }}"></div>
<div><label>Email from name</label><input name="email_from_name" value="{{ $r->email_from_name }}"></div>
<div><label>Email from address</label><input name="email_from_address" value="{{ $r->email_from_address }}"></div>
<div><label>Support email</label><input name="support_email" value="{{ $r->support_email }}"></div>
<div><label>Support phone</label><input name="support_phone" value="{{ $r->support_phone }}"></div>
<div><label>Website</label><input name="website_url" value="{{ $r->website_url }}"></div>
<div><label>Invoice prefix</label><input name="invoice_prefix" value="{{ $r->invoice_prefix }}"></div>
<div><label>Custom domain</label><input name="custom_domain" value="{{ $r->custom_domain }}"></div>
</div>
<label>Deskripsi</label><textarea name="brand_description" rows="1">{{ $r->brand_description }}</textarea>
<label>Email footer</label><textarea name="email_footer" rows="1">{{ $r->email_footer }}</textarea>
<label style="display:inline"><input type="checkbox" name="white_label_enabled" value="1" @checked($r->white_label_enabled)> white-label aktif</label>
<label style="display:inline"><input type="checkbox" name="hide_platform_branding" value="1" @checked($r->hide_platform_branding)> sembunyikan branding platform</label>
<label style="display:inline"><input type="checkbox" name="active" value="1" @checked($r->active)> aktif</label>
<button class="btn sec" type="submit">Simpan perubahan</button></form>
@if($r->custom_domain)
<div style="margin-top:8px;padding:8px;background:#f8fafc;border-radius:8px">
    <strong>Custom domain:</strong> <code>{{ $r->custom_domain }}</code>
    @if($r->custom_domain_verified_at)<span class="badge ok">terverifikasi {{ $r->custom_domain_verified_at }}</span>@else<span class="badge warn">belum terverifikasi</span>@endif
    <div class="mut">TXT record: <code>{{ $r->custom_domain_token ? 'saas-verify='.$r->custom_domain_token : '-' }}</code> · atau akses <code>/.well-known/saas-domain-verification/{{ $r->custom_domain_token }}</code> di domain tersebut.</div>
    <form method="POST" action="{{ route('saas.resellers.verify-domain', $r->getKey()) }}">@csrf<button class="btn sec sm" type="submit">Verifikasi Domain</button></form>
</div>
@endif
</div>
@empty<p class="mut">Belum ada reseller.</p>@endforelse
</div>

<div class="card"><h2>Komisi</h2>
<table><tr><th>#</th><th>Reseller</th><th>Tenant</th><th>Nominal</th><th>Rate</th><th>Status</th><th>Aksi</th></tr>
@forelse($commissions as $c)
<tr><td>{{ $c->id }}</td><td>{{ $c->reseller?->name }}</td><td>{{ $c->tenant?->slug }}</td><td>Rp{{ number_format($c->amount) }}</td><td>{{ $c->rate }}%</td><td><span class="badge">{{ $c->status }}</span></td>
<td>
@if($c->status === 'pending')<form class="inline" method="POST" action="{{ route('saas.resellers.commissions.approve', $c->getKey()) }}">@csrf<button class="btn sec" type="submit">Setujui</button></form>@endif
@if($c->status === 'approved')<form class="inline" method="POST" action="{{ route('saas.resellers.commissions.pay', $c->getKey()) }}">@csrf<button class="btn" type="submit">Tandai dibayar</button></form>@endif
</td></tr>
@empty<tr><td colspan="7" class="mut">Belum ada komisi.</td></tr>@endforelse</table></div>
<div class="card"><h2>Catat payout</h2>
<form method="POST" action="{{ route('saas.resellers.payouts.store') }}">@csrf
<div class="grid">
<div><label>Reseller</label><select name="reseller_id">@foreach($resellers as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
<div><label>Nominal</label><input type="number" name="amount" min="1" required></div>
<div><label>Metode</label><input name="method" placeholder="transfer"></div>
<div><label>Referensi</label><input name="reference"></div>
</div>
<label>Catatan</label><input name="notes">
<button class="btn" type="submit">Simpan payout</button></form>
<table><tr><th>Reseller</th><th>Nominal</th><th>Metode</th><th>Referensi</th><th>Waktu</th></tr>
@forelse($payouts as $p)<tr><td>{{ $p->reseller?->name }}</td><td>Rp{{ number_format($p->amount) }}</td><td>{{ $p->method }}</td><td class="mut">{{ $p->reference }}</td><td class="mut">{{ $p->paid_at }}</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada payout.</td></tr>@endforelse</table></div>
@endsection
