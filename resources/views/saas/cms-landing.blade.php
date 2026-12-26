@extends('saas.layout')
@section('title', 'Landing Page Builder')
@section('content')
<div class="top" style="margin-bottom:14px">
    <div style="flex:1">
        <h1 style="margin:0">Landing Page Builder</h1>
        <p class="mut" style="margin:3px 0 0">Semua teks landing & pilihan template dikelola dari CMS. Produk, fitur blueprint, harga, add-on, FAQ, testimonial, dan artikel tetap diambil dari sumber datanya masing-masing (live).</p>
    </div>
    <a class="btn sec" href="{{ route('saas.cms.landing.analytics') }}"><i class="bi bi-graph-up"></i> Analitik Landing</a>
    <a class="btn sec" href="{{ route('home') }}" target="_blank" rel="noopener">Lihat Landing <i class="bi bi-box-arrow-up-right"></i></a>
    <a class="btn sec" href="{{ route('saas.cms') }}">Kembali ke CMS</a>
</div>

@if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert err"><strong>Periksa isian:</strong><ul style="margin:4px 0 0;padding-left:18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

@php $sectionIndex = 0; @endphp
<form method="POST" action="{{ route('saas.cms.landing.sections.update') }}" id="sectionsForm">@csrf
<div class="card">
    <h2 style="margin-top:0">Section Kustom Bebas</h2>
    <p class="mut" style="margin-top:0">Tambah, duplikat, urutkan (naik/turun), sembunyikan, atau hapus blok section kustom. Blok aktif tampil sebelum CTA akhir di semua template landing. HTML disanitasi otomatis (script/event handler dibuang).</p>
    <div id="sectionRows">
        @foreach($sections as $i => $sec)
        <div class="section-row" style="border:1px solid var(--line);border-radius:12px;padding:12px;margin-bottom:10px;background:#fbfdff">
            <input type="hidden" name="sections[{{ $i }}][id]" value="{{ $sec['id'] }}">
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:8px">
                <strong style="margin-right:auto">Blok <span class="sec-num">{{ $i + 1 }}</span></strong>
                <button type="button" class="btn sec sm sec-up" title="Naikkan urutan">&uarr; Naik</button>
                <button type="button" class="btn sec sm sec-down" title="Turunkan urutan">&darr; Turun</button>
                <button type="button" class="btn sec sm sec-dup" title="Duplikat blok">Duplikat</button>
                <button type="button" class="btn danger sm sec-del" title="Hapus blok">Hapus</button>
            </div>
            <div class="grid">
                <div><label>Judul section<input name="sections[{{ $i }}][title]" value="{{ $sec['title'] }}" maxlength="190" placeholder="Contoh: Siap Membantu Implementasi"></label></div>
                <div><label>Gaya latar<select name="sections[{{ $i }}][style]">@foreach($sectionStyles as $val => $label)<option value="{{ $val }}" @selected($sec['style'] === $val)>{{ $label }}</option>@endforeach</select></label></div>
                <div><label>Perataan<select name="sections[{{ $i }}][align]">@foreach($sectionAligns as $val => $label)<option value="{{ $val }}" @selected($sec['align'] === $val)>{{ $label }}</option>@endforeach</select></label></div>
                <div><label>Status<input type="hidden" name="sections[{{ $i }}][active]" value="0"></label><label style="display:inline-flex;align-items:center;gap:6px;font-weight:700"><input type="checkbox" name="sections[{{ $i }}][active]" value="1" style="width:auto" @checked($sec['active'])> Tampilkan di landing</label></div>
            </div>
            <label>Isi section (HTML aman: p, strong, em, h2-h4, ul, ol, li, a, img, table, blockquote)<textarea name="sections[{{ $i }}][body]" rows="4" maxlength="20000" style="min-height:84px">{{ $sec['body'] }}</textarea></label>
        </div>
        @endforeach
    </div>
    <div id="sectionEmpty" class="mut" style="padding:12px;border:1px dashed var(--line);border-radius:12px;margin-bottom:10px;font-size:12px;@if($sections !== []) display:none;@endif">Belum ada section kustom. Klik <strong>Tambah Section</strong> untuk membuat blok baru.</div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn sec" id="addSectionBtn"><i class="bi bi-plus-lg"></i> Tambah Section</button>
        <button type="submit" class="btn"><i class="bi bi-save"></i> Simpan Section Kustom</button>
    </div>
