{{-- Rich text editor lokal tanpa dependensi (vanilla JS).
     Pemakaian: @include('app.partials.rte', ['name' => 'content', 'value' => old('content', $page->content ?? ''), 'rows' => 12])
     Output disanitasi server-side via HtmlSanitizer. --}}
@props(['name', 'value' => '', 'rows' => 12])
<div class="rte" data-rte>
    <div class="rte-toolbar" role="toolbar" aria-label="Format teks">
        <button type="button" data-cmd="bold" title="Tebal"><i class="bi bi-type-bold"></i></button>
        <button type="button" data-cmd="italic" title="Miring"><i class="bi bi-type-italic"></i></button>
        <button type="button" data-cmd="underline" title="Garis bawah"><i class="bi bi-type-underline"></i></button>
        <button type="button" data-cmd="strikeThrough" title="Coret"><i class="bi bi-type-strikethrough"></i></button>
        <span class="rte-sep"></span>
        <button type="button" data-block="h2" title="Judul besar">H2</button>
        <button type="button" data-block="h3" title="Judul kecil">H3</button>
        <button type="button" data-block="p" title="Paragraf">¶</button>
        <span class="rte-sep"></span>
        <button type="button" data-cmd="insertUnorderedList" title="Daftar poin"><i class="bi bi-list-ul"></i></button>
        <button type="button" data-cmd="insertOrderedList" title="Daftar nomor"><i class="bi bi-list-ol"></i></button>
        <button type="button" data-cmd="formatBlock" data-arg="blockquote" title="Kutipan"><i class="bi bi-quote"></i></button>
        <span class="rte-sep"></span>
        <button type="button" data-link title="Tautan"><i class="bi bi-link-45deg"></i></button>
        <button type="button" data-cmd="unlink" title="Lepas tautan"><i class="bi bi-x-circle"></i></button>
        <button type="button" data-image title="Sisipkan gambar (path media)"><i class="bi bi-image"></i></button>
        <button type="button" data-cmd="insertHorizontalRule" title="Garis horizontal"><i class="bi bi-hr"></i></button>
        <span class="rte-sep"></span>
        <button type="button" data-cmd="removeFormat" title="Bersihkan format"><i class="bi bi-eraser"></i></button>
        <button type="button" data-source title="Lihat / edit HTML"><i class="bi bi-code-slash"></i></button>
    </div>
    <div class="rte-area" contenteditable="true" data-rte-area style="min-height: {{ (int) $rows * 22 }}px;">{!! $value !!}</div>
    <textarea name="{{ $name }}" data-rte-input hidden>{{ $value }}</textarea>
    <div class="rte-foot"><span data-rte-count>0 kata</span><span class="text-muted">HTML otomatis dibersihkan saat disimpan.</span></div>
</div>
@once
@push('styles')
<style>
.rte{border:1px solid var(--bs-border-color);border-radius:10px;overflow:hidden;background:var(--bs-body-bg);}
.rte-toolbar{display:flex;flex-wrap:wrap;gap:2px;padding:6px;background:var(--bs-tertiary-bg);border-bottom:1px solid var(--bs-border-color);}
.rte-toolbar button{border:0;background:transparent;border-radius:6px;min-width:30px;height:30px;padding:0 6px;font-size:13px;font-weight:600;color:var(--bs-body-color);}
.rte-toolbar button:hover,.rte-toolbar button.on{background:var(--bs-primary-bg-subtle);color:var(--bs-primary);}
.rte-sep{width:1px;background:var(--bs-border-color);margin:4px 3px;}
.rte-area{padding:12px 14px;outline:none;font-size:14px;line-height:1.65;}
.rte-area:empty:before{content:'Tulis konten di sini…';color:var(--bs-secondary-color);}
.rte-area h2{font-size:1.3rem;margin:.8em 0 .4em;} .rte-area h3{font-size:1.1rem;margin:.8em 0 .4em;}
.rte-area blockquote{border-left:3px solid var(--bs-primary);margin:.6em 0;padding:.3em .8em;color:var(--bs-secondary-color);}
.rte-area img{max-width:100%;height:auto;border-radius:8px;}
.rte-area table{border-collapse:collapse;} .rte-area td,.rte-area th{border:1px solid var(--bs-border-color);padding:4px 8px;}
.rte-foot{display:flex;justify-content:space-between;padding:6px 12px;border-top:1px solid var(--bs-border-color);font-size:12px;color:var(--bs-secondary-color);}
.rte-source{width:100%;min-height:160px;border:0;padding:12px 14px;font-family:monospace;font-size:12px;background:var(--bs-tertiary-bg);color:var(--bs-body-color);outline:none;}
</style>
@endpush
@push('scripts')
<script nonce="{{ csp_nonce() }}">
(function(){
  function words(el){ var t = (el.innerText || '').trim(); return t ? t.split(/\s+/).length : 0; }
  function sync(box){
    var area = box.querySelector('[data-rte-area]'), input = box.querySelector('[data-rte-input]'),
        src = box.querySelector('.rte-source'), count = box.querySelector('[data-rte-count]');
    if (src) input.value = src.value; else input.value = area.innerHTML;
    if (count) count.textContent = words(area) + ' kata';
  }
  document.querySelectorAll('[data-rte]').forEach(function(box){
    var area = box.querySelector('[data-rte-area]');
    box.querySelectorAll('[data-cmd]').forEach(function(b){
      b.addEventListener('click', function(){ area.focus(); document.execCommand(b.dataset.cmd, false, b.dataset.arg || null); sync(box); mark(box); });
    });
    box.querySelectorAll('[data-block]').forEach(function(b){
      b.addEventListener('click', function(){ area.focus(); document.execCommand('formatBlock', false, b.dataset.block); sync(box); });
    });
    box.querySelector('[data-link]').addEventListener('click', function(){
      var url = prompt('URL tautan (https://…):'); if (!url) return;
      area.focus(); document.execCommand('createLink', false, url); sync(box);
    });
    box.querySelector('[data-image]').addEventListener('click', function(){
      var src = prompt('Path media (cth cms/umum/promo.jpg) atau URL gambar:'); if (!src) return;
      area.focus();
      var html = '<img src="' + src.replace(/"/g, '') + '" alt="" loading="lazy">';
      document.execCommand('insertHTML', false, html); sync(box);
    });
    box.querySelector('[data-source]').addEventListener('click', function(){
      var src = box.querySelector('.rte-source');
      if (src) { area.innerHTML = src.value; src.remove(); }
      else {
        var ta = document.createElement('textarea');
        ta.className = 'rte-source'; ta.value = area.innerHTML;
        ta.addEventListener('input', function(){ sync(box); });
        area.after(ta);
      }
      sync(box);
    });
    area.addEventListener('input', function(){ sync(box); });
    area.addEventListener('keyup', function(){ mark(box); });
    area.addEventListener('mouseup', function(){ mark(box); });
    box.closest('form').addEventListener('submit', function(){ sync(box); });
    sync(box);
  });
  function mark(box){
    try {
      var cmds = ['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList'];
      box.querySelectorAll('[data-cmd]').forEach(function(b){
        if (cmds.indexOf(b.dataset.cmd) >= 0) b.classList.toggle('on', !!document.queryCommandState(b.dataset.cmd));
      });
    } catch (e) {}
  }
})();
</script>
@endpush
@endonce
