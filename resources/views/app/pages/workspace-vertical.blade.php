@extends('app.layout')
@section('title', $productLabel.' - Operasional')
@section('content')
<div class="card">
    <h2 style="margin-top:0">{{ $productLabel }} <span class="badge ok">{{ $productTenant->status }}</span></h2>
    <p class="mut">Operasional {{ $productLabel }} untuk <strong>{{ $tenant->company_name }}</strong>.
        Database terisolasi: <code>{{ $productTenant->database_name }}</code> · outlet/cabang aktif #{{ $outletId }}.</p>
    <p style="margin-bottom:0"><a class="btn sec sm" href="{{ route('workspace.index') }}">&larr; Kembali ke Workspace</a></p>
</div>

@if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert bad"><strong>Gagal:</strong> {{ $errors->first() }}</div>@endif

@if($product === 'pos-resto')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:12px">
    <div><h3 style="margin:0">Reservasi Meja Online</h3><p class="mut" style="margin:4px 0 0">Bagikan link reservasi ke pelanggan; reservasi masuk sebagai <code>booked</code> dan bisa ditandai duduk / batal / no-show.</p></div>
    <a class="btn sec sm" target="_blank" rel="noopener" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.resto.reservation', now()->addDays(30), ['productTenant' => $productTenant->slug]) }}">Link Reservasi Online</a>
</div>
<div class="grid gap-2" style="grid-template-columns:repeat(auto-fit,minmax(250px,1fr))">
    <div class="card">
        <h3 style="margin-top:0">Tambah Meja</h3>
        <form method="POST" action="{{ route('workspace.vertical.resto.table.store') }}">@csrf
            <div class="grid gap-2">
                <div><label>Kode<input name="code" required maxlength="30" placeholder="M01"></label></div>
                <div><label>Nama<input name="name" required maxlength="190" placeholder="Meja 01"></label></div>
                <div><label>Area<input name="area" maxlength="80" placeholder="Indoor"></label></div>
                <div><label>Kapasitas<input type="number" name="capacity" min="1" max="100" value="4"></label></div>
            </div>
            <button class="btn sm" type="submit" style="margin-top:8px">Simpan Meja</button>
        </form>
    </div>
    <div class="card">
        <h3 style="margin-top:0">Tambah Menu</h3>
        <form method="POST" action="{{ route('workspace.vertical.resto.menu.store') }}">@csrf
            <div class="grid gap-2">
                <div><label>Nama menu<input name="name" required maxlength="190" placeholder="Nasi Goreng"></label></div>
                <div><label>Harga<input type="number" name="price" required min="0" value="25000"></label></div>
                <div><label>Kategori<input name="category_name" maxlength="120" placeholder="Makanan"></label></div>
                <div><label>Station dapur<select name="station"><option value="grill">grill</option><option value="fry">fry</option><option value="bar">bar</option><option value="">-</option></select></label></div>
            </div>
            <button class="btn sm" type="submit" style="margin-top:8px">Simpan Menu</button>
        </form>
    </div>
    <div class="card">
        <h3 style="margin-top:0">Buat Order</h3>
        <form method="POST" action="{{ route('workspace.vertical.resto.order.store') }}">@csrf
            <div class="grid gap-2">
                <div><label>Meja (opsional)<select name="table_id"><option value="">Tanpa meja / takeaway</option>@foreach($tables as $t)<option value="{{ $t['id'] }}">{{ $t['code'] }} - {{ $t['name'] }} ({{ $t['status'] }})</option>@endforeach</select></label></div>
                <div><label>Menu<select name="menu_item_id" required>@forelse($menu as $m)<option value="{{ $m['id'] }}">{{ $m['name'] }} — Rp{{ number_format((int) $m['price']) }}</option>@empty<option value="">Belum ada menu</option>@endforelse</select></label></div>
                <div><label>Jumlah<input type="number" step="0.01" name="quantity" required min="0.01" value="1"></label></div>
                <div><label>Tamu<input type="number" name="guests" min="1" max="100" value="2"></label></div>
            </div>
            <button class="btn sm" type="submit" style="margin-top:8px">Buat Order</button>
        </form>
    </div>
</div>

