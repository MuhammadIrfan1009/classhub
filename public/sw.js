const CACHE_NAME = 'classhub-static-v2';
const OFFLINE_URL = '/offline.html';

function isAllowedPath(pathname) {
    return pathname === OFFLINE_URL
        || pathname === '/manifest.webmanifest'
        || pathname === '/apple-touch-icon.png'
        || pathname.startsWith('/icons/')
        || pathname.startsWith('/build/');
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.add(OFFLINE_URL))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((cacheNames) => Promise.all(
                cacheNames
                    .filter((cacheName) => cacheName.startsWith('classhub-static-') && cacheName !== CACHE_NAME)
                    .map((cacheName) => caches.delete(cacheName))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const cache = await caches.open(CACHE_NAME);
                const offlinePage = await cache.match(OFFLINE_URL);
                if (!offlinePage) {
                    throw new Error('Offline page is not cached.');
                }

                return offlinePage;
            })
        );
        return;
    }

    if (!isAllowedPath(url.pathname)) {
        return;
    }

    event.respondWith(
        caches.open(CACHE_NAME).then(async (cache) => {
            const cached = await cache.match(request);
            if (cached) {
                return cached;
            }

            const response = await fetch(request);
            if (response.ok && response.type === 'basic') {
                await cache.put(request, response.clone());
            }

            return response;
        })
    );
});