</div>
</form>

<template id="sectionRowTpl">
    <div class="section-row" style="border:1px solid var(--line);border-radius:12px;padding:12px;margin-bottom:10px;background:#fbfdff">
        <input type="hidden" name="sections[__i__][id]" value="">
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:8px">
            <strong style="margin-right:auto">Blok <span class="sec-num">1</span></strong>
            <button type="button" class="btn sec sm sec-up" title="Naikkan urutan">&uarr; Naik</button>
            <button type="button" class="btn sec sm sec-down" title="Turunkan urutan">&darr; Turun</button>
            <button type="button" class="btn sec sm sec-dup" title="Duplikat blok">Duplikat</button>
            <button type="button" class="btn danger sm sec-del" title="Hapus blok">Hapus</button>
        </div>
        <div class="grid">
            <div><label>Judul section<input name="sections[__i__][title]" value="" maxlength="190" placeholder="Contoh: Siap Membantu Implementasi"></label></div>
            <div><label>Gaya latar<select name="sections[__i__][style]">@foreach($sectionStyles as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></label></div>
            <div><label>Perataan<select name="sections[__i__][align]">@foreach($sectionAligns as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></label></div>
            <div><label>Status<input type="hidden" name="sections[__i__][active]" value="0"></label><label style="display:inline-flex;align-items:center;gap:6px;font-weight:700"><input type="checkbox" name="sections[__i__][active]" value="1" style="width:auto" checked> Tampilkan di landing</label></div>
        </div>
        <label>Isi section (HTML aman: p, strong, em, h2-h4, ul, ol, li, a, img, table, blockquote)<textarea name="sections[__i__][body]" rows="4" maxlength="20000" style="min-height:84px"></textarea></label>
    </div>
</template>

<script nonce="{{ csp_nonce() }}">
(function () {
  var wrap = document.getElementById('sectionRows');
  var tpl = document.getElementById('sectionRowTpl');
  var empty = document.getElementById('sectionEmpty');
  if (!wrap || !tpl) return;
  function reindex() {
    var rows = wrap.querySelectorAll('.section-row');
    rows.forEach(function (row, i) {
      row.querySelectorAll('[name]').forEach(function (el) {
        el.name = el.name.replace(/^sections\[(?:\d+|__i__)\]/, 'sections[' + i + ']');
      });
      var num = row.querySelector('.sec-num');
      if (num) num.textContent = i + 1;
    });
    if (empty) empty.style.display = rows.length ? 'none' : '';
  }
  function addRow() {
    wrap.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, '0'));
    reindex();
    var rows = wrap.querySelectorAll('.section-row');
    var input = rows[rows.length - 1] ? rows[rows.length - 1].querySelector('input[name$="[title]"]') : null;
    if (input) input.focus();
  }
  document.getElementById('addSectionBtn').addEventListener('click', addRow);
  wrap.addEventListener('click', function (e) {
    var row = e.target.closest('.section-row');
    if (!row) return;
    if (e.target.closest('.sec-del')) {
      row.remove();
      reindex();
    } else if (e.target.closest('.sec-up')) {
      var prev = row.previousElementSibling;
      if (prev) wrap.insertBefore(row, prev);
      reindex();
    } else if (e.target.closest('.sec-down')) {
      var next = row.nextElementSibling;
      if (next) wrap.insertBefore(next, row);
      reindex();
    } else if (e.target.closest('.sec-dup')) {
      var clone = row.cloneNode(true);
      var idInput = clone.querySelector('input[name$="[id]"]');
      if (idInput) idInput.value = '';
      var titleInput = clone.querySelector('input[name$="[title]"]');
      if (titleInput && titleInput.value) titleInput.value = titleInput.value + ' (Salinan)';
      row.after(clone);
      reindex();
    }
  });
})();
</script>

