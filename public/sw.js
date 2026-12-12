// Dokan POS service worker: app shell + POS work offline; sales are queued in the page (localStorage) and synced later.
const CACHE = 'dokan-v1';
const SHELL = ['/sell', '/dashboard', '/manifest.webmanifest', '/icons/icon-192.png'];

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(CACHE).then((c) => Promise.allSettled(SHELL.map((u) => c.add(new Request(u, { credentials: 'include' }))))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== location.origin) return;
    // build assets & fonts: cache first
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname.startsWith('/uploads/')) {
        e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => { if (res.ok) caches.open(CACHE).then((c) => c.put(req, res.clone())); return res; })));
        return;
    }
    // pages: network first, fall back to cache (POS keeps working offline)
    if (req.mode === 'navigate' || (req.headers.get('accept') || '').includes('text/html')) {
        e.respondWith(fetch(req).then((res) => {
            if (res.ok && ['/sell', '/dashboard', '/buy', '/quick-sell'].includes(url.pathname)) { const copy = res.clone(); caches.open(CACHE).then((c) => c.put(req, copy)); }
            return res;
        }).catch(() => caches.match(req).then((hit) => hit || caches.match('/sell'))));
    }
});
