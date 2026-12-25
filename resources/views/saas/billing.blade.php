@extends('saas.layout')
@section('title', 'Billing')
@section('content')
<h1>Billing &amp; Finance</h1>
@if(session('success'))<div class="alert ok">{{ session('success') }}
    @if(session('payment_url'))<a class="btn sec sm" style="margin-left:8px" href="{{ session('payment_url') }}" target="_blank" rel="noopener">Buka Link Pembayaran</a>@endif
</div>@endif
@if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
<div class="top" style="margin:-4px 0 12px"><div style="flex:1"></div><a class="btn sec" href="{{ route('saas.gateways') }}">Atur Payment Gateway</a></div>
<div class="grid">
<div class="card stat"><div class="n">Rp{{ number_format($summary['paid']) }}</div><div class="l">Total pendapatan lunas</div></div>
<div class="card stat"><div class="n">Rp{{ number_format($summary['mrr']) }}</div><div class="l">MRR (aktif)</div></div>
<div class="card stat"><div class="n">Rp{{ number_format($summary['arr']) }}</div><div class="l">ARR</div></div>
<div class="card stat"><div class="n">Rp{{ number_format($summary['pending']) }}</div><div class="l">Outstanding pending</div></div>
<div class="card stat"><div class="n">Rp{{ number_format($summary['refunded']) }}</div><div class="l">Total refund</div></div>
<div class="card stat"><div class="n">{{ $summary['failed_payments'] }}</div><div class="l">Pembayaran gagal</div></div>
</div>

@if($requests->isNotEmpty())
<div class="card"><h2>Permintaan langganan tenant ({{ $requests->count() }})</h2>
<table><tr><th>Tenant</th><th>Tipe</th><th>Plan</th><th>Catatan</th><th>Aksi</th></tr>
@foreach($requests as $r)
<tr><td>{{ $r->tenant?->company_name }} <code>{{ $r->tenant?->slug }}</code></td><td><span class="badge">{{ $r->type }}</span></td><td>{{ $r->plan?->name ?? '-' }} / {{ $r->billing_cycle }}</td><td class="mut">{{ \Illuminate\Support\Str::limit($r->note, 60) }}</td>
<td>
<form class="inline" method="POST" action="{{ route('saas.billing.requests.approve', $r->getKey()) }}">@csrf<button class="btn" type="submit">Setujui</button></form>
<form class="inline" method="POST" action="{{ route('saas.billing.requests.reject', $r->getKey()) }}">@csrf<button class="btn danger" type="submit">Tolak</button></form>
</td></tr>
@endforeach</table></div>
@endif

<div class="card"><h2>Buat invoice manual</h2>
<form method="POST" action="{{ route('saas.billing.invoice') }}">@csrf
<div class="grid">
<div><label>Subscription<select name="subscription_id" required>
@foreach($subscriptions as $s)<option value="{{ $s->getKey() }}">#{{ $s->getKey() }} — {{ $s->tenant?->company_name }} ({{ $s->plan?->name }}/{{ $s->status }})</option>@endforeach
</select></label></div>
<div><label>Nominal subtotal (Rp)<input type="number" name="amount" min="1" required></label></div>
<div><label>Jatuh tempo (hari)<input type="number" name="due_days" value="7" required></label></div>
<div><label>Kupon (opsional)<input name="coupon_code" placeholder="HEMAT10"></label></div>
<div><label>Pajak (%)<input type="number" name="tax_percent" value="0" min="0" max="100"></label></div>
<div><label>Catatan<input name="notes"></label></div>
</div>
<button class="btn" type="submit">Buat invoice</button></form></div>

<div class="card"><h2>Invoice <a class="btn sec" href="{{ route('saas.billing.export') }}">Export CSV</a></h2>
<table><tr><th>Nomor</th><th>Tenant</th><th>Subtotal</th><th>Diskon</th><th>Pajak</th><th>Total</th><th>Status</th><th>Jatuh tempo</th><th></th><th>Pembayaran</th></tr>
@foreach($invoices as $i)
<tr><td><code>{{ $i->number }}</code></td><td>{{ $i->subscription?->tenant?->slug ?? '-' }}</td>
<td>Rp{{ number_format($i->subtotal ?? $i->amount) }}</td><td>Rp{{ number_format($i->discount_amount) }} {{ $i->coupon_code }}</td><td>Rp{{ number_format($i->tax_amount) }}</td>
<td><strong>Rp{{ number_format($i->amount) }}</strong></td>
<td><span class="badge {{ $i->status === 'paid' ? 'ok' : ($i->status === 'refunded' ? 'bad' : 'warn') }}">{{ $i->status }}</span></td>
<td class="mut">{{ $i->due_at?->toDateString() }}</td>
<td><a href="{{ route('saas.billing.invoice.pdf', $i->getKey()) }}">PDF</a></td>
<td>
@if($i->status === 'pending' && $gateways->isNotEmpty())
<form class="inline" method="POST" action="{{ route('saas.billing.pay', $i->getKey()) }}">@csrf
<select name="gateway" style="width:auto;display:inline-block;margin:0" title="Payment gateway">
@foreach($gateways as $gw)<option value="{{ $gw->code }}" @selected($gw->is_default)>{{ $gw->name }}</option>@endforeach
</select>
<input name="channel" value="{{ optional($gateways->firstWhere('is_default', true))->default_channel }}" placeholder="channel" style="width:78px;display:inline-block;margin:0" title="Channel pembayaran (default diatur di Payment Gateway)">
<button class="btn sec sm" type="submit">Buat Pembayaran</button></form>
@elseif($i->status === 'pending')
<a class="btn sec sm" href="{{ route('saas.gateways') }}">Atur Gateway</a>
@endif
</td></tr>
@endforeach</table>
{{ $invoices->links() }}</div>

