@extends('saas.layout')
@section('title', 'Lisensi')
@section('content')
<h1>License Management</h1>
<p class="mut">Lisensi terpisah dari langganan: mengatur aktivasi aplikasi dan batas perangkat per produk.</p>
<div class="card">
<table><tr><th>Tenant</th><th>Produk</th><th>Status</th><th>Perangkat</th><th>Kedaluwarsa</th><th>Aksi</th></tr>
@forelse($licenses as $l)
<tr>
<td>{{ $l->tenant?->company_name }}<br><span class="mut"><code>{{ $l->tenant?->slug }}</code></span></td>
<td>{{ $l->product?->name }}</td>
<td><span class="badge {{ $l->isUsable() ? 'ok' : 'bad' }}">{{ $l->status }}</span></td>
<td class="mut">{{ $l->devices->whereNull('revoked_at')->count() }}/{{ $l->device_limit }}</td>
<td class="mut">{{ $l->expires_at?->toDateString() ?? '-' }}</td>
<td>
<form class="inline" method="POST" action="{{ route('saas.licenses.renew', $l->getKey()) }}">@csrf<button class="btn sec" type="submit">Perpanjang</button></form>
@if($l->status === 'active')
<form class="inline" method="POST" action="{{ route('saas.licenses.suspend', $l->getKey()) }}">@csrf<button class="btn sec" type="submit">Suspend</button></form>
@endif
@if($l->status !== 'revoked')
<form class="inline" method="POST" action="{{ route('saas.licenses.revoke', $l->getKey()) }}">@csrf<button class="btn danger" type="submit" onclick="return confirm('Cabut lisensi?')">Cabut</button></form>
@endif
</td>
</tr>
@empty<tr><td colspan="6" class="mut">Belum ada lisensi. Terbitkan dari halaman detail tenant.</td></tr>
@endforelse</table>
{{ $licenses->links() }}
</div>
@endsection
