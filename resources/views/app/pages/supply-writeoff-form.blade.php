@extends('app.layout')
@section('title', 'Catat Write-Off')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/stock-adjustments">Penyesuaian</a></li>
            <li class="breadcrumb-item active" aria-current="page">Write-off</li>
        </ol></nav>
        <h1 class="page-title">Catat write-off</h1>
        <p class="page-subtitle">Barang rusak/hilang/kadaluarsa: stok berkurang, mutasi & jurnal tercatat otomatis.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('supply.writeoffs.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Produk *</label>
                <select name="product_id" id="woProduct" class="form-select" required>
                    @foreach($products as $p)
                    <option value="{{ $p->id }}" data-stock="{{ $p->current_stock }}" data-cost="{{ $p->cost_price }}" {{ (string) old('product_id') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">Stok kini: <strong id="woStock">—</strong></div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Outlet *</label>
                <select name="outlet_id" class="form-select" required>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Qty rusak/hilang *</label>
                <input type="number" name="quantity" min="1" max="100000" step="1" class="form-control" value="{{ old('quantity', 1) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">HPP / satuan (Rp) *</label>
                <input type="number" name="unit_cost" id="woCost" min="0" step="0.01" class="form-control" value="{{ old('unit_cost') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Alasan *</label>
                <select name="reason" class="form-select" required>
                    @foreach(['expired' => 'Kadaluarsa', 'damaged' => 'Rusak', 'loss' => 'Hilang', 'other' => 'Lainnya'] as $v => $l)
                    <option value="{{ $v }}" {{ old('reason') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <label class="form-label">Catatan</label>
            <input name="notes" class="form-control" value="{{ old('notes') }}" maxlength="1000">
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-danger" onclick="return confirm('Catat write-off? Stok langsung berkurang dan tidak bisa dibatalkan.')"><i class="bi bi-check-lg"></i>Catat write-off</button>
            <a href="/app/stock-adjustments" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection

@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function(){
  var sel = document.getElementById('woProduct');
  function sync(){
    var o = sel.selectedOptions[0];
    document.getElementById('woStock').textContent = o ? Number(o.dataset.stock || 0).toLocaleString('id-ID') : '—';
    var c = document.getElementById('woCost');
    if (o && !c.value) c.value = o.dataset.cost || 0;
  }
  sel.addEventListener('change', sync); sync();
})();
</script>
@endpush
