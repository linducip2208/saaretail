@extends('app.layout')
@section('title', 'Tambah Cicilan')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/installments">Cicilan</a></li>
            <li class="breadcrumb-item active" aria-current="page">Baru</li>
        </ol></nav>
        <h1 class="page-title">Tambah cicilan</h1>
        <p class="page-subtitle">Header cicilan + jadwal angsuran per termin.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('finance.installments.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Order *</label>
                <select name="order_id" class="form-select" required>
                    @foreach($orders as $o)
                    <option value="{{ $o->id }}" {{ (string) old('order_id') === (string) $o->id ? 'selected' : '' }}>{{ $o->order_number }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Termin ke *</label>
                <input type="number" name="installment_number" min="1" class="form-control" value="{{ old('installment_number', 1) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Nominal (Rp) *</label>
                <input type="number" name="amount" min="1" step="0.01" class="form-control" value="{{ old('amount') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status *</label>
                <select name="status" class="form-select" required>
                    @foreach(['pending' => 'Belum bayar', 'paid' => 'Lunas', 'overdue' => 'Jatuh tempo'] as $v => $l)
                    <option value="{{ $v }}" {{ old('status') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Jatuh tempo *</label>
                <input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Tanggal bayar</label>
                <input type="date" name="paid_date" class="form-control" value="{{ old('paid_date') }}">
            </div>
        </div>
        <h6 class="mt-4 mb-2">Jadwal angsuran <small class="text-muted">(opsional — urutan otomatis)</small></h6>
        <div class="table-responsive">
            <table class="table align-middle" id="schTable">
                <thead><tr><th>Jatuh tempo</th><th style="width:200px;">Nominal (Rp)</th><th style="width:48px;"></th></tr></thead>
                <tbody id="schRows"></tbody>
            </table>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <button type="button" class="btn btn-light btn-sm" id="schAdd"><i class="bi bi-plus-lg"></i>Tambah jadwal</button>
            <span class="ms-auto d-flex gap-2">
                <a href="/app/installments" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan cicilan</button>
            </span>
        </div>
    </form>
</div></div>
@endsection

@push('scripts')
@php($__schOld = old('schedules', [['due_date' => '', 'amount' => '']]))
<script nonce="{{ csp_nonce() }}">
(function(){
  var old = @json($__schOld);
  var tbody = document.getElementById('schRows');
  function add(d){
    d = d || {};
    var tr = document.createElement('tr');
    tr.innerHTML = '<td><input type="date" class="form-control form-control-sm sch-d" value="' + (d.due_date || '') + '"></td>'
      + '<td><input type="number" min="1" step="0.01" class="form-control form-control-sm text-end sch-a" value="' + (d.amount || '') + '"></td>'
      + '<td><button type="button" class="btn btn-ghost btn-sm text-danger sch-del" title="Hapus"><i class="bi bi-trash"></i></button></td>';
    tbody.appendChild(tr);
    renumber();
  }
  function renumber(){
    Array.prototype.forEach.call(tbody.rows, function(tr, i){
      tr.querySelector('.sch-d').name = 'schedules[' + i + '][due_date]';
      tr.querySelector('.sch-a').name = 'schedules[' + i + '][amount]';
    });
  }
  document.getElementById('schAdd').addEventListener('click', function(){ add(); });
  tbody.addEventListener('click', function(e){
    var b = e.target.closest('.sch-del');
    if (b) { b.closest('tr').remove(); renumber(); }
  });
  old.forEach(add);
})();
</script>
@endpush
