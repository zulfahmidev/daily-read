/* Daily Read service worker.
 * - /build/* and icons: cache-first (file names are content-hashed).
 * - Pages (HTML navigations and Inertia JSON visits): network-first, cached for offline reading.
 * - Never touches /mcp, auth pages, or non-GET requests; logging in, signing up or out clears cached pages.
 */
const VERSION = 'v3';
const STATIC_CACHE = `daily-read-static-${VERSION}`;
const PAGE_CACHE = `daily-read-pages-${VERSION}`;
const PRECACHE = ['/offline.html', '/icons/icon-192.png', '/logo.svg', '/manifest.json'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((k) => ![STATIC_CACHE, PAGE_CACHE].includes(k)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

const AUTH_PATHS = ['/login', '/logout', '/register'];
const isBypassed = (url) => url.pathname.startsWith('/mcp') || AUTH_PATHS.includes(url.pathname);
const isStatic = (url) => url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || /\.(svg|png|ico|woff2?)$/.test(url.pathname);

// Inertia visits share URLs with full page loads, so store them under a distinct key.
const pageKey = (request) => {
    const url = new URL(request.url);
    if (request.headers.get('X-Inertia')) url.searchParams.set('__inertia', '1');
    return url.toString();
};

async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) return cached;
    const response = await fetch(request);
    if (response.ok) (await caches.open(STATIC_CACHE)).put(request, response.clone());
    return response;
}

async function networkFirst(request) {
    const key = pageKey(request);
    try {
        const response = await fetch(request);
        if (response.ok && !response.redirected && response.type === 'basic') {
            (await caches.open(PAGE_CACHE)).put(key, response.clone());
        }
        return response;
    } catch (error) {
        const cached = await caches.match(key);
        if (cached) return cached;
        if (request.mode === 'navigate') return caches.match('/offline.html');
        throw error;
    }
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (url.origin !== self.location.origin) return;

    // Signing in, signing up or out: forget cached pages so the next person never sees them.
    if (request.method === 'POST' && AUTH_PATHS.includes(url.pathname)) {
        event.waitUntil(caches.delete(PAGE_CACHE));
        return;
    }

    if (request.method !== 'GET' || isBypassed(url)) return;

    if (isStatic(url)) {
        event.respondWith(cacheFirst(request));
    } else if (request.mode === 'navigate' || request.headers.get('X-Inertia')) {
        event.respondWith(networkFirst(request));
    }
});
