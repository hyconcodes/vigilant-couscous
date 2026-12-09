/* Praxmind service worker: PWA install + Web Push. */
self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch {
        payload = { body: event.data ? event.data.text() : '' };
    }

    const title = payload.title || 'Praxmind';
    const options = {
        body: payload.body || 'Open Praxmind to see what is new.',
        icon: '/icons/icon.svg',
        badge: '/icons/icon.svg',
        tag: payload.tag || 'praxmind',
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
