@extends('app.layout')
@section('title', 'Buat Retur Supplier')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/supplier-returns">Retur Supplier</a></li>
            <li class="breadcrumb-item active" aria-current="page">Baru</li>
        </ol></nav>
        <h1 class="page-title">Buat retur supplier</h1>
        <p class="page-subtitle">Kembalikan barang ke supplier; stok berkurang saat diterima.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('sales.supplier-returns.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Supplier *</label>
                <select name="supplier_id" class="form-select" required>
                    @foreach($suppliers as $s)
                    <option value="{{ $s->id }}" {{ (string) old('supplier_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">PO terkait (opsional)</label>
                <select name="purchase_order_id" class="form-select">
                    <option value="">— Tanpa PO —</option>
                    @foreach($orders as $o)
                    <option value="{{ $o->id }}" {{ (string) old('purchase_order_id') === (string) $o->id ? 'selected' : '' }}>{{ $o->po_number }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <h6 class="mt-4 mb-2">Rincian barang</h6>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th style="min-width:220px;">Produk *</th><th style="width:140px;">Qty *</th><th style="width:180px;">Harga (Rp) *</th><th style="width:48px;"></th></tr></thead>
                <tbody id="srRows"></tbody>
            </table>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <button type="button" class="btn btn-light btn-sm" id="srAdd"><i class="bi bi-plus-lg"></i>Tambah baris</button>
            <span class="ms-auto d-flex gap-2">
                <a href="/app/supplier-returns" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan draft</button>
            </span>
        </div>
        <div class="row g-3 mt-2">
            <div class="col-md-8">
                <label class="form-label">Alasan *</label>
                <input name="reason" class="form-control" value="{{ old('reason') }}" maxlength="1000" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Catatan</label>
                <input name="notes" class="form-control" value="{{ old('notes') }}" maxlength="1000">
            </div>
        </div>
    </form>
</div></div>
@endsection

@push('scripts')
@php($__srProducts = $products->map(fn($p) => ['id' => $p->id, 'label' => $p->name]))
@php($__srOld = old('items', [['product_id' => '', 'quantity' => '', 'unit_price' => '']]))
<script nonce="{{ csp_nonce() }}">
(function(){
  var products = @json($__srProducts);
  var old = @json($__srOld);
  var tbody = document.getElementById('srRows');
  function opts(sel){
    var h = '<option value="">— Pilih produk —</option>';
    products.forEach(function(p){ h += '<option value="' + p.id + '"' + (String(p.id) === String(sel) ? ' selected' : '') + '>' + p.label + '</option>'; });
    return h;
  }
  function add(d){
    d = d || {};
    var tr = document.createElement('tr');
    tr.innerHTML = '<td><select class="form-select form-select-sm s-p">' + opts(d.product_id) + '</select></td>'
      + '<td><input type="number" min="1" max="100000" step="1" class="form-control form-control-sm text-end s-q" value="' + (d.quantity || '') + '"></td>'
      + '<td><input type="number" min="0" step="0.01" class="form-control form-control-sm text-end s-h" value="' + (d.unit_price || '') + '"></td>'
      + '<td><button type="button" class="btn btn-ghost btn-sm text-danger s-del" title="Hapus"><i class="bi bi-trash"></i></button></td>';
    tbody.appendChild(tr);
    renumber();
  }
  function renumber(){
    Array.prototype.forEach.call(tbody.rows, function(tr, i){
      tr.querySelector('.s-p').name = 'items[' + i + '][product_id]';
      tr.querySelector('.s-q').name = 'items[' + i + '][quantity]';
      tr.querySelector('.s-h').name = 'items[' + i + '][unit_price]';
    });
  }
  document.getElementById('srAdd').addEventListener('click', function(){ add(); });
  tbody.addEventListener('click', function(e){
    var b = e.target.closest('.s-del');
    if (b && tbody.rows.length > 1) { b.closest('tr').remove(); renumber(); }
  });
  old.forEach(add);
})();
</script>
@endpush
