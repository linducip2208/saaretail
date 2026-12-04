@extends('saas.layout')
@section('title', 'Billing')
@section('content')
<h1>Billing</h1>
<div class="card"><h2>Buat invoice manual</h2>
<form method="POST" action="{{ route('saas.billing.invoice') }}">@csrf
<label>ID subscription</label><input name="subscription_id" required>
<label>Nominal (Rp)</label><input type="number" name="amount" min="1" required>
<label>Jatuh tempo (hari)</label><input type="number" name="due_days" value="7" required>
<button class="btn" type="submit">Buat invoice</button></form></div>
<div class="card"><h2>Invoice</h2>
<table><tr><th>Nomor</th><th>Subs</th><th>Nominal</th><th>Status</th><th>Jatuh tempo</th></tr>
@foreach($invoices as $i)<tr><td><code>{{ $i->number }}</code></td><td>{{ $i->subscription_id }}</td><td>Rp{{ number_format($i->amount) }}</td><td><span class="badge {{ $i->status === 'paid' ? 'ok' : 'warn' }}">{{ $i->status }}</span></td><td class="mut">{{ $i->due_at }}</td></tr>@endforeach</table>
{{ $invoices->links() }}</div>
<div class="card"><h2>Pembayaran (verifikasi manual transfer)</h2>
<table><tr><th>ID</th><th>Invoice</th><th>Provider</th><th>Nominal</th><th>Status</th><th></th></tr>
@foreach($payments as $p)<tr><td>{{ $p->id }}</td><td>{{ $p->subscription_invoice_id }}</td><td>{{ $p->provider_code }}</td><td>Rp{{ number_format($p->amount) }}</td><td>{{ $p->status }}</td>
<td>@if($p->status === 'pending')<form class="inline" method="POST" action="{{ route('saas.billing.verify', $p->getKey()) }}">@csrf<button class="btn" type="submit">Verifikasi lunas</button></form>@endif</td></tr>@endforeach</table></div>
@endsection
