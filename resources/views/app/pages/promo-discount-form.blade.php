@extends('app.layout')
@section('title', ($discount->exists ? 'Ubah' : 'Tambah') . ' Diskon')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/discounts">Diskon</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $discount->exists ? 'Ubah' : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $discount->exists ? 'Ubah template diskon' : 'Tambah template diskon' }}</h1>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="row g-app"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $discount->exists ? route('promo.discounts.update', $discount) : route('promo.discounts.store') }}">
        @csrf @if($discount->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nama *</label>
                <input name="name" class="form-control" value="{{ old('name', $discount->name) }}" maxlength="255" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Tipe *</label>
                <select name="type" id="discType" class="form-select" required>
                    @foreach(['percent' => 'Persen (%)', 'fixed' => 'Nominal (Rp)', 'buy_x_get_y' => 'Beli X Gratis Y', 'happy_hour' => 'Happy Hour (%)'] as $v => $l)
                    <option value="{{ $v }}" {{ old('type', $discount->type ?? 'percent') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Nilai *</label>
                <input type="number" name="value" min="0" step="0.01" class="form-control" value="{{ old('value', $discount->value) }}" required>
            </div>
        </div>
        <div class="row g-3 mt-1" id="discBogo" style="display:none;">
            <div class="col-md-6">
                <label class="form-label">Beli (qty)</label>
                <input type="number" name="buy_quantity" min="1" class="form-control" value="{{ old('buy_quantity', $discount->buy_quantity) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Gratis (qty)</label>
                <input type="number" name="get_quantity" min="1" class="form-control" value="{{ old('get_quantity', $discount->get_quantity) }}">
            </div>
        </div>
        <div class="row g-3 mt-1" id="discHappy" style="display:none;">
            <div class="col-md-4">
                <label class="form-label">Jam mulai</label>
                <input type="time" name="happy_start" class="form-control" value="{{ old('happy_start', $discount->happy_start) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Jam selesai</label>
                <input type="time" name="happy_end" class="form-control" value="{{ old('happy_end', $discount->happy_end) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Hari (1=Senin..7, koma)</label>
                <input name="days" class="form-control" value="{{ old('days', $discount->days) }}" maxlength="50" placeholder="1,2,3,4,5">
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Min. belanja (Rp)</label>
                <input type="number" name="min_purchase" min="0" step="0.01" class="form-control" value="{{ old('min_purchase', $discount->min_purchase ?? 0) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Mulai</label>
                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', ($discount->start_date ?? null)?->format('Y-m-d')) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Berakhir</label>
                <input type="date" name="end_date" class="form-control" value="{{ old('end_date', ($discount->end_date ?? null)?->format('Y-m-d')) }}">
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label">Outlet (kosong = semua)</label>
                <select name="outlet_id" class="form-select">
                    <option value="">— Semua outlet —</option>
                    @foreach($outlets as $o)
                    <option value="{{ $o->id }}" {{ (string) old('outlet_id', $discount->outlet_id ?? '') === (string) $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Produk khusus (kosong = semua)</label>
                <select name="product_id" class="form-select">
                    <option value="">— Semua produk —</option>
                    @foreach($products as $p)
                    <option value="{{ $p->id }}" {{ (string) old('product_id', $discount->product_id ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="discActive" name="active" value="1" {{ old('active', $discount->active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="discActive">Aktif</label>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan</button>
            <a href="/app/discounts" class="btn btn-light">Batal</a>
        </div>
    </form>
</div></div>
</div></div>
@endsection

@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function(){
  var t = document.getElementById('discType');
  function sync(){
    document.getElementById('discBogo').style.display = t.value === 'buy_x_get_y' ? '' : 'none';
    document.getElementById('discHappy').style.display = t.value === 'happy_hour' ? '' : 'none';
  }
  t.addEventListener('change', sync); sync();
})();
</script>
@endpush
