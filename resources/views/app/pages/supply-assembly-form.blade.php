@extends('app.layout')
@section('title', 'Buat Assembly Order')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/assembly-orders">Perakitan</a></li>
            <li class="breadcrumb-item active" aria-current="page">Baru</li>
        </ol></nav>
        <h1 class="page-title">Buat assembly order</h1>
        <p class="page-subtitle">Produk hasil + kebutuhan bahan baku.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('supply.assembly.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Produk hasil *</label>
                <select name="product_id" class="form-select" required>
                    @foreach($products as $p)
                    <option value="{{ $p->id }}" {{ (string) old('product_id') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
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
            <div class="col-md-2">
                <label class="form-label">Qty hasil *</label>
                <input type="number" name="quantity" min="1" step="1" class="form-control" value="{{ old('quantity', 1) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Catatan</label>
                <input name="notes" class="form-control" value="{{ old('notes') }}" maxlength="1000">
            </div>
        </div>
        <h6 class="mt-4 mb-2">Kebutuhan bahan</h6>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th style="min-width:220px;">Bahan baku *</th><th style="width:160px;">Qty *</th><th style="width:48px;"></th></tr></thead>
                <tbody id="asmRows"></tbody>
            </table>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <button type="button" class="btn btn-light btn-sm" id="asmAdd"><i class="bi bi-plus-lg"></i>Tambah bahan</button>
            <span class="ms-auto d-flex gap-2">
                <a href="/app/assembly-orders" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan draft</button>
            </span>
        </div>
    </form>
</div></div>
@endsection

@push('scripts')
@php($__asmMats = $materials->map(fn($m) => ['id' => $m->id, 'label' => $m->name]))
@php($__asmOld = old('items', [['raw_material_id' => '', 'quantity' => '']]))
<script nonce="{{ csp_nonce() }}">
(function(){
  var mats = @json($__asmMats);
  var old = @json($__asmOld);
  var tbody = document.getElementById('asmRows');
  function opts(sel){
    var h = '<option value="">— Pilih bahan —</option>';
    mats.forEach(function(m){ h += '<option value="' + m.id + '"' + (String(m.id) === String(sel) ? ' selected' : '') + '>' + m.label + '</option>'; });
    return h;
  }
  function add(d){
    d = d || {};
    var tr = document.createElement('tr');
    tr.innerHTML = '<td><select class="form-select form-select-sm asm-m">' + opts(d.raw_material_id) + '</select></td>'
      + '<td><input type="number" min="0.01" step="0.01" class="form-control form-control-sm text-end asm-q" value="' + (d.quantity || '') + '"></td>'
      + '<td><button type="button" class="btn btn-ghost btn-sm text-danger asm-del" title="Hapus"><i class="bi bi-trash"></i></button></td>';
    tbody.appendChild(tr);
    renumber();
  }
  function renumber(){
    Array.prototype.forEach.call(tbody.rows, function(tr, i){
      tr.querySelector('.asm-m').name = 'items[' + i + '][raw_material_id]';
      tr.querySelector('.asm-q').name = 'items[' + i + '][quantity]';
    });
  }
  document.getElementById('asmAdd').addEventListener('click', function(){ add(); });
  tbody.addEventListener('click', function(e){
    var b = e.target.closest('.asm-del');
    if (b && tbody.rows.length > 1) { b.closest('tr').remove(); renumber(); }
  });
  old.forEach(add);
})();
</script>
@endpush
