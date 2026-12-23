/*
 * Service worker for the POS only (scope /pos/). It never touches other pages or requests:
 *  - opening the POS without internet shows the saved offline screen
 *  - the offline screen's own files come from the saved copy
 * js/pos-offline-store.js fills the cache.
 */
var CACHE = 'pos-offline-v1';
var SHELL = '/pos/offline';

self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });

self.addEventListener('fetch', function (e) {
    var req = e.request;
    if (req.method !== 'GET') { return; }
    var url = new URL(req.url);
    if (url.origin !== location.origin) { return; }

    if (req.mode === 'navigate') {
        if (url.pathname !== '/pos/create' && url.pathname !== SHELL) { return; }
        e.respondWith(fetch(req).catch(function (err) {
            return caches.open(CACHE).then(function (c) { return c.match(SHELL); }).then(function (r) {
                if (r) { return r; }
                throw err;
            });
        }));
        return;
    }

    if (/^\/(js\/pos-offline|css\/pos-offline|fonts\/ui\/figtree)/.test(url.pathname)) {
        e.respondWith(caches.open(CACHE).then(function (c) { return c.match(req.url); }).then(function (r) { return r || fetch(req); }));
    }
});
