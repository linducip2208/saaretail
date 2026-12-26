@extends('app.layout')
@section('title', ($entry->exists ? 'Ubah' : 'Tambah') . ' Jurnal')

@section('content')
<div class="page-header">
    <div>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/app"><i class="bi bi-house-door"></i> Home</a></li>
            <li class="breadcrumb-item"><a href="/app/journal-entries">Jurnal Umum</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $entry->exists ? $entry->journal_number : 'Baru' }}</li>
        </ol></nav>
        <h1 class="page-title">{{ $entry->exists ? 'Ubah jurnal ' . $entry->journal_number : 'Tambah jurnal' }}</h1>
        <p class="page-subtitle">Total debit harus sama dengan total kredit.</p>
    </div>
</div>

@if($errors->any())
<div class="alert-strip is-danger mb-4"><i class="bi bi-exclamation-triangle"></i><div><strong>Gagal menyimpan.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
@endif

<div class="card"><div class="card-body">
    <form method="POST" id="jeForm" action="{{ $entry->exists ? route('finance.journals.update', $entry) : route('finance.journals.store') }}">
        @csrf @if($entry->exists) @method('PUT') @endif
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label">Tanggal *</label>
                <input type="date" name="journal_date" class="form-control" value="{{ old('journal_date', ($entry->journal_date ?? now())->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-9">
                <label class="form-label">Keterangan *</label>
                <input name="description" class="form-control" value="{{ old('description', $entry->description) }}" maxlength="1000" required>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle" id="jeTable">
                <thead><tr><th style="min-width:220px;">Akun *</th><th>Keterangan baris</th><th style="width:160px;">Debit (Rp)</th><th style="width:160px;">Kredit (Rp)</th><th style="width:48px;"></th></tr></thead>
                <tbody id="jeRows"></tbody>
                <tfoot><tr>
                    <th colspan="2" class="text-end">Total</th>
                    <th class="table-num" id="jeTotalD">0</th>
                    <th class="table-num" id="jeTotalC">0</th>
                    <th></th>
                </tr></tfoot>
            </table>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <button type="button" class="btn btn-light btn-sm" id="jeAdd"><i class="bi bi-plus-lg"></i>Tambah baris</button>
            <span class="small" id="jeBalance"></span>
            <span class="ms-auto d-flex gap-2">
                <a href="/app/journal-entries" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i>Simpan jurnal</button>
            </span>
        </div>
    </form>
</div></div>
@endsection

@push('scripts')
@php
$__jeAccounts = $accounts->map(fn($a) => ['id' => $a->id, 'label' => $a->code . ' · ' . $a->name]);
$__jeOld = old('items', $entry->exists
    ? $entry->items->map(fn($i) => ['account_id' => $i->account_id, 'description' => $i->description, 'debit' => $i->debit, 'credit' => $i->credit])->values()
    : [['account_id' => '', 'description' => '', 'debit' => '', 'credit' => ''], ['account_id' => '', 'description' => '', 'debit' => '', 'credit' => '']]);
@endphp
<script nonce="{{ csp_nonce() }}">
(function(){
  var accounts = @json($__jeAccounts);
  var oldItems = @json($__jeOld);
  var tbody = document.getElementById('jeRows');
  function opts(sel){
    var h = '<option value="">— Pilih akun —</option>';
    accounts.forEach(function(a){ h += '<option value="' + a.id + '"' + (String(a.id) === String(sel) ? ' selected' : '') + '>' + a.label + '</option>'; });
    return h;
  }
  function addRow(d){
    d = d || {};
    var tr = document.createElement('tr');
    tr.innerHTML = '<td><select name="__acc" class="form-select form-select-sm je-acc">' + opts(d.account_id) + '</select></td>'
      + '<td><input name="__desc" class="form-control form-control-sm" value="' + (d.description || '').replace(/"/g, '&quot;') + '"></td>'
      + '<td><input name="__debit" type="number" min="0" step="0.01" class="form-control form-control-sm text-end je-num je-d" value="' + (d.debit ?? '') + '"></td>'
      + '<td><input name="__credit" type="number" min="0" step="0.01" class="form-control form-control-sm text-end je-num je-c" value="' + (d.credit ?? '') + '"></td>'
      + '<td><button type="button" class="btn btn-ghost btn-sm text-danger je-del" title="Hapus baris"><i class="bi bi-trash"></i></button></td>';
    tbody.appendChild(tr);
    renumber(); calc();
  }
  function renumber(){
    Array.prototype.forEach.call(tbody.rows, function(tr, i){
      tr.querySelector('.je-acc').name = 'items[' + i + '][account_id]';
      tr.querySelector('input[name$="[description]"], input[name="__desc"]').name = 'items[' + i + '][description]';
      tr.querySelector('.je-d').name = 'items[' + i + '][debit]';
      tr.querySelector('.je-c').name = 'items[' + i + '][credit]';
    });
  }
  function fmt(n){ return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); }
  function calc(){
    var td = 0, tc = 0;
    tbody.querySelectorAll('.je-d').forEach(function(i){ td += parseFloat(i.value) || 0; });
    tbody.querySelectorAll('.je-c').forEach(function(i){ tc += parseFloat(i.value) || 0; });
    document.getElementById('jeTotalD').textContent = fmt(td);
    document.getElementById('jeTotalC').textContent = fmt(tc);
    var ok = td > 0 && Math.abs(td - tc) < 0.01;
    var b = document.getElementById('jeBalance');
    b.innerHTML = ok ? '<span class="badge bg-success">Seimbang</span>' : '<span class="badge bg-warning text-dark">Belum seimbang</span>';
  }
  document.getElementById('jeAdd').addEventListener('click', function(){ addRow(); });
  tbody.addEventListener('click', function(e){
    var b = e.target.closest('.je-del');
    if (b && tbody.rows.length > 2) { b.closest('tr').remove(); renumber(); calc(); }
  });
  tbody.addEventListener('input', calc);
  oldItems.forEach(addRow);
})();
</script>
@endpush
