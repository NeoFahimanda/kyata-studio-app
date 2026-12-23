const CACHE_NAME = 'kyata-static-v1';
const STATIC_ASSETS = [
    '/images/kyata-logo.png',
    '/images/icons/icon-192.png',
    '/images/icons/icon-512.png',
    '/images/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((cacheNames) => Promise.all(
                cacheNames
                    .filter((cacheName) => cacheName.startsWith('kyata-static-') && cacheName !== CACHE_NAME)
                    .map((cacheName) => caches.delete(cacheName)),
            ))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin || !STATIC_ASSETS.includes(url.pathname)) {
        return;
    }

    event.respondWith(
        caches.match(request, { ignoreSearch: true })
            .then((cachedResponse) => cachedResponse || fetch(request)),
    );
});

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch (error) {
        payload = { body: event.data ? event.data.text() : '' };
    }

    const title = typeof payload.title === 'string' ? payload.title : 'Kyata Art Studio';
    const data = payload.data && typeof payload.data === 'object' ? payload.data : {};
    const url = typeof payload.url === 'string'
        ? payload.url
        : (typeof data.url === 'string' ? data.url : '/dashboard');
    const options = {
        body: typeof payload.body === 'string' ? payload.body : '',
        icon: '/images/icons/icon-192.png',
        badge: '/images/icons/icon-192.png',
        tag: typeof payload.tag === 'string' ? payload.tag : 'kyata-notification',
        data: { url },
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const destination = new URL(event.notification.data?.url || '/dashboard', self.location.origin);
    if (destination.origin !== self.location.origin) destination.href = new URL('/dashboard', self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (clients) => {
            const existingClient = clients.find((client) => new URL(client.url).origin === destination.origin);

            if (existingClient) {
                const focusedClient = await existingClient.navigate(destination.href);
                return (focusedClient || existingClient).focus();
            }

            return self.clients.openWindow(destination.href);
        }),
    );
});