<div class="card"><h3 style="margin-top:0">Order RestO</h3>
<div class="table-responsive"><table>
    <tr><th>#</th><th>Nomor</th><th>Status</th><th>Total</th><th>Dibayar</th><th>Aksi</th></tr>
    @forelse($orders as $o)
    <tr>
        <td>{{ $o['id'] }}</td><td><code>{{ $o['number'] }}</code></td><td><span class="badge">{{ $o['status'] }}</span></td>
        <td>Rp{{ number_format((int) $o['total']) }}</td><td>Rp{{ number_format((int) $o['paid_total']) }}</td>
        <td>
            <form class="inline" method="POST" action="{{ route('workspace.vertical.resto.order.transition', $o['id']) }}">@csrf
                <select name="status" style="font-size:11px"><option value="confirmed">confirmed</option><option value="preparing">preparing</option><option value="ready">ready</option><option value="served">served</option><option value="cancelled">cancelled</option></select>
                <button class="btn sec sm" type="submit">Transisi</button>
            </form>
            <form class="inline" method="POST" action="{{ route('workspace.vertical.resto.order.pay', $o['id']) }}">@csrf
                <input type="number" name="paid_amount" value="{{ (int) $o['total'] }}" min="0" style="width:110px;font-size:11px" required>
                <button class="btn sm" type="submit">Bayar</button>
            </form>
        </td>
    </tr>
    @empty<tr><td colspan="6" class="mut">Belum ada order.</td></tr>@endforelse
</table></div></div>

<div class="grid gap-2" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
    <div class="card"><h3 style="margin-top:0">Kitchen Display</h3>
        <table><tr><th>Tiket</th><th>Order</th><th>Station</th><th>Status</th><th>Aksi</th></tr>
        @forelse($tickets as $k)
        <tr><td>#{{ $k['id'] }}</td><td><code>{{ $k['order_number'] }}</code></td><td>{{ $k['station'] ?? '-' }}</td><td><span class="badge">{{ $k['status'] }}</span></td>
        <td><form class="inline" method="POST" action="{{ route('workspace.vertical.resto.kitchen.transition', $k['id']) }}">@csrf
            <select name="status" style="font-size:11px"><option value="firing">firing</option><option value="preparing">preparing</option><option value="ready">ready</option><option value="served">served</option><option value="cancelled">cancelled</option></select>
            <button class="btn sec sm" type="submit">Ubah</button></form></td></tr>
        @empty<tr><td colspan="5" class="mut">Belum ada tiket dapur.</td></tr>@endforelse</table>
    </div>
    <div class="card"><h3 style="margin-top:0">Meja</h3>
        <table><tr><th>Kode</th><th>Nama</th><th>Area</th><th>Status</th><th>Link Pelanggan</th></tr>
        @forelse($tables as $t)
        @php $orderUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.resto', now()->addDays(7), ['productTenant' => $productTenant->slug, 'table' => $t['id']]); @endphp
        <tr><td>{{ $t['code'] }}</td><td>{{ $t['name'] }}</td><td class="mut">{{ $t['area'] ?? '-' }}</td><td><span class="badge">{{ $t['status'] }}</span></td>
        <td style="white-space:nowrap">
            <img src="{{ app(\App\Services\QrCodeService::class)->svgDataUri($orderUrl, 3) }}" width="56" height="56" alt="QR {{ $t['code'] }}" style="vertical-align:middle;border:1px solid #e2e8f0;border-radius:6px;background:#fff">
            <a class="btn sec sm" target="_blank" rel="noopener" href="{{ route('workspace.vertical.resto.table.qr', $t['id']) }}">Cetak QR</a>
            <a class="btn sec sm" target="_blank" rel="noopener" href="{{ $orderUrl }}">Link Pesan</a>
        </td></tr>
        @empty<tr><td colspan="5" class="mut">Belum ada meja.</td></tr>@endforelse</table>
    </div>
</div>
<div class="card"><h3 style="margin-top:0">Menu</h3>
    <table><tr><th>Nama</th><th>Kategori</th><th>Harga</th><th>Station</th></tr>
    @forelse($menu as $m)<tr><td>{{ $m['name'] }}</td><td class="mut">{{ $m['category_name'] ?? '-' }}</td><td>Rp{{ number_format((int) $m['price']) }}</td><td class="mut">{{ $m['station'] ?? '-' }}</td></tr>@empty<tr><td colspan="4" class="mut">Belum ada menu.</td></tr>@endforelse</table>
