/* Offline POS screen. Texts come from the page (window.POS_OFFLINE_TEXT). */
(function () {
    'use strict';
    var T = window.POS_OFFLINE_TEXT, S = window.PosOffline;
    var $ = function (id) { return document.getElementById(id); };
    var snap = null, byId = {}, sold = {}, cart = [], cashTouched = false, busy = false, online = null, reason = null;

    function text(key, vars) {
        var s = T[key] || key;
        for (var k in vars || {}) { s = s.split(':' + k).join(vars[k]); }
        return s;
    }
    function el(tag, cls, content) {
        var n = document.createElement(tag);
        if (cls) { n.className = cls; }
        if (content !== undefined) { n.textContent = content; }
        return n;
    }
    function round(v, p) { var f = Math.pow(10, p); return Math.round((v + Number.EPSILON * Math.sign(v)) * f) / f; }
    function money(v) {
        var p = snap ? snap.shop.precision : 2;
        return (snap ? snap.shop.currency : '৳') + ' ' + Number(v).toLocaleString('en-US', { minimumFractionDigits: p, maximumFractionDigits: p });
    }
    function qty(v) { return String(round(v, 3)); }

    /* ---------- toast */
    var toastTimer;
    function toast(msg, bad) {
        var t = $('toast');
        t.textContent = msg; t.className = 'show' + (bad ? ' bad' : '');
        clearTimeout(toastTimer); toastTimer = setTimeout(function () { t.className = ''; }, bad ? 6000 : 3000);
    }

    /* ---------- products */
    function left(p) { return p.stock === null ? Infinity : round(p.stock - (sold[p.id] || 0), 4); }
    function inCart(id) { var l = cart.find(function (c) { return c.p.id === id; }); return l ? l.qty : 0; }

    function drawProducts() {
        var box = $('products'), words = $('search').value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        box.textContent = '';
        if (!snap) { box.appendChild(el('p', 'empty', text('no_data'))); return; }
        var list = snap.products.filter(function (p) {
            var hay = (p.name + ' ' + p.sku).toLowerCase();
            return words.every(function (w) { return hay.indexOf(w) !== -1; });
        });
        if (!list.length) { box.appendChild(el('p', 'empty', text('no_products'))); }
        list.slice(0, 200).forEach(function (p) {
            var b = el('button', 'tile'); b.type = 'button'; b.dataset.id = p.id;
            b.appendChild(el('span', 'tile-name', p.name));
            var foot = el('span', 'tile-foot');
            foot.appendChild(el('strong', '', money(p.price)));
            if (p.stock !== null) { foot.appendChild(el('small', left(p) <= 0 ? 'out' : '', text('in_stock', { qty: qty(left(p)), unit: p.unit || '' }))); }
            b.appendChild(foot);
            b.addEventListener('click', function () { add(p, 1); });
            box.appendChild(b);
        });
    }

    /* ---------- cart */
    function setQty(p, n) {
        n = p.decimal ? round(n, 3) : Math.floor(n);
        if (!(n > 0)) { return false; }
        if (!snap.shop.allow_overselling && n > left(p)) {
            toast(text('stock_left', { qty: qty(Math.max(0, left(p))), unit: p.unit || '', name: p.name }), true);
            return false;
        }
        var l = cart.find(function (c) { return c.p.id === p.id; });
        if (l) { l.qty = n; } else { cart.push({ p: p, qty: n }); }
        return true;
    }
    function add(p, n) { setQty(p, inCart(p.id) + n); drawCart(); }

    function totals() {
        var shop = snap.shop, sub = 0;
        cart.forEach(function (l) { sub += round(l.qty * l.p.price, 4); });
        var disc = shop.discount.type === 'fixed' ? shop.discount.amount : sub * shop.discount.amount / 100;
        var tax = shop.tax.id ? (sub - disc) * shop.tax.rate / 100 : 0;
        var exact = sub - disc + tax;
        var total = shop.rounding > 0 ? Math.round(exact / shop.rounding) * shop.rounding : exact;
        total = round(total, shop.precision);
        return { sub: sub, disc: disc, tax: tax, round: shop.rounding > 0 ? total - exact : 0, total: total };
    }

    function drawCart() {
        var box = $('lines');
        box.textContent = '';
        if (!snap || !cart.length) { box.appendChild(el('p', 'empty', text('cart_empty'))); }
        cart.forEach(function (l) {
            var row = el('div', 'line');
            row.appendChild(el('span', 'line-name', l.p.name));
            var del = el('button', 'icon', '×'); del.type = 'button'; del.setAttribute('aria-label', text('remove') + ' ' + l.p.name);
            del.addEventListener('click', function () { cart.splice(cart.indexOf(l), 1); drawCart(); });
            row.appendChild(del);
            var step = el('div', 'step');
            var minus = el('button', '', '−'), plus = el('button', '', '+'), input = el('input');
            minus.type = plus.type = 'button';
            minus.setAttribute('aria-label', '−1 ' + l.p.name); plus.setAttribute('aria-label', '+1 ' + l.p.name);
            input.value = qty(l.qty); input.inputMode = 'decimal'; input.setAttribute('aria-label', text('quantity') + ' ' + l.p.name);
            minus.addEventListener('click', function () { if (l.qty > 1) { setQty(l.p, l.qty - 1); drawCart(); } });
            plus.addEventListener('click', function () { add(l.p, 1); });
            input.addEventListener('focus', function () { input.select(); });
            input.addEventListener('change', function () { setQty(l.p, parseFloat(input.value)); drawCart(); });
            step.appendChild(minus); step.appendChild(input); step.appendChild(plus);
            row.appendChild(step);
            row.appendChild(el('span', 'line-each', '× ' + money(l.p.price)));
            row.appendChild(el('strong', 'line-total', money(l.qty * l.p.price)));
            box.appendChild(row);
        });
        drawTotals();
        try { sessionStorage.setItem('pos-offline-cart', JSON.stringify(cart.map(function (l) { return [l.p.id, l.qty]; }))); } catch (e) {}
    }

    function drawTotals() {
        var t = snap && cart.length ? totals() : { sub: 0, disc: 0, tax: 0, round: 0, total: 0 };
        var box = $('sums'); box.textContent = '';
        [['subtotal', t.sub, t.disc || t.tax || t.round], ['discount', -t.disc, t.disc], ['tax', t.tax, t.tax], ['round_off', t.round, Math.abs(t.round) > 0.0001]].forEach(function (r) {
            if (!r[2]) { return; }
            var d = el('div'); d.appendChild(el('span', '', text(r[0]))); d.appendChild(el('span', '', money(r[1]))); box.appendChild(d);
        });
        $('total').textContent = money(t.total);
        if (!cashTouched) { $('cash').value = cart.length ? t.total : ''; }
        var change = (parseFloat($('cash').value) || 0) - t.total;
        $('change').textContent = money(Math.max(0, change));
        $('save').disabled = $('save_print').disabled = !cart.length || busy;

        var quick = $('quick'); quick.textContent = '';
        if (cart.length) {
            var notes = [100, 200, 500, 1000].map(function (n) { return Math.ceil(t.total / n) * n; })
                .filter(function (n, i, a) { return n > t.total && a.indexOf(n) === i; });
            [t.total].concat(notes).forEach(function (n, i) {
                var b = el('button', '', i ? String(n) : text('exact')); b.type = 'button';
                b.addEventListener('click', function () { $('cash').value = n; cashTouched = i > 0; drawTotals(); });
                quick.appendChild(b);
            });
        }
    }

    /* ---------- save */
    function save(print) {
        if (busy || !cart.length) { return; }
        var t = totals(), shop = snap.shop, tendered = round(parseFloat($('cash').value) || 0, shop.precision);
        if (tendered < t.total) { toast(text('not_enough_cash'), true); $('cash').focus(); return; }
        busy = true; drawTotals();
        var sale = {
            user_id: snap.user.id, business_id: snap.user.business_id, sold_at: Date.now(),
            cashier: snap.user.name, shop: shop, sums: t, change: round(tendered - t.total, shop.precision),
            lines: cart.map(function (l) { return { id: l.p.id, name: l.p.name, unit: l.p.unit, qty: l.qty, price: l.p.price }; }),
            payload: {
                location_id: shop.location_id, tax_id: shop.tax.id, discount_type: shop.discount.type, discount_amount: shop.discount.amount,
                rounding: shop.rounding, total: t.total, tendered: tendered,
                items: cart.map(function (l) {
                    var p = l.p;
                    return { id: p.id, qty: l.qty, price: p.price, unit_price: p.unit_price, item_tax: p.item_tax, tax_id: p.tax_id,
                        discount_id: p.discount_id, discount_type: p.discount_type, discount_amount: p.discount_amount };
                })
            }
        };
        // the cart is only emptied once the sale is safely stored
        S.addSale(sale).then(function (s) {
            busy = false; cart = []; cashTouched = false;
            toast(text('saved', { receipt: s.receipt_no }));
            return reload().then(function () {
                drawCart();
                if (print) { printReceipt(s); }
                send();
            });
        }, function () { busy = false; drawTotals(); toast(text('save_failed'), true); });
    }

    function printReceipt(s) {
        var r = $('receipt'); r.textContent = '';
        var row = function (a, b, cls) { var d = el('div', 'r-row ' + (cls || '')); d.appendChild(el('span', '', a)); d.appendChild(el('span', '', b)); r.appendChild(d); };
        r.appendChild(el('h1', '', s.shop.name));
        [s.shop.address, s.shop.mobile, s.shop.tax_number ? (s.shop.tax_label || '') + ': ' + s.shop.tax_number : ''].forEach(function (x) { if (x) { r.appendChild(el('p', '', x)); } });
        r.appendChild(el('hr'));
        row(text('receipt'), s.receipt_no); row(new Date(s.sold_at).toLocaleString('en-GB', { hour12: false }), s.cashier || '');
        if (s.invoice_no) { row('Invoice', s.invoice_no); }
        r.appendChild(el('hr'));
        s.lines.forEach(function (l) { r.appendChild(el('div', '', l.name)); row(qty(l.qty) + ' ' + (l.unit || '') + ' × ' + money(l.price), money(l.qty * l.price)); });
        r.appendChild(el('hr'));
        if (s.sums.disc) { row(text('discount'), money(-s.sums.disc)); }
        if (s.sums.tax) { row(text('tax'), money(s.sums.tax)); }
        row(text('total'), money(s.sums.total), 'r-total');
        row(text('cash_received'), money(s.payload.tendered)); row(text('change'), money(s.change));
        r.appendChild(el('hr'));
        if (!s.invoice_no) { r.appendChild(el('p', '', text('temp_receipt'))); }
        r.appendChild(el('p', '', text('thanks')));
        window.print();
    }

    /* ---------- sales on this device */
    function drawSales(all) {
        var open = all.filter(function (s) { return s.state !== 'sent'; });
        var failed = open.some(function (s) { return s.state === 'failed'; });
        $('queue').textContent = open.length ? text('waiting', { count: open.length }) : text('all_sent');
        $('queue').className = 'chip' + (failed ? ' bad' : open.length ? ' wait' : '');
        $('note').textContent = open.length && (reason === 'sign_in' || reason === 'other_user') ? text(reason) : '';
        $('login').hidden = !(open.length && reason === 'sign_in');
        $('send').hidden = !open.length;
        var box = $('sales'); box.textContent = '';
        if (!all.length) { box.appendChild(el('p', 'empty', text('no_sales'))); }
        all.forEach(function (s) {
            var row = el('div', 'sale'), info = el('div');
            info.appendChild(el('strong', '', s.receipt_no + (s.invoice_no ? ' → ' + s.invoice_no : '')));
            info.appendChild(el('small', '', new Date(s.sold_at).toLocaleString('en-GB', { hour12: false }) + ' · ' + money(s.sums.total)));
            var st = el('small', 'state ' + s.state, text('state_' + s.state) + (s.error ? ': ' + s.error : '')); info.appendChild(st);
            row.appendChild(info);
            var p = el('button', '', text('print')); p.type = 'button'; p.addEventListener('click', function () { printReceipt(s); }); row.appendChild(p);
            if (s.state === 'failed') {
                var d = el('button', 'danger', text('delete_sale')); d.type = 'button';
                d.addEventListener('click', function () { if (confirm(text('delete_confirm', { receipt: s.receipt_no }))) { S.removeSale(s.uuid); } });
                row.appendChild(d);
            }
            box.appendChild(row);
        });
    }

    // reads the device again: prices, and stock already sold since they were loaded
    function reload() {
        return Promise.all([S.snapshot(), S.sales()]).then(function (r) {
            snap = r[0] || null; byId = {}; sold = {};
            if (snap) {
                snap.products.forEach(function (p) { byId[p.id] = p; });
                r[1].forEach(function (s) {
                    // a sale sent before the snapshot is already in its stock figures
                    if (s.business_id !== snap.user.business_id || s.shop.location_id !== snap.shop.location_id || (s.sent_at && s.sent_at < snap.at)) { return; }
                    s.lines.forEach(function (l) { sold[l.id] = (sold[l.id] || 0) + l.qty; });
                });
                cart = cart.filter(function (l) { return byId[l.p.id]; });
                cart.forEach(function (l) { l.p = byId[l.p.id]; });
                $('shop').textContent = snap.shop.name + (snap.user.name ? ' · ' + snap.user.name : '');
                $('fresh').textContent = text('prices_from', { time: new Date(snap.at).toLocaleString('en-GB', { hour12: false, day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }) });
            }
            drawProducts(); drawSales(r[1]);
        });
    }

    function send(retry) {
        $('send').disabled = true; $('send').textContent = text('sending');
        return S.send(retry).then(function (r) {
            online = r.online; reason = r.reason;
            $('net').textContent = text(online ? 'online' : 'offline'); $('net').className = 'chip' + (online ? ' good' : ' wait');
            $('back').hidden = !online;
            $('send').disabled = false; $('send').textContent = text('send_now');
            // new prices only between customers, never under a cart in progress
            if (online && !reason && (r.sent || !snap || Date.now() - snap.at > 600000) && !cart.length) { return S.refresh().catch(function () {}).then(reload); }
            return S.sales().then(drawSales);
        });
    }

    $('search').addEventListener('input', drawProducts);
    // barcode scanners type the code and press Enter
    $('search').addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || !snap) { return; }
        e.preventDefault();
        var code = this.value.trim().toLowerCase(); if (!code) { return; }
        var hit = snap.products.find(function (p) { return String(p.sku).toLowerCase() === code; });
        var shown = $('products').querySelectorAll('.tile');
        if (!hit && shown.length === 1) { hit = byId[shown[0].dataset.id]; }
        if (!hit) { toast(text('no_products'), true); return; }
        this.value = ''; add(hit, 1); drawProducts();
    });
    $('cash').addEventListener('input', function () { cashTouched = true; drawTotals(); });
    $('clear').addEventListener('click', function () { cart = []; cashTouched = false; drawCart(); });
    $('save').addEventListener('click', function () { save(false); });
    $('save_print').addEventListener('click', function () { save(true); });
    $('queue').addEventListener('click', function () { $('panel').showModal(); });
    $('panel_close').addEventListener('click', function () { $('panel').close(); });
    $('send').addEventListener('click', function () { send(true); });
    window.addEventListener('online', function () { send(); });
    window.addEventListener('offline', function () { send(); });
    S.onChange(function () { if (!busy) { S.sales().then(drawSales); } });
    setInterval(function () { send(); }, 60000);

    reload().then(function () {
        // cart handed over by the normal POS, or left by a page reload
        try {
            var saved = JSON.parse(localStorage.getItem('pos-offline-handover') || sessionStorage.getItem('pos-offline-cart') || '[]');
            localStorage.removeItem('pos-offline-handover');
            if (snap) { saved.forEach(function (x) { if (byId[x[0]]) { setQty(byId[x[0]], x[1]); } }); }
        } catch (e) {}
        drawCart();
        S.persist();
        send().then(function () { if (online && !reason) { S.warm().catch(function () {}); } });
    });
})();
