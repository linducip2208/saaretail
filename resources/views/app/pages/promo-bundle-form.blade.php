@extends('app.layout')
@section('title', 'Buat Bundling')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/promotions">Promosi</a></li>
            <li class="breadcrumb-item active" aria-current="page">Baru</li>
        </ol></nav>
        <h1 class="page-title">Buat bundling</h1>
        <p class="page-subtitle">Paket hemat berisi beberapa produk.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('promo.bundles.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Nama paket *</label>
                <input name="name" class="form-control" value="{{ old('name') }}" maxlength="255" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Harga bundle (Rp) *</label>
                <input type="number" name="bundle_price" min="1" step="0.01" id="bundlePrice" class="form-control" value="{{ old('bundle_price') }}" required>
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
        <div class="row g-3 mt-1">
            <div class="col-md-3">
                <label class="form-label">Mulai</label>
                <input type="date" name="start_date" class="form-control" value="{{ old('start_date') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Berakhir</label>
                <input type="date" name="end_date" class="form-control" value="{{ old('end_date') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Deskripsi</label>
                <input name="description" class="form-control" value="{{ old('description') }}" maxlength="1000">
            </div>
        </div>
        <div class="mt-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="bundleActive" name="active" value="1" {{ old('active', true) ? 'checked' : '' }}>
                <label class="form-check-label" for="bundleActive">Aktif</label>
            </div>
        </div>
        <h6 class="mt-3 mb-2">Isi paket <small class="text-muted" id="bundleNormal"></small></h6>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th style="min-width:220px;">Produk *</th><th style="width:140px;">Qty *</th><th style="width:48px;"></th></tr></thead>
                <tbody id="bundleRows"></tbody>
            </table>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <button type="button" class="btn btn-light btn-sm" id="bundleAdd"><i class="bi bi-plus-lg"></i>Tambah produk</button>
            <span class="ms-auto d-flex gap-2">
                <a href="/app/promotions" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan bundling</button>
            </span>
        </div>
    </form>
</div></div>
@endsection

@push('scripts')
@php($__bProducts = $products->map(fn($p) => ['id' => $p->id, 'label' => $p->name, 'price' => (float) ($p->selling_price ?? 0)]))
@php($__bOld = old('items', [['product_id' => '', 'quantity' => 1]]))
<script nonce="{{ csp_nonce() }}">
(function(){
  var products = @json($__bProducts);
  var old = @json($__bOld);
  var tbody = document.getElementById('bundleRows');
  function opts(sel){
    var h = '<option value="">— Pilih produk —</option>';
    products.forEach(function(p){ h += '<option value="' + p.id + '" data-price="' + p.price + '"' + (String(p.id) === String(sel) ? ' selected' : '') + '>' + p.label + '</option>'; });
    return h;
  }
  function add(d){
    d = d || {};
    var tr = document.createElement('tr');
    tr.innerHTML = '<td><select class="form-select form-select-sm b-p">' + opts(d.product_id) + '</select></td>'
      + '<td><input type="number" min="1" max="999" step="1" class="form-control form-control-sm text-end b-q" value="' + (d.quantity || 1) + '"></td>'
      + '<td><button type="button" class="btn btn-ghost btn-sm text-danger b-del" title="Hapus"><i class="bi bi-trash"></i></button></td>';
    tbody.appendChild(tr);
    renumber(); calc();
  }
  function renumber(){
    Array.prototype.forEach.call(tbody.rows, function(tr, i){
      tr.querySelector('.b-p').name = 'items[' + i + '][product_id]';
      tr.querySelector('.b-q').name = 'items[' + i + '][quantity]';
    });
  }
  function calc(){
    var total = 0;
    Array.prototype.forEach.call(tbody.rows, function(tr){
      var sel = tr.querySelector('.b-p');
      var price = sel.selectedOptions.length ? parseFloat(sel.selectedOptions[0].dataset.price || 0) : 0;
      total += price * (parseInt(tr.querySelector('.b-q').value) || 0);
    });
    document.getElementById('bundleNormal').textContent = total > 0 ? '· harga normal ± Rp ' + total.toLocaleString('id-ID') : '';
  }
  document.getElementById('bundleAdd').addEventListener('click', function(){ add(); });
  tbody.addEventListener('click', function(e){
    var b = e.target.closest('.b-del');
    if (b && tbody.rows.length > 1) { b.closest('tr').remove(); renumber(); calc(); }
  });
  tbody.addEventListener('change', function(e){ if (e.target.classList.contains('b-p')) calc(); });
  tbody.addEventListener('input', calc);
  old.forEach(add);
})();
</script>
@endpush