</div>
<div class="card"><h3 style="margin-top:0">Reservasi Meja</h3>
<div class="table-responsive"><table>
    <tr><th>#</th><th>Pelanggan</th><th>Meja</th><th>Tamu</th><th>Waktu</th><th>Catatan</th><th>Status</th><th>Aksi</th></tr>
    @forelse($reservations as $r)
    <tr>
        <td>{{ $r['id'] }}</td>
        <td>{{ $r['customer_name'] }}<br><span class="mut">{{ $r['phone'] ?? '-' }}@if(!empty($r['email'])) &middot; {{ $r['email'] }}@endif</span></td>
        <td>{{ $r['table_code'] ?? '-' }} <span class="mut">{{ $r['table_name'] ?? '' }}</span></td>
        <td>{{ $r['party_size'] }}</td>
        <td class="mut">{{ $r['reserved_at'] }}</td>
        <td class="mut">{{ \Illuminate\Support\Str::limit((string) ($r['notes'] ?? '-'), 50) }}</td>
        <td><span class="badge">{{ $r['status'] }}</span></td>
        <td>
            @if(in_array($r['status'], ['booked', 'seated'], true))
            <form class="inline" method="POST" action="{{ route('workspace.vertical.resto.reservation.status', $r['id']) }}">@csrf
                <select name="status" style="font-size:11px"><option value="seated">seated</option><option value="cancelled">cancelled</option><option value="no_show">no_show</option></select>
                <button class="btn sec sm" type="submit">Ubah</button>
            </form>
            @else<span class="mut">-</span>@endif
        </td>
    </tr>
    @empty<tr><td colspan="8" class="mut">Belum ada reservasi.</td></tr>@endforelse
</table></div></div>
@endif

@if($product === 'pos-bengkel')
@php $bookingPublicUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.bengkel.booking', now()->addDays(30), ['productTenant' => $productTenant->slug]); @endphp
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
    <div><h3 style="margin:0">Booking Servis Online</h3><p class="mut" style="margin:4px 0 0">Bagikan link booking ke pelanggan; booking masuk sebagai <code>pending</code> lalu konfirmasi &amp; jadikan work order.</p></div>
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <img src="{{ app(\App\Services\QrCodeService::class)->svgDataUri($bookingPublicUrl, 3) }}" width="56" height="56" alt="QR Booking Servis" style="border:1px solid #e2e8f0;border-radius:6px;background:#fff">
        <a class="btn sec sm" target="_blank" rel="noopener" href="{{ route('workspace.vertical.bengkel.booking.qr') }}">Cetak QR Booking</a>
        <a class="btn sec sm" target="_blank" rel="noopener" href="{{ $bookingPublicUrl }}">Link Booking Online</a>
    </div>
</div>
<div class="grid gap-2" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
    <div class="card">
        <h3 style="margin-top:0">Work Order Baru</h3>
        <form method="POST" action="{{ route('workspace.vertical.bengkel.work-order.store') }}">@csrf
            <div class="grid gap-2">
                <div><label>Nama pelanggan<input name="customer_name" required maxlength="190"></label></div>
                <div><label>Telepon<input name="phone" required maxlength="40"></label></div>
                <div><label>Nomor polisi<input name="plate_number" required maxlength="30" placeholder="B 1234 XYZ"></label></div>
                <div><label>Merek kendaraan<input name="brand" required maxlength="80"></label></div>
                <div><label>Jasa utama<input name="labor_name" required maxlength="190" value="Jasa servis"></label></div>
                <div><label>Harga jasa<input type="number" name="labor_price" required min="0" value="150000"></label></div>
                <div><label>Sparepart (opsional)<input name="part_name" maxlength="190" placeholder="Oli mesin"></label></div>
                <div><label>Harga part<input type="number" name="part_price" min="0" value="75000"></label></div>
                <div><label>Qty part<input type="number" name="part_qty" min="1" value="1"></label></div>
            </div>
            <button class="btn sm" type="submit" style="margin-top:8px">Buat Work Order</button>
        </form>
    </div>
    <div class="card">
        <h3 style="margin-top:0">Tambah Item ke Work Order</h3>
        <form method="POST" action="{{ route('workspace.vertical.bengkel.work-order.item', 0) }}" id="bengkelItemForm">@csrf
            <div class="grid gap-2">
                <div><label>Work order<select id="bengkelWoSelect">@forelse($workOrders as $w)<option value="{{ $w['id'] }}">#{{ $w['id'] }} {{ $w['number'] }} ({{ $w['status'] }})</option>@empty<option value="">Belum ada work order</option>@endforelse</select></label></div>
                <div><label>Tipe<select name="type"><option value="labor">Jasa</option><option value="part">Sparepart</option></select></label></div>
                <div><label>Nama item<input name="name" required maxlength="190"></label></div>
                <div><label>Qty<input type="number" name="qty" required min="1" value="1"></label></div>
                <div><label>Harga satuan<input type="number" name="unit_price" required min="0" value="50000"></label></div>
            </div>
            <button class="btn sec sm" type="submit" style="margin-top:8px">Tambah Item</button>
        </form>
        <script nonce="{{ csp_nonce() }}">
            (function(){var f=document.getElementById('bengkelItemForm'),s=document.getElementById('bengkelWoSelect');if(!f||!s)return;function sync(){f.action='{{ url('/app/workspace/vertical/pos-bengkel/work-orders') }}/'+encodeURIComponent(s.value||'0')+'/items';}s.addEventListener('change',sync);sync();})();
        </script>
    </div>