<div class="card"><h2>Pembayaran (verifikasi manual / refund)</h2>
<table><tr><th>ID</th><th>Invoice</th><th>Provider</th><th>Nominal</th><th>Refund</th><th>Status</th><th>Aksi</th></tr>
@foreach($payments as $p)
<tr><td>{{ $p->id }}</td><td>{{ $p->invoice?->number }}</td><td>{{ $p->provider_code }}</td><td>Rp{{ number_format($p->amount) }}</td>
<td class="mut">{{ $p->refunded_amount ? 'Rp'.number_format($p->refunded_amount) : '-' }}</td>
<td><span class="badge {{ in_array($p->status, ['verified','refunded']) ? 'ok' : ($p->status === 'failed' ? 'bad' : 'warn') }}">{{ $p->status }}</span></td>
<td>
@php $providerPayload = is_string($p->payload) ? json_decode($p->payload, true) : (is_array($p->payload) ? $p->payload : []); @endphp
@if(! empty($providerPayload['pay_url']))
<a class="btn sec sm" href="{{ $providerPayload['pay_url'] }}" target="_blank" rel="noopener">Link Pembayaran</a>
@endif
@if($p->status === 'pending')
<form class="inline" method="POST" action="{{ route('saas.billing.verify', $p->getKey()) }}">@csrf<button class="btn" type="submit">Verifikasi lunas</button></form>
@endif
@if(in_array($p->status, ['verified', 'partially_refunded'], true) && $p->amount > $p->refunded_amount)
<form class="inline" method="POST" action="{{ route('saas.billing.refund', $p->getKey()) }}">@csrf
<input type="number" name="amount" min="1" max="{{ $p->amount - $p->refunded_amount }}" value="{{ $p->amount - $p->refunded_amount }}" style="width:110px;display:inline-block;margin:0" required>
<input name="reason" placeholder="alasan refund" style="width:140px;display:inline-block;margin:0">
<button class="btn danger" type="submit" onclick="return confirm('Proses refund & terbitkan credit note?')">Refund</button></form>
@endif
</td></tr>
@endforeach</table></div>

<div class="grid">
<div class="card"><h2>Kupon</h2>
<form method="POST" action="{{ route('saas.billing.coupons.store') }}">@csrf
<div class="grid">
<div><label>Kode<input name="code" required></label></div>
<div><label>Tipe<select name="type"><option value="percent">Persen</option><option value="fixed">Nominal tetap</option></select></label></div>
<div><label>Nilai<input type="number" name="value" min="1" required></label></div>
<div><label>Maks pemakaian<input type="number" name="max_uses" min="1"></label></div>
<div><label>Kedaluwarsa<input type="date" name="expires_at"></label></div>
</div>
<button class="btn" type="submit">Simpan kupon</button></form>
<table><tr><th>Kode</th><th>Tipe</th><th>Nilai</th><th>Pakai</th><th>Status</th><th></th></tr>
@forelse($coupons as $c)
<tr><td><code>{{ $c->code }}</code></td><td>{{ $c->type }}</td><td>{{ $c->value }}{{ $c->type === 'percent' ? '%' : '' }}</td><td>{{ $c->used_count }}/{{ $c->max_uses ?? '∞' }}</td>
<td><span class="badge {{ $c->active ? 'ok' : 'bad' }}">{{ $c->active ? 'aktif' : 'nonaktif' }}</span></td>
<td><form class="inline" method="POST" action="{{ route('saas.billing.coupons.toggle', $c->getKey()) }}">@csrf<button class="btn sec" type="submit">Toggle</button></form></td></tr>
@empty<tr><td colspan="6" class="mut">Belum ada kupon.</td></tr>@endforelse</table></div>

<div class="card"><h2>Credit notes / refund</h2>
<table><tr><th>Nomor</th><th>Tenant</th><th>Nominal</th><th>Alasan</th><th>Status</th></tr>
@forelse($creditNotes as $cn)
<tr><td><code>{{ $cn->number }}</code></td><td>{{ $cn->tenant?->slug }}</td><td>Rp{{ number_format($cn->amount) }}</td><td class="mut">{{ \Illuminate\Support\Str::limit($cn->reason, 50) }}</td><td>{{ $cn->status }}</td></tr>
@empty<tr><td colspan="5" class="mut">Belum ada credit note.</td></tr>@endforelse</table></div>
</div>

<div class="card"><h2>Wallet Prabayar Tenant</h2>
<p class="mut">Saldo prabayar dipakai otomatis untuk melunasi invoice langganan tenant (pembayaran provider <code>wallet</code>). Top-up dilakukan manual di sini.</p>
<form method="POST" action="{{ route('saas.wallets.topup') }}">@csrf
<div class="grid">
    <div><label>Tenant<select name="tenant_id" required>@foreach($walletTenants as $t)<option value="{{ $t->id }}">{{ $t->company_name }} ({{ $t->slug }})</option>@endforeach</select></label></div>
    <div><label>Nominal top-up (Rp)<input type="number" name="amount" min="1" required placeholder="100000"></label></div>
    <div><label>Catatan<input name="note" maxlength="500" placeholder="Top-up manual"></label></div>
</div>
<button class="btn" type="submit">Top-up Wallet</button></form>
<table style="margin-top:10px"><tr><th>Tenant</th><th class="table-num">Saldo</th></tr>
@forelse($wallets as $w)
<tr><td>{{ $w->tenant?->company_name ?? '-' }} <span class="mut">{{ $w->tenant?->slug }}</span></td><td class="table-num">Rp{{ number_format((int) $w->balance, 0, ',', '.') }}</td></tr>
@empty<tr><td colspan="2" class="mut">Belum ada wallet.</td></tr>@endforelse</table>
</div>
@endsection