@if($canManageAssets ?? false)
<form method="POST" action="{{ route('saas.cms.landing.assets.update') }}" id="landingAssetsForm">@csrf
<div class="card">
    <h2 style="margin-top:0">Custom CSS &amp; Scripts (Governance)</h2>
    <p class="mut" style="margin-top:0">Permission terpisah <code>cms.assets</code>. CSS dibersihkan dari <code>@import</code>, <code>expression()</code>, behavior, URL skema berbahaya, dan tag penutup style. JavaScript hanya dirender di landing publik jika checkbox aktif dicentang; tag penutup <code>script</code> dinetralkan.</p>
    <label for="landing_custom_css">Custom CSS</label>
    <textarea id="landing_custom_css" name="landing_custom_css" rows="5" maxlength="50000" style="min-height:100px;font-family:ui-monospace,Consolas,monospace;font-size:12px">{{ old('landing_custom_css', $assets['css'] ?? '') }}</textarea>
    <label for="landing_custom_js" style="margin-top:10px">Custom JavaScript</label>
    <textarea id="landing_custom_js" name="landing_custom_js" rows="5" maxlength="50000" style="min-height:100px;font-family:ui-monospace,Consolas,monospace;font-size:12px">{{ old('landing_custom_js', $assets['js'] ?? '') }}</textarea>
    <div style="margin:10px 0">
        <input type="hidden" name="landing_custom_js_enabled" value="0">
        <label style="display:inline-flex;align-items:center;gap:7px;font-weight:700"><input type="checkbox" name="landing_custom_js_enabled" value="1" style="width:auto" @checked($assets['js_enabled'] ?? false)> Aktifkan render custom JavaScript di landing publik</label>
    </div>
    <button class="btn" type="submit"><i class="bi bi-shield-check"></i> Simpan Custom CSS/Scripts</button>
</div>
</form>
@else
<div class="card">
    <h2 style="margin-top:0">Custom CSS &amp; Scripts</h2>
    <p class="mut" style="margin:0">Butuh izin terpisah <code>cms.assets</code> (role Webmaster/Superadmin) untuk mengubah custom CSS/scripts landing.</p>
</div>
@endif

<form method="POST" action="{{ route('saas.cms.landing.contact-form.update') }}" id="contactFormBuilder">@csrf
<div class="card">
    <h2 style="margin-top:0">Form Builder Kontak</h2>
    <p class="mut" style="margin-top:0">Tambah field kustom pada form kontak publik di samping field dasar (Nama, Email, Telepon, Perusahaan, Pesan). Key otomatis snake_case/unik dan tidak dapat menimpa field inti/atribusi.</p>
    <div id="contactFieldRows">
        @foreach($contactFields as $i => $cf)
        <div class="field-row-builder" style="border:1px solid var(--line);border-radius:12px;padding:12px;margin-bottom:10px;background:#fbfdff">
            <input type="hidden" name="fields[{{ $i }}][id]" value="{{ $cf['id'] }}">
            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-bottom:6px">
                <strong style="margin-right:auto">Field <span class="cf-num">{{ $i + 1 }}</span></strong>
                <button type="button" class="btn sec sm cf-up">&uarr;</button>
                <button type="button" class="btn sec sm cf-down">&darr;</button>
                <button type="button" class="btn sec sm cf-dup">Duplikat</button>
                <button type="button" class="btn danger sm cf-del">Hapus</button>
            </div>
            <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">
                <div><label>Label<input name="fields[{{ $i }}][label]" value="{{ $cf['label'] }}" maxlength="120" required></label></div>
                <div><label>Key (opsional)<input name="fields[{{ $i }}][key]" value="{{ $cf['key'] }}" maxlength="60"></label></div>
                <div><label>Tipe<select name="fields[{{ $i }}][type]">@foreach($formTypes as $val => $label)<option value="{{ $val }}" @selected($cf['type'] === $val)>{{ $label }}</option>@endforeach</select></label></div>
                <div><label>Placeholder<input name="fields[{{ $i }}][placeholder]" value="{{ $cf['placeholder'] }}" maxlength="190"></label></div>
                <div><label>Opsi (untuk Pilihan)<input name="fields[{{ $i }}][options]" value="{{ implode(', ', $cf['options']) }}" maxlength="1000" placeholder="retail, resto, laundry"></label></div>
                <div><label>Wajib<input type="hidden" name="fields[{{ $i }}][required]" value="0"></label><label style="display:inline-flex;gap:5px;align-items:center"><input type="checkbox" name="fields[{{ $i }}][required]" value="1" style="width:auto" @checked($cf['required'])> wajib</label></div>
                <div><label>Status<input type="hidden" name="fields[{{ $i }}][active]" value="0"></label><label style="display:inline-flex;gap:5px;align-items:center"><input type="checkbox" name="fields[{{ $i }}][active]" value="1" style="width:auto" @checked($cf['active'])> tampil</label></div>
            </div>
        </div>
        @endforeach
    </div>
    <div id="contactFieldEmpty" class="mut" style="padding:12px;border:1px dashed var(--line);border-radius:12px;margin-bottom:10px;font-size:12px;@if($contactFields !== []) display:none;@endif">Belum ada field kustom. Form kontak memakai field dasar.</div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn sec" id="addContactFieldBtn"><i class="bi bi-plus-lg"></i> Tambah Field</button>
        <button type="submit" class="btn"><i class="bi bi-save"></i> Simpan Form Builder</button>
    </div>
