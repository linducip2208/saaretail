{{--
    Partial PWA — dipakai bersama oleh layout app (Tabler) dan portal (Tailwind).
    Sengaja memakai inline style + vanilla JS agar tidak bergantung framework CSS.
    Isi: banner offline/online, prompt install, toast update service worker,
    dan sinkronisasi <meta name="theme-color"> dengan tema aktif.
--}}
<div id="pwaOfflineBar" role="status" aria-live="polite" style="display:none;position:fixed;top:0;left:0;right:0;z-index:2147483000;padding:calc(8px + env(safe-area-inset-top)) 14px 8px;background:#d63939;color:#fff;font:600 13px/1.35 system-ui,-apple-system,'Segoe UI',sans-serif;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,.18)">
    <span id="pwaOfflineText">Anda sedang offline — data yang sudah dimuat tetap bisa diakses.</span>
</div>

<div id="pwaInstallWrap" style="display:none;position:fixed;left:14px;bottom:calc(14px + env(safe-area-inset-bottom));z-index:2147482000;max-width:min(320px,calc(100vw - 28px))">
    <div style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:14px;background:#0B1530;color:#fff;box-shadow:0 12px 32px rgba(0,0,0,.28);font:400 13px/1.3 system-ui,-apple-system,'Segoe UI',sans-serif">
        <img src="/pwa/icon-192.png" alt="" width="34" height="34" style="border-radius:9px;flex-shrink:0">
        <div style="min-width:0;flex:1 1 auto">
            <strong style="display:block;font-size:13px;font-weight:700">Pasang {{ \App\Services\BrandService::name() }}</strong>
            <span style="display:block;font-size:11.5px;opacity:.75">Akses lebih cepat, bisa dipakai offline.</span>
        </div>
        <button type="button" id="pwaInstallBtn" style="flex-shrink:0;border:0;border-radius:9px;padding:8px 12px;background:#4F46E5;color:#fff;font:700 12px system-ui,-apple-system,'Segoe UI',sans-serif;cursor:pointer">Install</button>
        <button type="button" id="pwaInstallDismiss" aria-label="Tutup ajakan install" style="flex-shrink:0;border:0;background:transparent;color:#fff;opacity:.55;font-size:20px;line-height:1;cursor:pointer;padding:0 2px">&times;</button>
    </div>
</div>

<div id="pwaUpdateToast" role="status" aria-live="polite" style="display:none;position:fixed;left:50%;transform:translateX(-50%);bottom:calc(18px + env(safe-area-inset-bottom));z-index:2147483000;align-items:center;gap:12px;padding:10px 14px;border-radius:12px;background:#0B1530;border:1px solid #26355c;color:#fff;box-shadow:0 12px 32px rgba(0,0,0,.35);font:400 13px/1.3 system-ui,-apple-system,'Segoe UI',sans-serif;max-width:calc(100vw - 24px)">
    <i style="font-style:normal">Versi baru tersedia.</i>
    <button type="button" id="pwaUpdateBtn" style="border:0;border-radius:8px;padding:7px 11px;background:#4F46E5;color:#fff;font:700 12px system-ui,-apple-system,'Segoe UI',sans-serif;cursor:pointer">Muat ulang</button>
</div>

