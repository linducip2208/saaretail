@extends('saas.layout')
@section('title', 'Invoice '.$invoice->number)
@section('content')
<div class="card">
<h1>INVOICE</h1>
<p class="mut">{{ $invoice->number }} · status {{ $invoice->status }}</p>
<table>
<tr><td>Tenant</td><td>{{ $invoice->subscription?->tenant?->company_name }} ({{ $invoice->subscription?->tenant?->slug }})</td></tr>
<tr><td>Plan</td><td>{{ $invoice->subscription?->plan?->name }} / {{ $invoice->subscription?->billing_cycle }}</td></tr>
<tr><td>Subtotal</td><td>Rp{{ number_format($invoice->subtotal ?? $invoice->amount) }}</td></tr>
<tr><td>Diskon</td><td>Rp{{ number_format($invoice->discount_amount) }} {{ $invoice->coupon_code ? '('.$invoice->coupon_code.')' : '' }}</td></tr>
<tr><td>Pajak</td><td>Rp{{ number_format($invoice->tax_amount) }}</td></tr>
<tr><td><strong>Total</strong></td><td><strong>Rp{{ number_format($invoice->amount) }}</strong></td></tr>
<tr><td>Jatuh tempo</td><td>{{ $invoice->due_at?->toDateTimeString() }}</td></tr>
<tr><td>Dibayar</td><td>{{ $invoice->paid_at?->toDateTimeString() ?? '-' }}</td></tr>
</table>
@if($invoice->notes)<p class="mut">Catatan: {{ $invoice->notes }}</p>@endif
</div>
@endsection