</div>
</form>

<template id="contactFieldRowTpl">
    <div class="field-row-builder" style="border:1px solid var(--line);border-radius:12px;padding:12px;margin-bottom:10px;background:#fbfdff">
        <input type="hidden" name="fields[__i__][id]" value="">
        <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-bottom:6px">
            <strong style="margin-right:auto">Field <span class="cf-num">1</span></strong>
            <button type="button" class="btn sec sm cf-up">&uarr;</button>
            <button type="button" class="btn sec sm cf-down">&darr;</button>
            <button type="button" class="btn sec sm cf-dup">Duplikat</button>
            <button type="button" class="btn danger sm cf-del">Hapus</button>
        </div>
        <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">
            <div><label>Label<input name="fields[__i__][label]" maxlength="120" required></label></div>
            <div><label>Key (opsional)<input name="fields[__i__][key]" maxlength="60"></label></div>
            <div><label>Tipe<select name="fields[__i__][type]">@foreach($formTypes as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></label></div>
            <div><label>Placeholder<input name="fields[__i__][placeholder]" maxlength="190"></label></div>
            <div><label>Opsi (untuk Pilihan)<input name="fields[__i__][options]" maxlength="1000" placeholder="retail, resto, laundry"></label></div>
            <div><label>Wajib<input type="hidden" name="fields[__i__][required]" value="0"></label><label style="display:inline-flex;gap:5px;align-items:center"><input type="checkbox" name="fields[__i__][required]" value="1" style="width:auto"> wajib</label></div>
            <div><label>Status<input type="hidden" name="fields[__i__][active]" value="0"></label><label style="display:inline-flex;gap:5px;align-items:center"><input type="checkbox" name="fields[__i__][active]" value="1" style="width:auto" checked> tampil</label></div>
        </div>
    </div>
</template>

<script nonce="{{ csp_nonce() }}">
(function () {
  var wrap = document.getElementById('contactFieldRows');
  var tpl = document.getElementById('contactFieldRowTpl');
  var empty = document.getElementById('contactFieldEmpty');
  if (!wrap || !tpl) return;
  function reindex() {
    var rows = wrap.querySelectorAll('.field-row-builder');
    rows.forEach(function (row, i) {
      row.querySelectorAll('[name]').forEach(function (el) {
        el.name = el.name.replace(/^fields\[(?:\d+|__i__)\]/, 'fields[' + i + ']');
      });
      var n = row.querySelector('.cf-num'); if (n) n.textContent = i + 1;
    });
    if (empty) empty.style.display = rows.length ? 'none' : '';
  }
  document.getElementById('addContactFieldBtn').addEventListener('click', function () {
    wrap.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, '0'));
    reindex();
    var rows = wrap.querySelectorAll('.field-row-builder');
    var inp = rows.length ? rows[rows.length - 1].querySelector('input[name$="[label]"]') : null;
    if (inp) inp.focus();
  });
  wrap.addEventListener('click', function (e) {
    var row = e.target.closest('.field-row-builder');
    if (!row) return;
    if (e.target.closest('.cf-del')) { row.remove(); reindex(); }
    else if (e.target.closest('.cf-up')) { var p = row.previousElementSibling; if (p) wrap.insertBefore(row, p); reindex(); }
    else if (e.target.closest('.cf-down')) { var n = row.nextElementSibling; if (n) wrap.insertBefore(n, row); reindex(); }
    else if (e.target.closest('.cf-dup')) {
      var clone = row.cloneNode(true);
      var idIn = clone.querySelector('input[name$="[id]"]'); if (idIn) idIn.value = '';
      var keyIn = clone.querySelector('input[name$="[key]"]'); if (keyIn) keyIn.value = '';
      var lbl = clone.querySelector('input[name$="[label]"]'); if (lbl && lbl.value) lbl.value += ' (Salinan)';
      row.after(clone); reindex();
    }
  });
})();
</script>

