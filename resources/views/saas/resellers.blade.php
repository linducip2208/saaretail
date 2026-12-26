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
<div><label>Nama<input name="name" required></label></div>
<div><label>Kode referral<input name="code" required placeholder="MAJU"></label></div>
<div><label>Email<input type="email" name="email"></label></div>
<div><label>Telepon<input name="phone"></label></div>
<div><label>Komisi (%)<input type="number" name="commission_percent" value="10" min="0" max="100" step="0.01" required></label></div>
<div><label>Kuota tenant (kosong = tanpa batas)<input type="number" name="tenant_quota" min="0" placeholder="∞"></label></div>
<div><label>Parent reseller (upliner, opsional)<select name="parent_reseller_id"><option value="">-</option>@foreach($resellers as $pr)<option value="{{ $pr->id }}">{{ $pr->name }} ({{ $pr->code }})</option>@endforeach</select></label></div>
<div><label>Komisi parent (%)<input type="number" name="parent_commission_percent" value="0" min="0" max="100" step="0.01"></label></div>
<div><label>User login (opsional)<select name="user_id"><option value="">-</option>@foreach($resellerUsers as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach</select></label></div>
<div><label>Brand name (white-label)<input name="brand_name"></label></div>
<div><label>Brand tagline<input name="brand_tagline"></label></div>
<div><label>Logo URL<input name="logo_url"></label></div>
<div><label>Favicon URL<input name="favicon_url"></label></div>
<div><label>Login background URL<input name="login_background_url"></label></div>
<div><label>Warna utama<input name="primary_color" placeholder="#2563eb"></label></div>
<div><label>Warna sekunder<input name="secondary_color" placeholder="#0f172a"></label></div>
<div><label>Warna aksen<input name="accent_color" placeholder="#3b82f6"></label></div>
<div><label>Email from name<input name="email_from_name"></label></div>
<div><label>Email from address<input type="email" name="email_from_address"></label></div>
<div><label>Support email<input type="email" name="support_email"></label></div>
<div><label>Support phone<input name="support_phone"></label></div>
<div><label>Website<input name="website_url"></label></div>
<div><label>Invoice prefix<input name="invoice_prefix" placeholder="INV"></label></div>
<div><label>Custom domain (white-label)<input name="custom_domain" placeholder="pos.brandanda.id"></label></div>
<div><label>Email footer<input name="email_footer"></label></div>
</div>
<label>Deskripsi brand<textarea name="brand_description" rows="2"></textarea></label>
<label style="display:inline"><input type="checkbox" name="white_label_enabled" value="1" checked> white-label aktif</label>
<label style="display:inline"><input type="checkbox" name="hide_platform_branding" value="1"> sembunyikan branding platform</label>
<label style="display:inline"><input type="checkbox" name="active" value="1" checked> reseller aktif</label>
<button class="btn" type="submit">Simpan reseller</button></form></div>

<div class="card"><h2>Daftar reseller</h2>
@forelse($resellers as $r)
<div style="border-top:1px solid var(--line);padding:12px 0">
<div class="top" style="margin-bottom:8px">
    <div style="flex:1"><strong>{{ $r->name }}</strong> <code>{{ $r->code }}</code> · komisi {{ $r->commission_percent }}% · {{ $r->tenants_count }} tenant{{ $r->tenant_quota !== null ? ' / kuota '.$r->tenant_quota : '' }}
    <span class="badge {{ $r->active ? 'ok' : 'muted' }}">{{ $r->active ? 'aktif' : 'nonaktif' }}</span>
    <span class="badge {{ $r->white_label_enabled ? 'ok' : 'muted' }}">{{ $r->white_label_enabled ? 'white-label' : 'standar' }}</span>
    </div>
</div>
<form method="POST" action="{{ route('saas.resellers.update', $r->getKey()) }}">@csrf @method('PATCH')
<div class="grid">
<div><label>Nama<input name="name" value="{{ $r->name }}" required></label></div>
<div><label>Kode<input name="code" value="{{ $r->code }}" required></label></div>
<div><label>Email<input name="email" value="{{ $r->email }}"></label></div>
<div><label>Telepon<input name="phone" value="{{ $r->phone }}"></label></div>
<div><label>Komisi (%)<input type="number" name="commission_percent" value="{{ $r->commission_percent }}" min="0" max="100" step="0.01"></label></div>
<div><label>Kuota tenant (kosong = tanpa batas)<input type="number" name="tenant_quota" value="{{ $r->tenant_quota }}" min="0"></label></div>
<div><label>Parent reseller<select name="parent_reseller_id"><option value="">-</option>
@foreach($resellers as $pr)
@if($pr->id !== $r->id)
<option value="{{ $pr->id }}" @selected((int) $r->parent_reseller_id === (int) $pr->id)>{{ $pr->name }} ({{ $pr->code }})</option>
@endif
@endforeach
</select></label></div>
<div><label>Komisi parent (%)<input type="number" name="parent_commission_percent" value="{{ $r->parent_commission_percent }}" min="0" max="100" step="0.01"></label></div>
<div><label>User login<select name="user_id"><option value="">-</option>@foreach($resellerUsers as $u)<option value="{{ $u->id }}" @selected($r->user_id===$u->id)>{{ $u->name }} ({{ $u->email }})</option>@endforeach</select></label></div>
<div><label>Brand name<input name="brand_name" value="{{ $r->brand_name }}"></label></div>
<div><label>Tagline<input name="brand_tagline" value="{{ $r->brand_tagline }}"></label></div>
<div><label>Logo URL<input name="logo_url" value="{{ $r->logo_url }}"></label></div>
<div><label>Favicon URL<input name="favicon_url" value="{{ $r->favicon_url }}"></label></div>
<div><label>Login background<input name="login_background_url" value="{{ $r->login_background_url }}"></label></div>
<div><label>Primary color<input name="primary_color" value="{{ $r->primary_color }}"></label></div>
<div><label>Secondary color<input name="secondary_color" value="{{ $r->secondary_color }}"></label></div>
<div><label>Accent color<input name="accent_color" value="{{ $r->accent_color }}"></label></div>
<div><label>Email from name<input name="email_from_name" value="{{ $r->email_from_name }}"></label></div>
<div><label>Email from address<input name="email_from_address" value="{{ $r->email_from_address }}"></label></div>
<div><label>Support email<input name="support_email" value="{{ $r->support_email }}"></label></div>
<div><label>Support phone<input name="support_phone" value="{{ $r->support_phone }}"></label></div>
<div><label>Website<input name="website_url" value="{{ $r->website_url }}"></label></div>
<div><label>Invoice prefix<input name="invoice_prefix" value="{{ $r->invoice_prefix }}"></label></div>
<div><label>Custom domain<input name="custom_domain" value="{{ $r->custom_domain }}"></label></div>
</div>
<label>Deskripsi<textarea name="brand_description" rows="1">{{ $r->brand_description }}</textarea></label>
<label>Email footer<textarea name="email_footer" rows="1">{{ $r->email_footer }}</textarea></label>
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
<form method="POST" action="{{ route('saas.resellers.auto-payout') }}" style="margin-bottom:10px">@csrf
<button class="btn" type="submit" data-confirm="Buat payout untuk semua komisi approved dan tandai lunas?">Auto payout komisi approved</button>
<span class="mut" style="margin-left:8px">Mengelompokkan komisi approved per reseller menjadi satu payout otomatis.</span>
</form>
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
<div><label>Reseller<select name="reseller_id">@foreach($resellers as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></label></div>
<div><label>Nominal<input type="number" name="amount" min="1" required></label></div>
<div><label>Metode<input name="method" placeholder="transfer"></label></div>
<div><label>Referensi<input name="reference"></label></div>
</div>
<label>Catatan<input name="notes"></label>
<button class="btn" type="submit">Simpan payout</button></form>
<table><tr><th>Reseller</th><th>Nominal</th><th>Metode</th><th>Referensi</th><th>Waktu</th></tr>
@forelse($payouts as $p)<tr><td>{{ $p->reseller?->name }}</td><td>Rp{{ number_format($p->amount) }}</td><td>{{ $p->method }}</td><td class="mut">{{ $p->reference }}</td><td class="mut">{{ $p->paid_at }}</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada payout.</td></tr>@endforelse</table></div>
@endsection
