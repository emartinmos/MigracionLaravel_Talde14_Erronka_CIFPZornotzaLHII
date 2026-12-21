const STATIC_CACHE = 'galdutakoak-static-v6';
const PAGES_CACHE = 'galdutakoak-pages-v6';

const PRECACHE_ASSETS = [
    '/offline.html',
    '/manifest.json',
    '/img/bermeoko_udala_logotipoa.jpeg',
    '/img/bermeoko_udala_logotipoa_zuria.png',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/css/variables.css',
    '/css/layout.css',
    '/css/components.css',
    '/css/pages/login.css',
    '/css/pages/panela.css',
    '/css/pages/inbentarioa.css',
    '/css/pages/erreklamazioak.css',
    '/css/pages/emanaldia.css',
    '/css/pages/admin.css',
    '/js/vendor/alpine.min.js',
    '/js/offline-db.js',
    '/js/offline-sync.js',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE_ASSETS.map((u) => new Request(u, { cache: 'reload' }))))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key !== STATIC_CACHE && key !== PAGES_CACHE)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') {
        return;
    }

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Ez cacheatu API, administrazioa, osasun-pinga edo deskarga dinamikoak
    if (
        url.pathname === '/up' ||
        url.pathname.startsWith('/api/') ||
        url.pathname.startsWith('/admin') ||
        url.pathname.startsWith('/sinadurak/') ||
        url.pathname.endsWith('/csv')
    ) {
        return;
    }

    // Asset estatikoak: Cache-First + sareko eguneraketa
    if (
        url.pathname.startsWith('/css/') ||
        url.pathname.startsWith('/js/') ||
        url.pathname.startsWith('/img/') ||
        url.pathname.startsWith('/icons/') ||
        url.pathname.startsWith('/irudiak/')
    ) {
        event.respondWith(
            caches.match(req).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(req).then((res) => {
                    if (res && res.ok) {
                        const copy = res.clone();
                        caches.open(STATIC_CACHE).then((c) => c.put(req, copy));
                    }
                    return res;
                });
            })
        );
        return;
    }

    // HTML orriak: Network-First, sare gabe cachetatik edo /offline.html
    if (req.mode === 'navigate' || (req.headers.get('accept') || '').includes('text/html')) {
        event.respondWith(
            fetch(req)
                .then((res) => {
                    if (res && res.ok && res.type === 'basic') {
                        const copy = res.clone();
                        caches.open(PAGES_CACHE).then((c) => c.put(req, copy));
                    }
                    return res;
                })
                .catch(() => caches.match(req).then((cached) => cached || caches.match('/offline.html')))
        );
    }
});