<form method="POST" action="{{ route('saas.cms.landing.section-layout.update') }}" id="sectionLayoutForm">@csrf
<div class="card">
    <h2 style="margin-top:0">Urutan &amp; Visibilitas Section Bawaan</h2>
    <p class="mut" style="margin-top:0">Seret pegangan <strong>&#8942;&#8942;</strong> atau gunakan tombol naik/turun untuk mengubah urutan section bawaan landing. Hilangkan centang <strong>tampil</strong> untuk menyembunyikan section di publik (berlaku semua template; section yang tidak ada di template diabaikan).</p>
    <div id="layoutRows">
        @foreach($sectionLayout as $i => $sec)
        <div class="layout-row" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;border:1px solid var(--line);border-radius:10px;padding:8px 10px;margin-bottom:7px;background:#fbfdff">
            <input type="hidden" name="layout[{{ $i }}][key]" value="{{ $sec['key'] }}">
            <span class="layout-handle" draggable="true" title="Seret untuk mengubah urutan" style="cursor:grab;font-size:18px;color:var(--mut);user-select:none;padding:0 4px">&#8942;&#8942;</span>
            <strong style="flex:1;min-width:150px">{{ $sec['label'] }} <span class="mut" style="font-weight:500;font-size:10.5px">({{ $sec['key'] }})</span></strong>
            <input type="hidden" name="layout[{{ $i }}][visible]" value="0">
            <label style="display:inline-flex;align-items:center;gap:5px;margin:0;font-weight:700"><input type="checkbox" name="layout[{{ $i }}][visible]" value="1" style="width:auto" @checked($sec['visible'])> tampil</label>
            <button type="button" class="btn sec sm layout-up" title="Naikkan">&uarr;</button>
            <button type="button" class="btn sec sm layout-down" title="Turunkan">&darr;</button>
        </div>
        @endforeach
    </div>
    <button class="btn" type="submit"><i class="bi bi-save"></i> Simpan Urutan Section</button>
</div>
</form>

