/**
 * Aktivasi Web Push untuk halaman publik pelanggan vertikal (reservasi/booking).
 * Membutuhkan meta vapid-public-key, push-token-url, csrf-token dan tombol #pushEnableBtn.
 */
(function () {
  'use strict';
  var btn = document.getElementById('pushEnableBtn');
  var keyMeta = document.querySelector('meta[name="vapid-public-key"]');
  var urlMeta = document.querySelector('meta[name="push-token-url"]');
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var statusEl = document.getElementById('pushStatus');
  if (!btn || !keyMeta || !urlMeta || !csrfMeta) return;

  function setStatus(msg) {
    if (statusEl) statusEl.textContent = msg;
  }

  if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
    btn.style.display = 'none';
    setStatus('Browser ini tidak mendukung notifikasi push.');
    return;
  }

  function urlBase64ToUint8Array(base64String) {
    var padding = '='.repeat((4 - base64String.length % 4) % 4);
    var base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    var raw = atob(base64);
    var output = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; ++i) output[i] = raw.charCodeAt(i);
    return output;
  }

  btn.addEventListener('click', async function () {
    var emailEl = document.querySelector('input[name="email"]');
    var phoneEl = document.querySelector('input[name="phone"]');
    var email = emailEl ? emailEl.value.trim() : '';
    var phone = phoneEl ? phoneEl.value.trim() : '';
    if (!email && !phone) {
      setStatus('Isi email atau nomor WhatsApp terlebih dahulu sebelum mengaktifkan notifikasi.');
      if (emailEl) emailEl.focus(); else if (phoneEl) phoneEl.focus();
      return;
    }
    btn.disabled = true;
    try {
      var permission = await Notification.requestPermission();
      if (permission !== 'granted') {
        setStatus('Izin notifikasi ditolak. Aktifkan dari pengaturan browser lalu coba lagi.');
        btn.disabled = false;
        return;
      }
      await navigator.serviceWorker.register('/sw.js');
      var reg = await navigator.serviceWorker.ready;
      var sub = await reg.pushManager.getSubscription();
      if (!sub) {
        sub = await reg.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: urlBase64ToUint8Array(keyMeta.content)
        });
      }
      var json = sub.toJSON ? sub.toJSON() : {};
      var keys = json.keys || {};
      var res = await fetch(urlMeta.content, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfMeta.content
        },
        body: JSON.stringify({
          token: sub.endpoint,
          p256dh: keys.p256dh,
          auth: keys.auth,
          platform: 'web',
          email: email || null,
          phone: phone || null
        })
      });
      var data = {};
      try { data = await res.json(); } catch (e) {}
      if (!res.ok) {
        setStatus(data.message || 'Gagal mendaftarkan perangkat.');
        btn.disabled = false;
        return;
      }
      setStatus('Notifikasi perangkat aktif untuk kontak ini.');
      btn.textContent = 'Notifikasi Aktif';
    } catch (err) {
      setStatus('Gagal mengaktifkan notifikasi: ' + (err && err.message ? err.message : err));
      btn.disabled = false;
    }
  });
})();
