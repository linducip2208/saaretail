@extends('saas.layout')
@section('title', 'Invoice '.$invoice->number)
@section('content')
<div class="card" style="border-top:4px solid {{ $brand['primary_color'] ?? '#2563eb' }}">
<div class="top" style="justify-content:space-between">
    <div>
        @if(! empty($brand['logo_url']))<img src="{{ $brand['logo_url'] }}" alt="" style="max-height:42px;margin-bottom:6px"><br>@endif
        <strong style="font-size:16px">{{ $brand['brand_name'] ?? 'SAAS CORE' }}</strong>
        @if(! empty($brand['tagline']))<div class="mut">{{ $brand['tagline'] }}</div>@endif
    </div>
    <div style="text-align:right"><h1 style="margin:0">INVOICE</h1>
    <p class="mut">{{ $brand['invoice_prefix'] ?? 'INV' }}-{{ $invoice->number }} · status {{ $invoice->status }}</p></div>
</div>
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
@if(! empty($brand['email_footer']))<p class="mut" style="margin-top:12px">{{ $brand['email_footer'] }}</p>@endif
@if(empty($brand['hide_platform_branding']))<p class="mut" style="font-size:11px">Dikelola dengan SAAS CORE.</p>@endif
</div>
@endsection
