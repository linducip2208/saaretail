@extends('saas.layout')
@section('title', 'Buat Audit Aplikasi')
@section('content')
<div class="top">
    <div style="flex:1">
        <h1 style="margin:0">Buat Audit Aplikasi</h1>
        <p class="mut" style="margin:2px 0 0">Isi skor 0-100 dan bukti untuk kategori yang diaudit. Kosongkan skor untuk kategori NOT AUDITED (tidak diberi skor).</p>
    </div>
    <a class="btn sec" href="{{ route('saas.audits') }}">← Riwayat Audit</a>
</div>
<form method="POST" action="{{ route('saas.audits.store') }}">@csrf
<div class="card">
    <div class="grid">
        <div><label>Produk<select name="product_id" required>
            @foreach($products as $p)<option value="{{ $p->getKey() }}" @selected((string) old('product_id', $selectedProductId)===(string)$p->getKey())>{{ $p->name }} ({{ $p->product_code ?? $p->slug }})</option>@endforeach
        </select></label></div>
        <div><label>Judul audit<input name="title" value="{{ old('title') }}" placeholder="Audit Manual v1"></label></div>
        <div><label>Tanggal audit<input type="datetime-local" name="audited_at" value="{{ old('audited_at', now()->format('Y-m-d\TH:i')) }}"></label></div>
    </div>
    <label>Ringkasan<textarea name="summary" rows="2">{{ old('summary') }}</textarea></label>
</div>
<div class="card">
<h2>Kategori Audit (13)</h2>
<p class="mut">Bukti wajib untuk kategori berskor (file, test, laporan, atau bukti observasi aktual). Status otomatis dari skor: PASS ≥ 80, WARNING 60-79, FAIL &lt; 60.</p>
<div class="table-responsive">
<table>
<thead><tr><th style="min-width:180px">Kategori</th><th style="width:80px">Skor</th><th style="width:130px">Status</th><th style="min-width:180px">Temuan</th><th style="min-width:180px">Rekomendasi</th><th style="min-width:180px">Bukti *</th></tr></thead>
<tbody>
@foreach($categories as $key => $label)
<tr>
    <td><strong>{{ $label }}</strong><br><code>{{ $key }}</code></td>
    <td><input type="number" name="categories[{{ $key }}][score]" min="0" max="100" value="{{ old('categories.'.$key.'.score') }}" placeholder="0-100"></td>
    <td><select name="categories[{{ $key }}][status]">
        <option value="">Otomatis dari skor</option>
        @foreach(['pass','warning','fail','not_audited'] as $st)<option value="{{ $st }}" @selected(old('categories.'.$key.'.status')===$st)>{{ strtoupper($st) }}</option>@endforeach
    </select></td>
    <td><textarea name="categories[{{ $key }}][findings]" rows="2">{{ old('categories.'.$key.'.findings') }}</textarea></td>
    <td><textarea name="categories[{{ $key }}][recommendations]" rows="2">{{ old('categories.'.$key.'.recommendations') }}</textarea></td>
    <td><textarea name="categories[{{ $key }}][evidence]" rows="2" placeholder="contoh: tests/Feature/X.php; laporan ...">{{ old('categories.'.$key.'.evidence') }}</textarea></td>
</tr>
@endforeach
</tbody>
</table>
</div>
<button class="btn" type="submit"><i class="bi bi-save"></i> Simpan Audit</button>
</div>
</form>
@endsection