</div>
<div class="card"><h3 style="margin-top:0">Work Order Bengkel</h3>
<div class="table-responsive"><table>
    <tr><th>#</th><th>Nomor</th><th>Pelanggan</th><th>Kendaraan</th><th>Status</th><th>Estimasi</th><th>Aksi</th><th>Link Pelanggan</th></tr>
    @forelse($workOrders as $w)
    <tr>
        <td>{{ $w['id'] }}</td><td><code>{{ $w['number'] }}</code></td>
        <td>{{ $w['customer_name'] }}<br><span class="mut">{{ $w['phone'] }}</span></td>
        <td>{{ $w['plate_number'] }}<br><span class="mut">{{ $w['brand'] }}</span></td>
        <td><span class="badge">{{ $w['status'] }}</span></td>
        <td>Rp{{ number_format((int) $w['estimated_total']) }}</td>
        <td><form class="inline" method="POST" action="{{ route('workspace.vertical.bengkel.work-order.transition', $w['id']) }}">@csrf
            <select name="status" style="font-size:11px"><option value="estimated">estimated</option><option value="approved">approved</option><option value="in_progress">in_progress</option><option value="qc">qc</option><option value="rework">rework</option><option value="completed">completed</option><option value="invoiced">invoiced</option><option value="paid">paid</option><option value="cancelled">cancelled</option></select>
            <button class="btn sec sm" type="submit">Transisi</button></form></td>
        <td style="white-space:nowrap"><a class="btn sec sm" target="_blank" rel="noopener" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.bengkel', now()->addDays(7), ['productTenant' => $productTenant->slug, 'workOrder' => $w['id']]) }}">Link Approval</a>
            <a class="btn sec sm" target="_blank" rel="noopener" href="{{ route('workspace.vertical.bengkel.work-order.qr', $w['id']) }}">QR</a></td>
    </tr>
    @empty<tr><td colspan="8" class="mut">Belum ada work order.</td></tr>@endforelse
</table></div></div>
<div class="card"><h3 style="margin-top:0">Booking Servis Online</h3>
<div class="table-responsive"><table>
    <tr><th>#</th><th>Nomor</th><th>Pelanggan</th><th>Kendaraan</th><th>Jadwal</th><th>Keluhan</th><th>Status</th><th>Aksi</th></tr>
    @forelse($bookings as $b)
    <tr>
        <td>{{ $b['id'] }}</td><td><code>{{ $b['number'] }}</code></td>
        <td>{{ $b['customer_name'] }}<br><span class="mut">{{ $b['phone'] }}</span></td>
        <td>{{ $b['plate_number'] }}<br><span class="mut">{{ $b['brand'] ?? '-' }}</span></td>
        <td class="mut">{{ $b['preferred_date'] ?? '-' }} {{ $b['preferred_time'] ?? '' }}</td>
        <td class="mut">{{ \Illuminate\Support\Str::limit((string) ($b['complaint'] ?? '-'), 60) }}</td>
        <td><span class="badge">{{ $b['status'] }}</span></td>
        <td>
            @if($b['status'] === 'pending')
            <form class="inline" method="POST" action="{{ route('workspace.vertical.bengkel.booking.confirm', $b['id']) }}">@csrf<button class="btn sec sm" type="submit">Konfirmasi</button></form>
            @endif
            @if($b['status'] === 'confirmed')
            <form class="inline" method="POST" action="{{ route('workspace.vertical.bengkel.booking.convert', $b['id']) }}">@csrf
                <input name="labor_name" value="Jasa servis" style="width:100px;font-size:11px">
                <input type="number" name="labor_price" min="0" value="0" style="width:90px;font-size:11px">
                <button class="btn sm" type="submit">Jadikan Work Order</button>
            </form>
            @endif
            @if(in_array($b['status'], ['pending', 'confirmed'], true))
            <form class="inline" method="POST" action="{{ route('workspace.vertical.bengkel.booking.cancel', $b['id']) }}">@csrf<button class="btn danger sm" type="submit">Batal</button></form>
            @endif
            @if($b['work_order_id'])
            <span class="mut">WO #{{ $b['work_order_id'] }}</span>
            @endif
        </td>
    </tr>
    @empty<tr><td colspan="8" class="mut">Belum ada booking online.</td></tr>@endforelse