<script nonce="{{ csp_nonce() }}">
(function () {
    'use strict';

    var root = document.documentElement;
    var DISMISS_KEY = 'posretail.pwa.installDismissedAt';
    var DISMISS_DAYS = 14;

    function isStandalone() {
        return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
            window.navigator.standalone === true ||
            document.referrer.indexOf('android-app://') === 0;
    }

    /* ---------- 1. Banner offline / online ---------- */
    var bar = document.getElementById('pwaOfflineBar');
    var barText = document.getElementById('pwaOfflineText');
    var reconnectTimer = null;

    function renderConnection() {
        if (!bar || !barText) return;
        if (navigator.onLine) {
            if (bar.style.display !== 'none' && bar.dataset.state === 'offline') {
                bar.dataset.state = 'online';
                bar.style.background = '#2fb344';
                barText.textContent = 'Kembali online.';
                clearTimeout(reconnectTimer);
                reconnectTimer = setTimeout(function () { bar.style.display = 'none'; }, 2500);
            } else if (!bar.dataset.state) {
                bar.style.display = 'none';
            }
        } else {
            clearTimeout(reconnectTimer);
            bar.dataset.state = 'offline';
            bar.style.background = '#d63939';
            barText.textContent = 'Anda sedang offline — data yang sudah dimuat tetap bisa diakses.';
            bar.style.display = 'block';
        }
    }

    window.addEventListener('online', renderConnection);
    window.addEventListener('offline', renderConnection);
    renderConnection();

    /* ---------- 2. Prompt install ---------- */
    var installWrap = document.getElementById('pwaInstallWrap');
    var installBtn = document.getElementById('pwaInstallBtn');
    var installDismiss = document.getElementById('pwaInstallDismiss');
    var deferredPrompt = null;

    function recentlyDismissed() {
        try {
            var at = parseInt(localStorage.getItem(DISMISS_KEY) || '0', 10);
            return at > 0 && (Date.now() - at) < DISMISS_DAYS * 86400000;
        } catch (e) { return false; }
    }

    function showInstall() {
        if (!installWrap || isStandalone() || recentlyDismissed()) return;
        installWrap.style.display = 'block';
    }

    function hideInstall() {
        if (installWrap) installWrap.style.display = 'none';
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        showInstall();
    });

    if (installBtn) {
        installBtn.addEventListener('click', function () {
            if (!deferredPrompt) { hideInstall(); return; }
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then(function () {
                deferredPrompt = null;
                hideInstall();
            }).catch(function () {
                deferredPrompt = null;
                hideInstall();
            });
        });
    }

    if (installDismiss) {
        installDismiss.addEventListener('click', function () {
            try { localStorage.setItem(DISMISS_KEY, String(Date.now())); } catch (e) {}
            hideInstall();
        });
    }

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        hideInstall();
    });

    /* ---------- 3. Service worker + toast update ---------- */
    var toast = document.getElementById('pwaUpdateToast');
    var updateBtn = document.getElementById('pwaUpdateBtn');
    var waitingWorker = null;

    function showUpdate(worker) {
        waitingWorker = worker;
        if (toast) toast.style.display = 'flex';
    }

    if (updateBtn) {
        updateBtn.addEventListener('click', function () {
            if (waitingWorker) {
                waitingWorker.postMessage({ type: 'SKIP_WAITING' });
            }
            window.location.reload();
        });
    }

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').then(function (reg) {
                if (reg.waiting && navigator.serviceWorker.controller) showUpdate(reg.waiting);
                reg.addEventListener('updatefound', function () {
                    var installing = reg.installing;
                    if (!installing) return;
                    installing.addEventListener('statechange', function () {
                        if (installing.state === 'installed' && navigator.serviceWorker.controller) {
                            showUpdate(installing);
                        }
                    });
                });
            }).catch(function () {});
        });

        navigator.serviceWorker.addEventListener('controllerchange', function () {
            if (toast) toast.style.display = 'none';
        });
    }

    /* ---------- 4. theme-color mengikuti tema aktif ---------- */
    var themeMeta = document.querySelector('meta[name="theme-color"]');
    function syncThemeColor() {
        if (!themeMeta) return;
        var isDark = root.getAttribute('data-bs-theme') === 'dark';
        var accent = '';
        try {
            accent = getComputedStyle(root).getPropertyValue('--app-primary').trim();
        } catch (e) {}
        if (isDark) {
            themeMeta.setAttribute('content', '#0B1530');
        } else if (/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(accent)) {
            themeMeta.setAttribute('content', accent);
        } else {
            themeMeta.setAttribute('content', '#4f46e5');
        }
    }

    syncThemeColor();
    if (window.MutationObserver) {
        new MutationObserver(syncThemeColor).observe(root, { attributes: true, attributeFilter: ['data-bs-theme'] });
    }
})();
</script>
