/*
 * Service worker: one job only — when a page cannot be opened because the
 * network is down, show /offline.html (the Panda Runner game) instead of the
 * browser's own error page.
 *
 * It caches nothing else and touches no other request. Page navigations go to
 * the network first, every time, so while the visitor is online the site
 * behaves exactly as it would without this file. Only GET navigations are
 * handled; form posts pass straight through.
 *
 * Bump CACHE whenever offline.html changes, so browsers fetch the new copy.
 */

const CACHE = 'bamboo-offline-v1';
const OFFLINE = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE)
            .then((cache) => cache.add(new Request(OFFLINE, { cache: 'reload' })))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(keys.filter((k) => k.startsWith('bamboo-offline-') && k !== CACHE).map((k) => caches.delete(k)));

        // Lets the browser start the page request while this worker boots,
        // so having a worker at all adds no delay to navigations.
        if (self.registration.navigationPreload) {
            await self.registration.navigationPreload.enable();
        }

        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.mode !== 'navigate' || request.method !== 'GET') return;

    event.respondWith((async () => {
        try {
            return (await event.preloadResponse) || (await fetch(request));
        } catch (error) {
            return (await caches.match(OFFLINE)) || Response.error();
        }
    })());
});