</table></div></div>
@endif

@if($product === 'pos-laundry')
<div class="grid gap-2" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
    <div class="card"><h3 style="margin-top:0">Tambah Layanan</h3>
        <form method="POST" action="{{ route('workspace.vertical.laundry.service.store') }}">@csrf
            <div class="grid gap-2">
                <div><label>Kode<input name="code" required maxlength="60" placeholder="CK"></label></div>
                <div><label>Nama layanan<input name="name" required maxlength="190" placeholder="Cuci Kering"></label></div>
                <div><label>Tipe<select name="type"><option value="weight">Kiloan</option><option value="unit">Satuan</option><option value="package">Paket</option></select></label></div>
                <div><label>Harga<input type="number" name="price" required min="0" value="7000"></label></div>
                <div><label>Estimasi jam<input type="number" name="estimated_hours" min="1" value="24"></label></div>
            </div>
            <button class="btn sm" type="submit" style="margin-top:8px">Simpan Layanan</button>
        </form>
    </div>
    <div class="card"><h3 style="margin-top:0">Order Laundry Baru</h3>
        <form method="POST" action="{{ route('workspace.vertical.laundry.order.store') }}">@csrf
            <div class="grid gap-2">
                <div><label>Layanan<select name="laundry_service_id" required>@forelse($services as $s)<option value="{{ $s['id'] }}">{{ $s['name'] }} ({{ $s['type'] }}) — Rp{{ number_format((int) $s['price']) }}</option>@empty<option value="">Belum ada layanan</option>@endforelse</select></label></div>
                <div><label>Jumlah / berat (kg)<input type="number" step="0.01" name="qty" required min="0.01" value="3.5"></label></div>
                <div><label>Deposit<input type="number" name="deposit" min="0" value="0"></label></div>
                <div><label>Nama pelanggan (opsional, untuk notifikasi)<input name="customer_name" maxlength="190" placeholder="Budi"></label></div>
                <div><label>No. WA pelanggan (opsional)<input name="customer_phone" maxlength="40" placeholder="0812..."></label></div>
                <div><label>Email pelanggan (opsional)<input type="email" name="customer_email" maxlength="190" placeholder="nama@email.com"></label></div>
                <div><label><input type="checkbox" name="express" value="1" style="width:auto"> Express (+50%)</label></div>
                <div><label><input type="checkbox" name="pickup_delivery" value="1" style="width:auto"> Pickup / delivery</label></div>
                <div><label>Alamat<input name="address" maxlength="500"></label></div>
            </div>
            <button class="btn sm" type="submit" style="margin-top:8px">Buat Order Laundry</button>
        </form>
    </div>
    <div class="card"><h3 style="margin-top:0">Jadwal Pickup / Delivery</h3>
        <form method="POST" action="{{ route('workspace.vertical.laundry.order.pickup', 0) }}" id="laundryPickupForm">@csrf
            <div class="grid gap-2">
                <div><label>Order<select id="laundryOrderSelect">@forelse($orders as $o)<option value="{{ $o['id'] }}">#{{ $o['id'] }} {{ $o['number'] }} ({{ $o['status'] }})</option>@empty<option value="">Belum ada order</option>@endforelse</select></label></div>
                <div><label>Tipe<select name="type"><option value="delivery">Delivery</option><option value="pickup">Pickup</option></select></label></div>
                <div><label>Kurir<input name="courier_name" maxlength="120"></label></div>
                <div><label>Jadwal<input type="datetime-local" name="scheduled_at"></label></div>
                <div><label>Alamat<input name="address" maxlength="500"></label></div>
            </div>
            <button class="btn sec sm" type="submit" style="margin-top:8px">Simpan Jadwal</button>
        </form>
        <script nonce="{{ csp_nonce() }}">
            (function(){var f=document.getElementById('laundryPickupForm'),s=document.getElementById('laundryOrderSelect');if(!f||!s)return;function sync(){f.action='{{ url('/app/workspace/vertical/pos-laundry/orders') }}/'+encodeURIComponent(s.value||'0')+'/pickup';}s.addEventListener('change',sync);sync();})();
        </script>
    </div>
