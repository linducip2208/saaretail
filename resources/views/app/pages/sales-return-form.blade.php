@extends('app.layout')
@section('title', 'Buat Retur Penjualan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/sales-returns">Retur</a></li>
            <li class="breadcrumb-item active" aria-current="page">Baru</li>
        </ol></nav>
        <h1 class="page-title">Buat retur penjualan</h1>
        <p class="page-subtitle">Qty tidak bisa melebihi sisa yang belum di-refund.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="card"><div class="card-body">
    <form method="GET" action="/app/sales/returns/baru" class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label">Order sumber</label>
            <select name="order_id" class="form-select" onchange="this.form.submit()">
                <option value="">— Pilih order —</option>
                @foreach($orders as $o)
                <option value="{{ $o->id }}" {{ (int) request('order_id') === (int) $o->id ? 'selected' : '' }}>{{ $o->order_number }}</option>
                @endforeach
            </select>
        </div>
    </form>
    @if($order)
    <form method="POST" action="{{ route('sales.returns.store') }}">
        @csrf
        <input type="hidden" name="order_id" value="{{ $order->id }}">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th style="width:48px;"></th><th>Produk</th><th class="table-num">Dibeli</th><th class="table-num">Sudah refund</th><th style="width:140px;">Qty retur</th><th style="width:160px;">Harga (Rp)</th></tr></thead>
                <tbody>
                    @foreach($order->orderItems as $idx => $it)
                    <tr>
                        <td><input type="checkbox" class="form-check-input ret-check" checked></td>
                        <td>{{ $it->product?->name ?? 'Produk #'.$it->product_id }}<input type="hidden" name="items[{{ $idx }}][product_id]" value="{{ $it->product_id }}"></td>
                        <td class="table-num">{{ number_format($it->quantity) }}</td>
                        <td class="table-num">{{ number_format($it->refunded_qty ?? 0) }}</td>
                        <td><input type="number" name="items[{{ $idx }}][quantity]" min="0" max="{{ max(0, $it->quantity - ($it->refunded_qty ?? 0)) }}" step="1" class="form-control form-control-sm text-end ret-qty" value="0"></td>
                        <td><input type="number" name="items[{{ $idx }}][unit_price]" min="0" step="0.01" class="form-control form-control-sm text-end" value="{{ $it->unit_price }}"></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-8">
                <label class="form-label">Alasan *</label>
                <input name="reason" class="form-control" value="{{ old('reason') }}" maxlength="1000" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Catatan</label>
                <input name="notes" class="form-control" value="{{ old('notes') }}" maxlength="1000">
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan retur (pending)</button>
            <a href="/app/sales-returns" class="btn btn-light">Batal</a>
        </div>
    </form>
    @else
    <p class="text-muted mb-0">Pilih order sumber untuk memuat rincian barangnya.</p>
    @endif
</div></div>
@endsection

@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function(){
  // Baris tak dicentang / qty 0 dinonaktifkan agar tidak ikut terkirim.
  document.querySelectorAll('form[action$="returns"]').forEach(function(f){
    if (f.method.toUpperCase() !== 'POST') return;
    f.addEventListener('submit', function(){
      f.querySelectorAll('tbody tr').forEach(function(tr){
        var c = tr.querySelector('.ret-check'), q = tr.querySelector('.ret-qty');
        if (c && q && (!c.checked || parseInt(q.value || 0) <= 0)) {
          tr.querySelectorAll('input').forEach(function(i){ i.disabled = true; });
        }
      });
    });
  });
})();
</script>
@endpush
