/* POS Retail PWA service worker (v5).
 * Strategi:
 * - Navigasi: network-first, fallback cache, fallback halaman offline.
 * - Aset build (/build/): stale-while-revalidate.
 * - API GET: network-first + cache bacaan offline; non-GET tidak disentuh.
 * - Precaching dibuat toleran gagal (satu aset 404 tidak boleh menggagalkan install).
 * v6: jangan cache halaman auth (token CSRF basi = 419); bump agar cache
 * v5 yang menyimpan HTML auth lama langsung dibuang.
 */
const CACHE_NAME = 'pos-retail-v9';

const PRECACHE_URLS = [
    '/',
    '/manifest.json',
    '/manifest.webmanifest',
    '/pwa/icon.svg',
    '/pwa/icon-192.png',
    '/pwa/icon-512.png',
    '/favicon.svg',
];

const OFFLINE_HTML = `<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Offline — POS Retail</title>
<style>body{font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f8fafc;color:#334155;text-align:center;padding:24px}</style>
</head><body><div><h1>Kamu sedang offline</h1><p>Periksa koneksi internet lalu coba lagi.</p></div></body></html>`;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(async (cache) => {
            await Promise.allSettled(
                PRECACHE_URLS.map((url) =>
                    fetch(url, { cache: 'reload' }).then((res) => {
                        if (res && res.ok) return cache.put(url, res);
                        return Promise.resolve();
                    }).catch(() => Promise.resolve())
                )
            );
        })
    );
    self.skipWaiting();
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

// Web Push: tampilkan notifikasi pelanggan & buka URL saat diklik.
self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { title: 'Notifikasi', body: event.data ? event.data.text() : '' };
    }
    const title = data.title || 'Notifikasi';
    const options = {
        body: data.body || '',
        icon: data.icon || '/pwa/icon-192.png',
        badge: '/pwa/icon-192.png',
        data: { url: data.url || '/' },
    };
    if (data.tag) options.tag = data.tag;
    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.url) || '/';
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if ('focus' in client) {
                    if ('navigate' in client) {
                        client.navigate(targetUrl).catch(() => {});
                    }
                    return client.focus();
                }
            }
            if (self.clients.openWindow) return self.clients.openWindow(targetUrl);
        })
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
            );
        })
    );
    self.clients.claim();
});

function isSameOrigin(url) {
    try {
        return new URL(url).origin === self.location.origin;
    } catch (e) {
        return false;
    }
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;
    if (!isSameOrigin(request.url)) return;

    const url = new URL(request.url);

    // 1. Navigasi halaman: network-first + fallback offline.
    // Halaman auth TIDAK di-cache: HTML-nya membawa token CSRF sekali pakai per sesi.
    // Menyajikan versi cache-nya saat sesi sudah berganti = 419 "Page Expired".
    const NO_CACHE_NAV = ['/admin/login', '/login', '/register', '/portal/login', '/portal/register'];
    function isAuthPage(pathname) {
        return NO_CACHE_NAV.some((p) => pathname === p || pathname.startsWith('/password/'));
    }

    // Navigasi dengan batas waktu: di HP sinyal lemah, fetch bisa menggantung
    // puluhan detik (layar putih). Setelah timeout, pakai cache / halaman offline.
    const NAV_TIMEOUT_MS = 15000;
    function fetchWithTimeout(req, ms) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), ms);
        return fetch(req, { signal: controller.signal }).finally(() => clearTimeout(timer));
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetchWithTimeout(request, NAV_TIMEOUT_MS)
                .then((response) => {
                    if (response && response.ok && !isAuthPage(url.pathname)) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                    }
                    return response;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    if (cached) return cached;
                    const fallback = await caches.match('/');
                    if (fallback) return fallback;
                    return new Response(OFFLINE_HTML, {
                        status: 503,
                        headers: { 'Content-Type': 'text/html; charset=UTF-8' },
                    });
                })
        );
        return;
    }

    // 2. Aset build berversi: stale-while-revalidate.
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                const network = fetch(request)
                    .then((response) => {
                        if (response && response.ok) {
                            const clone = response.clone();
                            caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                        }
                        return response;
                    })
                    .catch(() => cached);
                return cached || network;
            })
        );
        return;
    }

    // 3. API: network-first, cache hanya GET sukses untuk bacaan offline.
    if (url.pathname.startsWith('/api/')) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response && response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                    }
                    return response;
                })
                .catch(() => caches.match(request))
        );
        return;
    }

    // 4. Aset same-origin lain (gambar, font lokal): stale-while-revalidate.
    event.respondWith(
        caches.match(request).then((cached) => {
            const network = fetch(request)
                .then((response) => {
                    if (response && (response.ok || response.type === 'opaque')) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                    }
                    return response;
                })
                .catch(() => cached);
            return cached || network;
        })
    );
});
