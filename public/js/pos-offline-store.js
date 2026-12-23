/*
 * Offline POS storage and sending. Shared by the normal POS (keeps the device ready and sends
 * waiting sales) and the offline screen. No dependencies.
 *
 * IndexedDB "pos-offline":  kv    snapshot (products, prices, shop), device code, receipt counter
 *                           sales one record per offline sale, key = uuid
 */
window.PosOffline = (function () {
    'use strict';
    var CACHE = 'pos-offline-v1', SHELL = '/pos/offline', KEEP_SENT_DAYS = 7;
    var opening = null, listeners = [];

    function db() {
        if (!opening) {
            opening = new Promise(function (resolve, reject) {
                var r = indexedDB.open('pos-offline', 1);
                r.onupgradeneeded = function () {
                    r.result.createObjectStore('kv');
                    r.result.createObjectStore('sales', { keyPath: 'uuid' });
                };
                r.onsuccess = function () { resolve(r.result); };
                r.onerror = function () { opening = null; reject(r.error); };
            });
        }
        return opening;
    }

    // runs work(tx) and resolves with its result once the data is really on disk
    function tx(stores, mode, work) {
        return db().then(function (d) {
            return new Promise(function (resolve, reject) {
                var t;
                try { t = d.transaction(stores, mode, { durability: 'strict' }); } catch (e) { t = d.transaction(stores, mode); }
                var out = {};
                t.oncomplete = function () { resolve(out.value); };
                t.onerror = t.onabort = function () { reject(t.error || new Error('storage')); };
                work(t, out);
            });
        });
    }
    function get(store, key) {
        return tx([store], 'readonly', function (t, out) { t.objectStore(store).get(key).onsuccess = function (e) { out.value = e.target.result; }; });
    }
    function put(store, value, key) {
        return tx([store], 'readwrite', function (t) { key === undefined ? t.objectStore(store).put(value) : t.objectStore(store).put(value, key); });
    }
    function sales() {
        return tx(['sales'], 'readonly', function (t, out) { t.objectStore('sales').getAll().onsuccess = function (e) { out.value = e.target.result; }; })
            .then(function (l) { return l.sort(function (a, b) { return b.sold_at - a.sold_at; }); });
    }

    function uuid() {
        if (window.crypto && crypto.randomUUID) { return crypto.randomUUID(); }
        var b = crypto.getRandomValues(new Uint8Array(16));
        b[6] = (b[6] & 15) | 64; b[8] = (b[8] & 63) | 128;
        var h = Array.prototype.map.call(b, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
        return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
    }

    // receipt number and sale are written together, so numbers never repeat on a device
    function addSale(sale) {
        sale.uuid = uuid();
        sale.state = 'waiting';
        return tx(['kv', 'sales'], 'readwrite', function (t, out) {
            var kv = t.objectStore('kv');
            kv.get('device').onsuccess = function (e) {
                var device = e.target.result || { code: uuid().slice(0, 4).toUpperCase(), seq: 0 };
                device.seq++;
                kv.put(device, 'device');
                sale.receipt_no = 'OFF-' + device.code + '-' + ('000' + device.seq).slice(-Math.max(4, String(device.seq).length));
                t.objectStore('sales').add(sale);
                out.value = sale;
            };
        }).then(function (s) { changed(); return s; });
    }
    function removeSale(id) {
        return tx(['sales'], 'readwrite', function (t) { t.objectStore('sales').delete(id); }).then(changed);
    }

    // timeouts matter: with a dead uplink the browser can wait for minutes
    function request(url, options, ms) {
        options = options || {};
        var stop = new AbortController(), timer = setTimeout(function () { stop.abort(); }, ms || 15000);
        options.signal = stop.signal;
        options.credentials = 'same-origin';
        options.cache = 'no-store';
        options.headers = Object.assign({ Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, options.headers || {});
        return fetch(url, options).finally(function () { clearTimeout(timer); });
    }
    function json(url, options, ms) {
        return request(url, options, ms).then(function (r) {
            if (!r.ok || r.redirected || (r.headers.get('content-type') || '').indexOf('json') === -1) {
                var e = new Error('http'); e.status = r.redirected ? 401 : r.status; throw e;
            }
            return r.json();
        });
    }

    function refresh() {
        return json('/pos/offline/data', {}, 60000).then(function (d) {
            delete d.token; // short-lived, and not for keeping on a device
            d.at = Date.now();
            return put('kv', d, 'snapshot').then(function () { changed(); return d; });
        });
    }

    // saves the offline screen and the files it uses
    function warm() {
        if (!window.caches || !('serviceWorker' in navigator)) { return Promise.resolve(false); }
        return navigator.serviceWorker.register('/sw-pos.js', { scope: '/pos/' }).then(function () {
            return request(SHELL, { headers: { Accept: 'text/html' } }, 30000);
        }).then(function (r) {
            if (!r.ok || r.redirected) { return false; }
            return r.text().then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var urls = Array.prototype.map.call(doc.querySelectorAll('script[src],link[href]'), function (n) {
                    return new URL(n.getAttribute('src') || n.getAttribute('href'), location.origin).href;
                });
                return caches.open(CACHE).then(function (c) {
                    // files first: the saved page must never point at a file that is missing
                    return c.addAll(urls).then(function () {
                        return c.put(SHELL, new Response(html, { headers: { 'Content-Type': 'text/html; charset=UTF-8' } }));
                    }).then(function () { return c.keys(); }).then(function (keys) {
                        return Promise.all(keys.filter(function (k) {
                            return new URL(k.url).pathname !== SHELL && urls.indexOf(k.url) === -1;
                        }).map(function (k) { return c.delete(k); }));
                    });
                }).then(function () { return true; });
            });
        });
    }

    function changed() { listeners.forEach(function (f) { f(); }); }

    /*
     * Sends waiting sales, oldest first. Resolves with {online, reason, sent}.
     * reason: 'sign_in' or 'other_user' when nothing could be sent although the server answered.
     * Sending twice is harmless: the server recognises the uuid.
     */
    var running = null;
    function send(retryFailed) {
        if (!running) {
            var work = function () { return sendAll(retryFailed); };
            running = (navigator.locks ? navigator.locks.request('pos-offline-send', work) : work())
                .finally(function () { running = null; });
        }
        return running;
    }
    function sendAll(retryFailed) {
        var result = { online: true, reason: null, sent: 0 };
        return json('/pos/offline/ping', {}, 10000).then(function (me) {
            return sales().then(function (all) {
                purge(all);
                var open = all.filter(function (s) { return s.state === 'waiting' || (retryFailed && s.state === 'failed'); }).reverse();
                var mine = open.filter(function (s) { return s.user_id === me.user_id && s.business_id === me.business_id; });
                if (open.length && !mine.length) { result.reason = 'other_user'; }
                return mine.reduce(function (chain, s) { return chain.then(function () { return sendOne(s, me.token, result); }); }, Promise.resolve());
            });
        }).catch(function (e) {
            if (e.status === 401 || e.status === 419) { result.reason = 'sign_in'; }
            else if (!e.status) { result.online = false; }
            else { result.reason = 'server'; }
        }).then(function () { changed(); return result; });
    }
    function sendOne(s, token, result) {
        return json('/pos/offline/sync', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(s.payload && Object.assign({ uuid: s.uuid, receipt_no: s.receipt_no, sold_at: s.sold_at, user_id: s.user_id }, s.payload))
        }, 60000).then(function (r) {
            s.state = r.success ? 'sent' : 'failed';
            s.error = r.success ? null : r.msg;
            s.invoice_no = r.invoice_no || null;
            if (r.success) { result.sent++; s.sent_at = Date.now(); }
            return put('sales', s);
        }, function (e) {
            // 422/403: this sale is the problem, go on with the next. Anything else: stop, try later
            if (e.status === 422 || e.status === 403) { s.state = 'failed'; s.error = 'HTTP ' + e.status; return put('sales', s); }
            throw e;
        });
    }
    function purge(all) {
        var limit = Date.now() - KEEP_SENT_DAYS * 86400000;
        all.forEach(function (s) { if (s.state === 'sent' && s.sent_at < limit) { removeSale(s.uuid); } });
    }

    return {
        snapshot: function () { return get('kv', 'snapshot'); },
        refresh: refresh, warm: warm, sales: sales, addSale: addSale, removeSale: removeSale, send: send,
        onChange: function (f) { listeners.push(f); },
        persist: function () { if (navigator.storage && navigator.storage.persist) { navigator.storage.persist().catch(function () {}); } }
    };
})();