</div>
<div class="card"><h3 style="margin-top:0">Order Laundry</h3>
<div class="table-responsive"><table>
    <tr><th>#</th><th>Nomor</th><th>Status</th><th>Total</th><th>Sisa</th><th>Express</th><th>Aksi</th><th>Link Pelanggan</th></tr>
    @forelse($orders as $o)
    <tr><td>{{ $o['id'] }}</td><td><code>{{ $o['number'] }}</code></td><td><span class="badge">{{ $o['status'] }}</span></td>
    <td>Rp{{ number_format((int) $o['total']) }}</td><td>Rp{{ number_format((int) $o['remaining']) }}</td><td>{{ $o['is_express'] ? 'Ya' : '-' }}</td>
    <td><form class="inline" method="POST" action="{{ route('workspace.vertical.laundry.order.transition', $o['id']) }}">@csrf
        <select name="status" style="font-size:11px"><option value="washing">washing</option><option value="drying">drying</option><option value="ironing">ironing</option><option value="packing">packing</option><option value="qc">qc</option><option value="rewash">rewash</option><option value="ready">ready</option><option value="delivered">delivered</option><option value="picked_up">picked_up</option><option value="paid">paid</option><option value="cancelled">cancelled</option></select>
        <button class="btn sec sm" type="submit">Transisi</button></form></td>
    <td style="white-space:nowrap"><a class="btn sec sm" target="_blank" rel="noopener" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('vertical.public.laundry', now()->addDays(30), ['productTenant' => $productTenant->slug, 'order' => $o['id']]) }}">Link Tracking</a>
        <a class="btn sec sm" target="_blank" rel="noopener" href="{{ route('workspace.vertical.laundry.order.qr', $o['id']) }}">QR</a></td></tr>
    @empty<tr><td colspan="8" class="mut">Belum ada order laundry.</td></tr>@endforelse
</table></div></div>
<div class="grid gap-2" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
    <div class="card"><h3 style="margin-top:0">Layanan</h3>
        <table><tr><th>Kode</th><th>Nama</th><th>Tipe</th><th>Harga</th></tr>
        @forelse($services as $s)<tr><td>{{ $s['code'] }}</td><td>{{ $s['name'] }}</td><td class="mut">{{ $s['type'] }}</td><td>Rp{{ number_format((int) $s['price']) }}</td></tr>@empty<tr><td colspan="4" class="mut">Belum ada layanan.</td></tr>@endforelse</table>
    </div>
    <div class="card"><h3 style="margin-top:0">Pickup / Delivery</h3>
        <table><tr><th>#</th><th>Order</th><th>Tipe</th><th>Status</th><th>Kurir</th></tr>
        @forelse($pickups as $p)<tr><td>{{ $p['id'] }}</td><td><code>{{ $p['order_number'] }}</code></td><td>{{ $p['type'] }}</td><td><span class="badge">{{ $p['status'] }}</span></td><td class="mut">{{ $p['courier_name'] ?? '-' }}</td></tr>@empty<tr><td colspan="5" class="mut">Belum ada jadwal.</td></tr>@endforelse</table>
    </div>
</div>
@endif

