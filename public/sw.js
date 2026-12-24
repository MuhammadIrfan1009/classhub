const CACHE_NAME = 'classhub-static-v3';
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

self.addEventListener('push', (event) => {
    let payload;

    try {
        payload = event.data?.json();
    } catch (error) {
        console.error('Payload Web Push CLASSHUB tidak valid.', error);
        return;
    }

    if (!payload || typeof payload.title !== 'string' || typeof payload.body !== 'string') {
        console.error('Payload Web Push CLASSHUB tidak memiliki judul atau isi.');
        return;
    }

    event.waitUntil(self.registration.showNotification(payload.title, {
        body: payload.body,
        data: { url: payload.url },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = event.notification.data?.url;
    if (typeof url !== 'string') {
        console.error('Tujuan notifikasi CLASSHUB tidak tersedia.');
        return;
    }

    let target;
    try {
        target = new URL(url, self.location.origin);
    } catch (error) {
        console.error('Tujuan notifikasi CLASSHUB tidak valid.', error);
        return;
    }

    if (target.origin !== self.location.origin
        || !['http:', 'https:'].includes(target.protocol)) {
        return;
    }

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (clients) => {
            const currentClient = clients.find((client) => new URL(client.url).origin === self.location.origin);
            if (currentClient) {
                await currentClient.navigate(target.href);

                return currentClient.focus();
            }

            return self.clients.openWindow(target.href);
        })
    );
});