<script nonce="{{ csp_nonce() }}">
(function () {
  var wrap = document.getElementById('layoutRows');
  if (!wrap) return;
  var dragged = null;
  function reindex() {
    wrap.querySelectorAll('.layout-row').forEach(function (row, i) {
      row.querySelectorAll('[name]').forEach(function (el) {
        el.name = el.name.replace(/^layout\[\d+\]/, 'layout[' + i + ']');
      });
    });
  }
  wrap.addEventListener('dragstart', function (e) {
    var handle = e.target.closest('.layout-handle');
    if (!handle) { e.preventDefault(); return; }
    dragged = handle.closest('.layout-row');
    try { e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', 'layout'); } catch (err) {}
  });
  wrap.addEventListener('dragover', function (e) {
    if (!dragged) return;
    e.preventDefault();
    var target = e.target.closest('.layout-row');
    if (!target || target === dragged) return;
    var rect = target.getBoundingClientRect();
    if (e.clientY < rect.top + rect.height / 2) wrap.insertBefore(dragged, target);
    else wrap.insertBefore(dragged, target.nextSibling);
    reindex();
  });
  wrap.addEventListener('drop', function (e) { if (dragged) e.preventDefault(); });
  wrap.addEventListener('dragend', function () { dragged = null; });
  wrap.addEventListener('click', function (e) {
    var row = e.target.closest('.layout-row');
    if (!row) return;
    if (e.target.closest('.layout-up')) {
      var prev = row.previousElementSibling;
      if (prev) { wrap.insertBefore(row, prev); reindex(); }
    } else if (e.target.closest('.layout-down')) {
      var next = row.nextElementSibling;
      if (next) { wrap.insertBefore(next, row); reindex(); }
    }
  });
})();
</script>

<form method="POST" action="{{ route('saas.cms.landing.update') }}" id="landingForm">@csrf
<div class="card">
    <h2 style="margin-top:0">Pilih Template Landing</h2>
    <p class="mut" style="margin-top:0">Template aktif akan dipakai di <code>/</code>, <code>/produk</code>, <code>/harga</code>, dan halaman publik lain. Isi konten di bawah tetap dipakai bersama oleh semua template.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px">
        @foreach($templates as $key => $tpl)
        <label style="display:block;border:2px solid {{ old('landing_template', $template) === $key ? 'var(--pri)' : 'var(--line)' }};border-radius:12px;padding:14px;cursor:pointer;background:{{ old('landing_template', $template) === $key ? '#eff6ff' : '#fff' }}">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
                <input type="radio" name="landing_template" value="{{ $key }}" @checked(old('landing_template', $template) === $key) style="width:auto;margin:0" required>
                <strong style="font-size:14px">{{ $tpl['label'] }}</strong>
            </div>
            <span class="badge" style="display:inline-block;margin-bottom:6px">{{ $tpl['short'] }}</span>
            <p class="mut" style="margin:0;font-size:12px;line-height:1.5">{{ $tpl['description'] }}</p>
        </label>
        @endforeach
    </div>
    <p class="mut" style="margin:10px 0 0;font-size:11.5px">Tip: setelah pilih template, klik <strong>Simpan Landing</strong> lalu buka <strong>Lihat Landing</strong> untuk melihat hasilnya.</p>
</div>

@foreach($groups as $groupKey => $group)
<div class="card">
    <h2 style="margin-top:0">{{ $group['label'] }}</h2>
    <div class="grid">
        @foreach($group['fields'] as $key => $def)
        <div style="{{ $def['type'] === 'textarea' ? 'grid-column:1/-1' : '' }}">
            <label for="field-{{ $key }}">{{ $def['label'] }}</label>
            @if($def['type'] === 'textarea')
                <textarea id="field-{{ $key }}" name="{{ $key }}" rows="3" maxlength="{{ $def['max'] ?? 5000 }}" style="min-height:74px">{{ old($key, $values[$key] ?? '') }}</textarea>
            @else
                <input id="field-{{ $key }}" name="{{ $key }}" value="{{ old($key, $values[$key] ?? '') }}" maxlength="{{ $def['max'] ?? 500 }}" autocomplete="off">
            @endif
            @if(! empty($def['help']))<div class="mut" style="font-size:11px;margin-top:3px">{{ $def['help'] }}</div>@endif
        </div>
        @endforeach
    </div>
</div>
@endforeach

<div class="card" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;position:sticky;bottom:10px;z-index:5">
    <button class="btn" type="submit"><i class="bi bi-check-lg"></i> Simpan Landing</button>
    <a class="btn sec" href="{{ route('home') }}" target="_blank" rel="noopener">Pratinjau Landing</a>
    <span class="mut" style="font-size:11.5px">Kosongkan field untuk memakai teks default template. Perubahan tercatat di audit log.</span>
</div>
</form>

<form method="POST" action="{{ route('saas.cms.landing.reset') }}" onsubmit="return confirm('Kembalikan seluruh teks, template & section kustom landing ke default?')">@csrf
    <div class="card" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <button class="btn danger" type="submit"><i class="bi bi-arrow-counterclockwise"></i> Reset ke Default (Mockup SAAS CORE)</button>
        <span class="mut" style="font-size:11.5px">Menghapus override teks landing, section kustom, dan mengembalikan template aktif ke <code>mockup</code>.</span>
    </div>
</form>
@endsection