@if($product === 'pos-apotek')
<div class="grid gap-2" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
    <div class="card"><h3 style="margin-top:0">Tambah Obat</h3>
        <form method="POST" action="{{ route('workspace.vertical.apotek.medicine.store') }}">@csrf
            <div class="grid gap-2">
                <div><label>SKU<input name="sku" required maxlength="60" placeholder="PARA-500"></label></div>
                <div><label>Nama obat<input name="name" required maxlength="190"></label></div>
                <div><label>Nama generik<input name="generic_name" maxlength="190"></label></div>
                <div><label>Kategori<input name="category" maxlength="100"></label></div>
                <div><label>Satuan<input name="unit" maxlength="30" value="tablet"></label></div>
                <div><label>Harga<input type="number" name="price" required min="0" value="1500"></label></div>
                <div><label>Min stok<input type="number" step="0.001" name="min_stock" min="0" value="10"></label></div>
                <div><label><input type="checkbox" name="is_controlled" value="1" style="width:auto"> Obat terkontrol</label></div>
            </div>
            <button class="btn sm" type="submit" style="margin-top:8px">Simpan Obat</button>
        </form>
    </div>
    <div class="card"><h3 style="margin-top:0">Tambah Batch / Stok</h3>
        <form method="POST" action="{{ route('workspace.vertical.apotek.batch.store') }}">@csrf
            <div class="grid gap-2">
                <div><label>Obat<select name="medicine_id" required>@forelse($medicines as $m)<option value="{{ $m['id'] }}">{{ $m['name'] }} ({{ $m['sku'] }})</option>@empty<option value="">Belum ada obat</option>@endforelse</select></label></div>
                <div><label>No. batch<input name="batch_number" required maxlength="80"></label></div>
                <div><label>Kedaluwarsa<input type="date" name="expired_date" required></label></div>
                <div><label>Jumlah<input type="number" step="0.001" name="quantity" required min="0.001"></label></div>
                <div><label>Harga beli<input type="number" name="cost_price" min="0" value="600"></label></div>
            </div>
            <button class="btn sm" type="submit" style="margin-top:8px">Simpan Batch</button>
        </form>
    </div>
    <div class="card"><h3 style="margin-top:0">Resep Baru</h3>
        <form method="POST" action="{{ route('workspace.vertical.apotek.prescription.store') }}">@csrf
            <div class="grid gap-2">
                <div><label>Pasien<input name="patient_name" required maxlength="190"></label></div>
                <div><label>Telepon pasien<input name="patient_phone" maxlength="40"></label></div>
                <div><label>Dokter<input name="doctor_name" maxlength="150"></label></div>
                <div><label>Obat<select name="medicine_id" required>@forelse($medicines as $m)<option value="{{ $m['id'] }}">{{ $m['name'] }} — Rp{{ number_format((int) $m['price']) }}</option>@empty<option value="">Belum ada obat</option>@endforelse</select></label></div>
                <div><label>Jumlah<input type="number" step="0.01" name="quantity" required min="0.01" value="10"></label></div>
                <div><label>Dosis / aturan pakai<input name="dosage" maxlength="120" placeholder="3x1 setelah makan"></label></div>
                <div><label>Obat tambahan (opsional)<select name="medicine_id_2"><option value="">-</option>@foreach($medicines as $m)<option value="{{ $m['id'] }}">{{ $m['name'] }} — Rp{{ number_format((int) $m['price']) }}</option>@endforeach</select></label></div>
                <div><label>Jumlah obat tambahan<input type="number" step="0.01" name="quantity_2" min="0.01" value="1"></label></div>
                <div><label>Dosis obat tambahan<input name="dosage_2" maxlength="120"></label></div>
            </div>
            <button class="btn sm" type="submit" style="margin-top:8px">Buat Resep</button>
        </form>
        <p class="mut" style="font-size:11px;margin:8px 0 0">Validasi &amp; dispensing resep hanya dapat dilakukan user tenant dengan role <code>apoteker</code>/<code>pharmacist</code>. Peringatan interaksi obat tampil saat resep dibuat/direview.</p>
    </div>
</div>
<div class="card"><h3 style="margin-top:0">Resep</h3>
<div class="table-responsive"><table>
    <tr><th>#</th><th>Nomor</th><th>Pasien</th><th>Dokter</th><th>Status</th><th>Validasi / Dispensing</th></tr>
    @forelse($prescriptions as $rx)
    <tr><td>{{ $rx['id'] }}</td><td><code>{{ $rx['number'] }}</code></td><td>{{ $rx['patient_name'] }}</td><td class="mut">{{ $rx['doctor_name'] ?? '-' }}</td><td><span class="badge">{{ $rx['status'] }}</span></td>
    <td>
        <form class="inline" method="POST" action="{{ route('workspace.vertical.apotek.prescription.validate', $rx['id']) }}">@csrf<button class="btn sec sm" type="submit">Validasi Farmasis</button></form>
        <form class="inline" method="POST" action="{{ route('workspace.vertical.apotek.prescription.dispense', $rx['id']) }}">@csrf<button class="btn sm" type="submit">Dispensing FEFO</button></form>
    </td></tr>
    @empty<tr><td colspan="6" class="mut">Belum ada resep.</td></tr>@endforelse
