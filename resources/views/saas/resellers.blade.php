@extends('saas.layout')
@section('title', 'Reseller')
@section('content')
<h1>Reseller, Referral &amp; White Label</h1>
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
<div><label>Logo URL</label><input name="logo_url"></div>
<div><label>Warna utama</label><input name="primary_color" placeholder="#2563eb"></div>
<div><label>Email from name</label><input name="email_from_name"></div>
</div>
<button class="btn" type="submit">Simpan reseller</button></form></div>
<div class="card"><h2>Daftar reseller</h2>
<table><tr><th>Nama</th><th>Kode</th><th>Komisi</th><th>Tenant</th><th>Brand</th><th>Status</th><th>Ubah</th></tr>
@forelse($resellers as $r)
<tr><td>{{ $r->name }}</td><td><code>{{ $r->code }}</code></td><td>{{ $r->commission_percent }}%</td><td>{{ $r->tenants_count }}</td>
<td class="mut">{{ $r->brand_name ?? '-' }}</td><td>{{ $r->active ? 'aktif' : 'nonaktif' }}</td>
<td>
<form method="POST" action="{{ route('saas.resellers.update', $r->getKey()) }}">@csrf @method('PATCH')
<input type="hidden" name="name" value="{{ $r->name }}">
<input type="hidden" name="code" value="{{ $r->code }}">
<input type="hidden" name="commission_percent" value="{{ $r->commission_percent }}">
<input type="hidden" name="brand_name" value="{{ $r->brand_name }}">
<input type="hidden" name="logo_url" value="{{ $r->logo_url }}">
<input type="hidden" name="primary_color" value="{{ $r->primary_color }}">
<input type="hidden" name="email_from_name" value="{{ $r->email_from_name }}">
<input type="hidden" name="user_id" value="{{ $r->user_id }}">
<input type="hidden" name="email" value="{{ $r->email }}">
<input type="hidden" name="phone" value="{{ $r->phone }}">
<label style="display:inline"><input type="checkbox" name="active" value="1" style="width:auto" @checked($r->active)> aktif</label>
<button class="btn sec" type="submit">Toggle</button></form>
</td></tr>
@empty<tr><td colspan="7" class="mut">Belum ada reseller.</td></tr>
@endforelse</table></div>
<div class="card"><h2>Komisi</h2>
<table><tr><th>#</th><th>Reseller</th><th>Tenant</th><th>Nominal</th><th>Rate</th><th>Status</th><th>Aksi</th></tr>
@forelse($commissions as $c)
<tr><td>{{ $c->id }}</td><td>{{ $c->reseller?->name }}</td><td>{{ $c->tenant?->slug }}</td><td>Rp{{ number_format($c->amount) }}</td><td>{{ $c->rate }}%</td><td><span class="badge">{{ $c->status }}</span></td>
<td>
@if($c->status === 'pending')<form class="inline" method="POST" action="{{ route('saas.resellers.commissions.approve', $c->getKey()) }}">@csrf<button class="btn sec" type="submit">Setujui</button></form>@endif
@if($c->status === 'approved')<form class="inline" method="POST" action="{{ route('saas.resellers.commissions.pay', $c->getKey()) }}">@csrf<button class="btn" type="submit">Tandai dibayar</button></form>@endif
</td></tr>
@empty<tr><td colspan="7" class="mut">Belum ada komisi.</td></tr>
@endforelse</table></div>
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
