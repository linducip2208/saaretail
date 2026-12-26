/**
 * Delegated UI handlers pengganti atribut inline (onclick/onsubmit/onchange/
 * oninput/onkeydown/onerror) agar CSP strict tanpa 'unsafe-inline' /
 * 'unsafe-hashes' tetap berfungsi.
 *
 * Kontrak atribut:
 * - form[data-confirm="Pesan"]        konfirmasi sebelum submit
 * - button/[data-confirm]             konfirmasi sebelum aksi default
 * - [data-action="print|accordion|cycle"] aksi bawaan (cycle memanggil window.setCycle)
 * - [data-stop-propagation]           hentikan bubbling click (modal backdrop)
 * - [data-autosubmit]                 submit form saat change
 * - [data-mirror="#target"]           salin nilai input ke target
 * - [data-uppercase]                  paksa nilai uppercase saat input
 * - [data-enter-click="#target"]      Enter memicu click pada target
 * - img[data-fallback-src]            src cadangan saat gagal muat
 * - img[data-hide-on-error]           sembunyikan gambar gagal muat
 * - img[data-error-placeholder]       ganti gambar dengan teks placeholder
 */
(function () {
  'use strict';

  function closest(el, selector) {
    return el && el.closest ? el.closest(selector) : null;
  }

  function invoke(el, attr) {
    var fn = el.getAttribute(attr);
    if (!fn || !/^[A-Za-z_$][\w$]*$/.test(fn) || typeof window[fn] !== 'function') return;
    var args = [];
    if (el.hasAttribute('data-call-args')) {
      try {
        var parsed = JSON.parse(el.getAttribute('data-call-args'));
        args = Array.isArray(parsed) ? parsed : [parsed];
      } catch (err) {
        return;
      }
    } else if (el.hasAttribute('data-call-arg')) {
      args = [el.getAttribute('data-call-arg')];
    }
    window[fn].apply(null, args);
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.matches || !form.matches('form[data-confirm]')) return;
    if (!window.confirm(form.getAttribute('data-confirm') || 'Lanjutkan?')) {
      e.preventDefault();
      e.stopImmediatePropagation();
    }
  }, true);

  document.addEventListener('click', function (e) {
    var stop = closest(e.target, '[data-stop-propagation]');
    if (stop) {
      e.stopPropagation();
      return;
    }

    var c = closest(e.target, '[data-confirm]:not(form)');
    if (c && !window.confirm(c.getAttribute('data-confirm') || 'Lanjutkan?')) {
      e.preventDefault();
      e.stopImmediatePropagation();
      return;
    }

    var a = closest(e.target, '[data-action]');
    if (!a) return;
    var action = a.getAttribute('data-action');
    if (action === 'print') {
      e.preventDefault();
      window.print();
    } else if (action === 'accordion') {
      var panel = a.nextElementSibling;
      if (panel) {
        var open = panel.classList.contains('open');
        panel.classList.toggle('open');
        panel.style.maxHeight = open ? '0px' : panel.scrollHeight + 'px';
        var svg = a.querySelector('svg');
        if (svg) svg.style.transform = open ? 'rotate(0deg)' : 'rotate(180deg)';
      }
    } else if (action === 'cycle') {
      if (typeof window.setCycle === 'function') {
        e.preventDefault();
        window.setCycle(a.getAttribute('data-cycle'));
      }
    }

    var callEl = closest(e.target, '[data-call]');
    if (callEl) invoke(callEl, 'data-call');
  });

  document.addEventListener('change', function (e) {
    var el = closest(e.target, '[data-autosubmit]');
    if (el && el.form) {
      if (typeof el.form.requestSubmit === 'function') el.form.requestSubmit();
      else el.form.submit();
      return;
    }
    var cc = closest(e.target, '[data-change-call]');
    if (cc) invoke(cc, 'data-change-call');
  });

  document.addEventListener('input', function (e) {
    var t = e.target;
    if (!t || !t.matches) return;
    if (t.matches('[data-uppercase]')) t.value = t.value.toUpperCase();
    if (t.matches('[data-mirror]')) {
      var m = document.querySelector(t.getAttribute('data-mirror'));
      if (m) m.value = t.value;
    }
    if (t.hasAttribute('data-input-call')) invoke(t, 'data-input-call');
  });

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    var t = e.target;
    if (!t || !t.matches || !t.matches('[data-enter-click]')) return;
    var target = document.querySelector(t.getAttribute('data-enter-click'));
    if (target) {
      e.preventDefault();
      target.click();
    }
  });

  document.addEventListener('error', function (e) {
    var img = e.target;
    if (!img || img.tagName !== 'IMG') return;
    if (img.hasAttribute('data-fallback-src')) {
      var src = img.getAttribute('data-fallback-src');
      img.removeAttribute('data-fallback-src');
      if (src) img.src = src;
    }
    if (img.hasAttribute('data-hide-on-error')) img.style.display = 'none';
    if (img.hasAttribute('data-error-placeholder')) {
      var text = img.getAttribute('data-error-placeholder');
      if (text === '__ALT__') text = img.alt || '';
      var cls = img.getAttribute('data-placeholder-class')
        || 'bg-gray-100 h-48 flex items-center justify-center text-gray-400';
      img.style.display = 'none';
      var d = document.createElement('div');
      d.className = cls;
      d.textContent = text;
      if (img.parentElement) img.parentElement.appendChild(d);
    }
  }, true);
})();
