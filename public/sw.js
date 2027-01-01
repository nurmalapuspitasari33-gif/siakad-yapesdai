const CACHE_NAME = 'siakad-pwa-v1';
const CACHE_PREFIX = 'siakad-pwa-';
const STATIC_ASSETS = [
    '/offline.html',
    '/manifest.webmanifest',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const cache = await caches.open(CACHE_NAME);

        await cache.addAll(STATIC_ASSETS);
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const cacheNames = await caches.keys();

        await Promise.all(cacheNames
            .filter((cacheName) => cacheName.startsWith(CACHE_PREFIX) && cacheName !== CACHE_NAME)
            .map((cacheName) => caches.delete(cacheName)));
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (
        request.method !== 'GET'
        || request.mode !== 'navigate'
        || url.origin !== self.location.origin
        || url.pathname === '/api'
        || url.pathname.startsWith('/api/')
    ) {
        return;
    }

    event.respondWith((async () => {
        try {
            return await fetch(request);
        } catch (error) {
            if (!self.navigator.onLine) {
                const offlinePage = await caches.match('/offline.html');

                if (offlinePage) {
                    return offlinePage;
                }
            }

            throw error;
        }
    })());
});
