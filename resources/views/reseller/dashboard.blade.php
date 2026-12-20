@extends('saas.layout')
@section('title', 'Dashboard Reseller')
@section('content')
<h1>Dashboard Reseller</h1>
@if(! $reseller)
<div class="card"><p class="mut">Akun Anda belum terhubung ke profil reseller. Hubungi admin platform.</p></div>
@else
<div class="card">
<h2>{{ $reseller->name }} <span class="badge {{ $reseller->active ? 'ok' : 'bad' }}">{{ $reseller->active ? 'aktif' : 'nonaktif' }}</span></h2>
<p>Kode referral: <code>{{ $reseller->code }}</code> · komisi {{ $reseller->commission_percent }}%</p>
<p>Tautan registrasi: <code>{{ $referralUrl }}</code></p>
@if($reseller->brand_name)<p>Brand white-label: <strong>{{ $reseller->brand_name }}</strong> @if($reseller->primary_color)<span class="badge" style="background:{{ $reseller->primary_color }};color:#fff">{{ $reseller->primary_color }}</span>@endif</p>@endif
<p class="mut">Endpoint branding publik: <code>{{ url('/api/core/v1/branding/'.$reseller->code) }}</code></p>
</div>
<div class="grid">
<div class="card stat"><div class="n">{{ $tenants->count() }}</div><div class="l">Tenant teratribusi (terbaru)</div></div>
<div class="card stat"><div class="n">Rp{{ number_format($totalCommission) }}</div><div class="l">Total komisi</div></div>
<div class="card stat"><div class="n">Rp{{ number_format($paidCommission) }}</div><div class="l">Komisi dibayar</div></div>
</div>
<div class="card"><h2>Tenant terbaru</h2>
<table><tr><th>Perusahaan</th><th>ID Toko</th><th>Status</th><th>Bergabung</th></tr>
@forelse($tenants as $t)<tr><td>{{ $t->company_name }}</td><td><code>{{ $t->slug }}</code></td><td>{{ $t->status }}</td><td class="mut">{{ $t->created_at }}</td></tr>
@empty<tr><td colspan="4" class="mut">Belum ada tenant.</td></tr>@endforelse</table></div>
<div class="card"><h2>Komisi</h2>
<table><tr><th>Tenant</th><th>Nominal</th><th>Rate</th><th>Status</th><th>Waktu</th></tr>
@forelse($commissions as $c)<tr><td>{{ $c->tenant?->slug }}</td><td>Rp{{ number_format($c->amount) }}</td><td>{{ $c->rate }}%</td><td><span class="badge">{{ $c->status }}</span></td><td class="mut">{{ $c->created_at }}</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada komisi.</td></tr>@endforelse</table></div>
<div class="card"><h2>Payout</h2>
<table><tr><th>Nominal</th><th>Metode</th><th>Referensi</th><th>Waktu</th></tr>
@forelse($payouts as $p)<tr><td>Rp{{ number_format($p->amount) }}</td><td>{{ $p->method }}</td><td class="mut">{{ $p->reference }}</td><td class="mut">{{ $p->paid_at }}</td></tr>
@empty<tr><td colspan="4" class="mut">Belum ada payout.</td></tr>@endforelse</table></div>
@endif
@endsection
