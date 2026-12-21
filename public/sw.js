/*
 * CPSU ONE service worker.
 *
 * Privacy rule: pages and Inertia responses carry employee data, so they are NEVER cached.
 * Only fingerprinted build assets (/build/*), icons and the offline page are stored.
 * Bump VERSION to drop old caches on the next visit.
 */
const VERSION = 'v3';
// The folder this worker serves (/ or /cpsu-one/ on a shared domain); all paths below are inside it.
const BASE = new URL('./', self.location).pathname;
const STATIC_CACHE = `cpsu-one-static-${VERSION}`;
const PRECACHE = [
    'offline.html',
    'icons/icon-192.png',
    'icons/icon-512.png',
    'manifest.webmanifest',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)),
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((k) => k !== STATIC_CACHE)
                        .map((k) => caches.delete(k)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // Full page loads: always the network; show the offline page only when it is unreachable.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(BASE + 'offline.html')),
        );
        return;
    }

    // Vite assets have content hashes in their names, so cache-first is always correct.
    if (
        url.pathname.startsWith(BASE + 'build/') ||
        url.pathname.startsWith(BASE + 'icons/')
    ) {
        event.respondWith(
            caches.match(request).then(
                (cached) =>
                    cached ||
                    fetch(request).then((response) => {
                        if (response.ok) {
                            const copy = response.clone();
                            caches
                                .open(STATIC_CACHE)
                                .then((cache) => cache.put(request, copy));
                        }
                        return response;
                    }),
            ),
        );
    }
    // Everything else (Inertia JSON, API, uploads) goes straight to the network.
});