</table></div></div>
<div class="grid gap-2" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
    <div class="card"><h3 style="margin-top:0">Batch &amp; Stok</h3>
        <div class="table-responsive"><table><tr><th>Obat</th><th>Batch</th><th>Expired</th><th>Qty</th><th>Recall</th></tr>
        @forelse($batches as $b)<tr><td>{{ $b['medicine_name'] }}</td><td>{{ $b['batch_number'] }} @if(! empty($b['recalled_at']))<span class="badge bad" title="{{ $b['recall_reason'] }}">RECALLED</span>@endif</td><td class="mut">{{ $b['expired_date'] }}</td><td>{{ rtrim(rtrim(number_format((float) $b['quantity'], 3, '.', ''), '0'), '.') ?: '0' }}</td>
        <td>
            @if(empty($b['recalled_at']))
            <form class="inline" method="POST" action="{{ route('workspace.vertical.apotek.batch.recall', $b['id']) }}">@csrf
                <input name="reason" required maxlength="255" placeholder="Alasan recall" style="width:110px;font-size:11px">
                <button class="btn danger sm" type="submit" data-confirm="Tandai batch ini recall? Batch tidak akan dipakai FEFO.">Recall</button>
            </form>
            @else<span class="mut">{{ $b['recall_reason'] ?? 'recalled' }}</span>
            <form class="inline" method="POST" action="{{ route('workspace.vertical.apotek.batch.unrecall', $b['id']) }}">@csrf<button class="btn sec sm" type="submit">Pulihkan</button></form>@endif
        </td></tr>@empty<tr><td colspan="5" class="mut">Belum ada batch.</td></tr>@endforelse</table></div>
    </div>
    <div class="card"><h3 style="margin-top:0">Kedaluwarsa &le; 30 hari</h3>
        <table><tr><th>Obat</th><th>Batch</th><th>Expired</th><th>Qty</th></tr>
        @forelse($expiring as $e)<tr><td>{{ $e['medicine_name'] }}</td><td>{{ $e['batch_number'] }}</td><td class="mut">{{ $e['expired_date'] }}</td><td>{{ $e['quantity'] }}</td></tr>@empty<tr><td colspan="4" class="mut">Tidak ada batch mendekati kedaluwarsa.</td></tr>@endforelse</table>
    </div>
    <div class="card"><h3 style="margin-top:0">Master Obat</h3>
        <table><tr><th>SKU</th><th>Nama</th><th>Harga</th></tr>
        @forelse($medicines as $m)<tr><td>{{ $m['sku'] }}</td><td>{{ $m['name'] }} @if($m['is_controlled'])<span class="badge bad">terkontrol</span>@endif</td><td>Rp{{ number_format((int) $m['price']) }}</td></tr>@empty<tr><td colspan="3" class="mut">Belum ada obat.</td></tr>@endforelse</table>
    </div>
    <div class="card"><h3 style="margin-top:0">Peringatan Interaksi Obat</h3>
        <form method="POST" action="{{ route('workspace.vertical.apotek.interaction.store') }}" style="margin-bottom:10px">@csrf
            <div class="grid gap-2">
                <div><label>Obat A<select name="medicine_a_id" required>@forelse($medicines as $m)<option value="{{ $m['id'] }}">{{ $m['name'] }}</option>@empty<option value="">Belum ada</option>@endforelse</select></label></div>
                <div><label>Obat B<select name="medicine_b_id" required>@forelse($medicines as $m)<option value="{{ $m['id'] }}">{{ $m['name'] }}</option>@empty<option value="">Belum ada</option>@endforelse</select></label></div>
                <div><label>Tingkat<select name="severity"><option value="minor">minor</option><option value="moderate" selected>moderate</option><option value="major">major</option></select></label></div>
                <div><label>Catatan<input name="note" maxlength="255" placeholder="mis. risiko perdarahan"></label></div>
            </div>
            <button class="btn sec sm" type="submit" style="margin-top:8px">Simpan Interaksi</button>
        </form>
        <table><tr><th>Pasangan</th><th>Tingkat</th><th>Catatan</th><th></th></tr>
        @forelse($interactions as $i)<tr><td>{{ $i['medicine_a'] }} + {{ $i['medicine_b'] }}</td><td><span class="badge {{ $i['severity'] === 'major' ? 'bad' : 'warn' }}">{{ strtoupper($i['severity']) }}</span></td><td class="mut">{{ $i['note'] ?? '-' }}</td>
        <td><form class="inline" method="POST" action="{{ route('workspace.vertical.apotek.interaction.destroy', $i['id']) }}">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form></td></tr>@empty<tr><td colspan="4" class="mut">Belum ada pasangan interaksi.</td></tr>@endforelse</table>
    </div>
</div>
@endif
@endsection
