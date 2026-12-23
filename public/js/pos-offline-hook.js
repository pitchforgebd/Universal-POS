/* On the normal POS: keeps this device ready for offline selling, sends waiting sales, and offers
 * the offline screen when the connection drops. Texts and layout come from the page. */
(function ($) {
    'use strict';
    var S = window.PosOffline, bar = $('#pos_offline_bar');
    if (!S || !window.indexedDB || !bar.length) { return; }

    function openCount() {
        return S.sales().then(function (l) { return l.filter(function (s) { return s.state !== 'sent'; }).length; });
    }
    function draw() {
        return openCount().then(function (n) {
            $('#pos_offline_waiting').toggle(n > 0).find('span').text(bar.data('waiting').replace(':count', n));
        });
    }
    function lost(maybeSaved) {
        bar.find('.unsure').toggle(!!maybeSaved || bar.find('.unsure').is(':visible'));
        bar.show();
    }
    function send() { return S.send().then(function (r) { if (r.online) { bar.hide().find('.unsure').hide(); } draw(); return r; }); }

    window.addEventListener('offline', function () { lost(false); });
    window.addEventListener('online', send);
    // Wi-Fi can be up while the internet is down: a request without any answer shows it
    $(document).ajaxError(function (e, xhr, settings, error) {
        if (xhr.status !== 0 || error === 'abort' || error === 'canceled') { return; }
        var saving = String(settings.type).toUpperCase() === 'POST' && /\/pos$/.test(settings.url.split('?')[0]);
        S.send().then(function (r) { if (!r.online) { lost(saving); } });
    });
    $('#pos_offline_go').on('click', function () {
        var rows = [];
        $('#pos_table tbody tr.product_row').each(function () {
            var id = parseInt($(this).find('.row_variation_id').val(), 10), q = __read_number($(this).find('input.pos_quantity'));
            if (id && q) { rows.push([id, q]); }
        });
        try { localStorage.setItem('pos-offline-handover', JSON.stringify(rows)); } catch (e) {}
        window.onbeforeunload = null;
        window.location = '/pos/offline';
    });

    S.onChange(draw);
    setInterval(function () { openCount().then(function (n) { if (n || bar.is(':visible')) { send(); } }); }, 60000);
    setInterval(function () { S.refresh().catch(function () {}); }, 900000);
    // after the POS itself has loaded
    setTimeout(function () {
        send().then(function (r) {
            if (!r.online || r.reason === 'sign_in') { return; }
            S.refresh().catch(function () {});
            S.warm().catch(function () {});
        });
    }, 2000);
    if (!navigator.onLine) { lost(false); }
})(jQuery);
