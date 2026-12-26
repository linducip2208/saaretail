@extends('app.layout')
@section('title', 'Buat Permintaan Pembelian')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/purchase-requisitions">PR</a></li>
            <li class="breadcrumb-item active" aria-current="page">Baru</li>
        </ol></nav>
        <h1 class="page-title">Buat permintaan pembelian</h1>
        <p class="page-subtitle">Draft PR + rincian barang; ajukan setelah tersimpan.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('supply.pr.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Dibutuhkan *</label>
                <input type="date" name="date_needed" class="form-control" value="{{ old('date_needed', ($pr->date_needed ?? now()->addDays(3))->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Catatan</label>
                <input name="notes" class="form-control" value="{{ old('notes') }}" maxlength="1000">
            </div>
        </div>
        <h6 class="mt-4 mb-2">Rincian barang</h6>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th style="min-width:220px;">Produk *</th><th style="width:120px;">Stok kini</th><th style="width:140px;">Qty *</th><th>Alasan</th><th style="width:48px;"></th></tr></thead>
                <tbody id="prRows"></tbody>
            </table>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <button type="button" class="btn btn-light btn-sm" id="prAdd"><i class="bi bi-plus-lg"></i>Tambah baris</button>
            <span class="ms-auto d-flex gap-2">
                <a href="/app/purchase-requisitions" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan draft</button>
            </span>
        </div>
    </form>
</div></div>
@endsection

@push('scripts')
@php($__prProducts = $products->map(fn($p) => ['id' => $p->id, 'label' => $p->name, 'stock' => $p->current_stock]))
@php($__prOld = old('items', [['product_id' => '', 'quantity' => '', 'reason' => '']]))
<script nonce="{{ csp_nonce() }}">
(function(){
  var products = @json($__prProducts);
  var old = @json($__prOld);
  var tbody = document.getElementById('prRows');
  function opts(sel){
    var h = '<option value="">— Pilih produk —</option>';
    products.forEach(function(p){ h += '<option value="' + p.id + '" data-stock="' + p.stock + '"' + (String(p.id) === String(sel) ? ' selected' : '') + '>' + p.label + '</option>'; });
    return h;
  }
  function add(d){
    d = d || {};
    var tr = document.createElement('tr');
    tr.innerHTML = '<td><select class="form-select form-select-sm pr-p">' + opts(d.product_id) + '</select></td>'
      + '<td class="pr-stock text-muted small">' + (d.product_id ? stockOf(d.product_id) : '—') + '</td>'
      + '<td><input type="number" min="1" step="1" class="form-control form-control-sm text-end pr-q" value="' + (d.quantity || '') + '"></td>'
      + '<td><input class="form-control form-control-sm pr-r" maxlength="255" value="' + ((d.reason || '').replace(/"/g, '&quot;')) + '"></td>'
      + '<td><button type="button" class="btn btn-ghost btn-sm text-danger pr-del" title="Hapus"><i class="bi bi-trash"></i></button></td>';
    tbody.appendChild(tr);
    renumber();
  }
  function stockOf(id){
    var p = products.find(function(x){ return String(x.id) === String(id); });
    return p ? p.stock : '—';
  }
  function renumber(){
    Array.prototype.forEach.call(tbody.rows, function(tr, i){
      tr.querySelector('.pr-p').name = 'items[' + i + '][product_id]';
      tr.querySelector('.pr-q').name = 'items[' + i + '][quantity]';
      tr.querySelector('.pr-r').name = 'items[' + i + '][reason]';
    });
  }
  document.getElementById('prAdd').addEventListener('click', function(){ add(); });
  tbody.addEventListener('click', function(e){
    var b = e.target.closest('.pr-del');
    if (b && tbody.rows.length > 1) { b.closest('tr').remove(); renumber(); }
  });
  tbody.addEventListener('change', function(e){
    if (e.target.classList.contains('pr-p')) {
      e.target.closest('tr').querySelector('.pr-stock').textContent = stockOf(e.target.value);
    }
  });
  old.forEach(add);
})();
</script>
@endpush
