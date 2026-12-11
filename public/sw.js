/* Praxcamp service worker: PWA install + Web Push. */
self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

const FONT_CACHE = 'praxcamp-fonts-v1';

self.addEventListener('fetch', (event) => {
    if (event.request.destination !== 'font') {
        return;
    }

    const url = new URL(event.request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    event.respondWith((async () => {
        const cache = await caches.open(FONT_CACHE);
        const cached = await cache.match(event.request);

        if (cached) {
            return cached;
        }

        const response = await fetch(event.request);

        if (response.ok) {
            cache.put(event.request, response.clone());
        }

        return response;
    })());
});

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch {
        payload = { body: event.data ? event.data.text() : '' };
    }

    const title = payload.title || 'Praxcamp';
    const options = {
        body: payload.body || 'Open Praxcamp to see what is new.',
        icon: payload.icon || '/icons/icon-192.png',
        badge: payload.badge || '/icons/favicon-32.png',
        tag: payload.tag || 'praxcamp',
        data: {
            url: payload.url || '/',
        },
        renotify: false,
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = event.notification.data?.url || '/';

    event.waitUntil((async () => {
        const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });

        for (const client of clients) {
            if ('focus' in client) {
                await client.focus();
                if ('navigate' in client) {
                    await client.navigate(url);
                }

                return;
            }
        }

        if (self.clients.openWindow) {
            await self.clients.openWindow(url);
        }
    })());
});
