const CACHE_VERSION = 'oqari-pos-v3';
const ASSET_CACHE = `${CACHE_VERSION}-assets`;
const SHELL_CACHE = `${CACHE_VERSION}-shell`;
const DATA_CACHE = `${CACHE_VERSION}-data`;

const STATIC_ASSETS = [
    '/logo-oqari.webp',
    '/Assest/notif_orderan_masuk.mp3',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(ASSET_CACHE)
            .then((cache) => cache.addAll(STATIC_ASSETS).catch(() => {}))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys
                .filter((key) => key.startsWith('oqari-pos-') && key !== ASSET_CACHE && key !== SHELL_CACHE && key !== DATA_CACHE)
                .map((key) => caches.delete(key))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'CLEAR_POS_CACHE') {
        event.waitUntil(Promise.all([caches.delete(SHELL_CACHE), caches.delete(DATA_CACHE)]));
    }
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Cache-first for Vite content-hashed build assets and static POS media
    if (url.pathname.startsWith('/build/assets/') || STATIC_ASSETS.includes(url.pathname)) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(request).then((response) => {
                    if (response && response.status === 200) {
                        const clone = response.clone();
                        caches.open(ASSET_CACHE).then((cache) => cache.put(request, clone));
                    }
                    return response;
                });
            })
        );
        return;
    }

    // Network-first with cache fallback for live orders JSON used by Pesanan Aktif & POS
    const isLiveOrdersApi = /^\/(?:cabang\/[a-z0-9-]+\/)?admin\/api\/orders\/live\/?$/.test(url.pathname);
    if (isLiveOrdersApi) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response && response.status === 200) {
                        const clone = response.clone();
                        caches.open(DATA_CACHE).then((cache) => cache.put(request, clone));
                    }
                    return response;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    return cached || new Response('[]', {
                        status: 200,
                        headers: { 'Content-Type': 'application/json' },
                    });
                })
        );
        return;
    }

    // Network-first with cache fallback for POS & Pesanan Aktif app shells
    const isOfflineSupportedShell = /^\/(?:cabang\/[a-z0-9-]+\/)?admin\/(?:pos|orders)\/?$/.test(url.pathname);
    if (isOfflineSupportedShell && request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response && response.status === 200 && !response.redirected) {
                        const clone = response.clone();
                        caches.open(SHELL_CACHE).then((cache) => cache.put(request, clone));
                    } else if (response.status === 401 || response.status === 403 || response.redirected) {
                        caches.open(SHELL_CACHE).then((cache) => cache.delete(request));
                    }
                    return response;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    if (cached) {
                        return cached;
                    }
                    const branchMatch = url.pathname.match(/^(\/cabang\/[a-z0-9-]+)\//);
                    const posUrl = `${branchMatch ? branchMatch[1] : ''}/admin/pos`;
                    return new Response(
                        `<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mode Offline</title></head><body style="font-family:sans-serif;padding:32px;text-align:center;"><h2>Koneksi Terputus</h2><p>Halaman ini belum tersimpan di cache perangkat ini. Sambungkan internet sebentar lalu muat ulang halaman sekali agar bisa dibuka offline.</p><p style="margin-top:20px;"><a href="${posUrl}" style="display:inline-block;padding:10px 18px;background:#df5826;color:#fff;text-decoration:none;border-radius:10px;font-weight:bold;">Buka Kasir POS</a></p></body></html>`,
                        { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
                    );
                })
        );
    }
});
