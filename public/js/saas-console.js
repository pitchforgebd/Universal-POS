/* SaaS console: confirm dialogs, tabs, copy, and the plan + fee form. */
(function ($) {
    'use strict';

    // <form data-confirm="..."> asks first
    $(document).on('submit', 'form[data-confirm]', function (e) {
        var form = this;
        if (form.dataset.ok) { return; }
        e.preventDefault();
        swal({ title: LANG.sure, text: form.dataset.confirm, icon: 'warning', buttons: true, dangerMode: true }).then(function (yes) {
            if (yes) { form.dataset.ok = '1'; form.submit(); }
        });
    });

    // no double entries from a double click
    $(document).on('submit', 'form.sc-once', function () {
        $(this).find('button[type=submit]').prop('disabled', true);
    });

    $(document).on('click', '[data-copy]', function () {
        var btn = $(this), text = $($(this).data('copy')).text().trim(), old = btn.find('span').text();
        var done = function () {
            btn.find('span').text(btn.data('done'));
            setTimeout(function () { btn.find('span').text(old); }, 1800);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
        } else { // http sites have no clipboard API
            var t = $('<textarea style="position:fixed;opacity:0">').val(text).appendTo(document.body);
            t[0].select();
            document.execCommand('copy');
            t.remove();
            done();
        }
    });

    $(document).on('click', '.sc-tab[data-tab]', function () {
        var box = $(this).closest('[data-tabs]');
        box.find('.sc-tab').removeClass('is-active').attr('aria-selected', 'false');
        $(this).addClass('is-active').attr('aria-selected', 'true');
        box.find('[data-pane]').attr('hidden', true).filter('[data-pane="' + $(this).data('tab') + '"]').removeAttr('hidden');
        box.trigger('sc:tab', $(this).data('tab'));
    });

    function iso(d) {
        return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
    }
    window.scMoney = function (n) {
        n = Math.round((parseFloat(n) || 0) * 100) / 100;
        return '৳ ' + n.toLocaleString('en-IN', { maximumFractionDigits: 2 });
    };

    // "3 x ৳ 4,000, first on 23 Jan 2027": the same split as FeeUtil::setInstallments()
    window.scParts = function (rest, n, first) {
        rest = Math.round((parseFloat(rest) || 0) * 100) / 100;
        n = parseInt(n, 10) || 0;
        if (rest <= 0 || n < 1 || !first) { return ''; }
        var each = Math.floor(rest / n), last = Math.round((rest - each * (n - 1)) * 100) / 100;
        var day = new Date(first + 'T00:00:00').toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
        return (each === last ? n + ' x ' + scMoney(each) : (n - 1) + ' x ' + scMoney(each) + ' + ' + scMoney(last)) + ', ' + day;
    };

    // plan + fee fields, used by "add subscriber" and "renew"
    window.scPlanForm = function (root) {
        var $r = $(root), f = function (n) { return $r.find('[name="' + n + '"]'); };
        function endFromPackage() {
            var o = f('package_id').find('option:selected'), s = f('start_date').val();
            if (!o.val() || !s) { return; }
            var d = new Date(s + 'T00:00:00'), n = parseInt(o.data('count'), 10) || 0, day = d.getDate();
            if (o.data('interval') === 'days') { d.setDate(day + n); }
            else {
                d.setMonth(d.getMonth() + (o.data('interval') === 'years' ? n * 12 : n));
                if (d.getDate() !== day) { d.setDate(0); } // 31 Jan + 1 month = last day of Feb
            }
            f('end_date').val(iso(d));
        }
        function endOfTrial() {
            var d = new Date(f('start_date').val() + 'T00:00:00');
            if (isNaN(d)) { return; }
            d.setDate(d.getDate() + parseInt($r.find('[name="trial_days"]:checked').val(), 10));
            f('end_date').val(iso(d));
        }
        function how() { return $r.find('[name="paid_how"]:checked').val(); }
        function setEnd() { if (how() === 'trial') { endOfTrial(); } else { endFromPackage(); } }
        function refresh() {
            var trial = how() === 'trial', inst = how() === 'inst';
            show(how());
            $r.find('.js-trial').attr('hidden', !trial);
            $r.find('.js-fee').toggle(!trial);
            $r.find('.js-inst').attr('hidden', !inst).find('input').prop('required', inst);
            $r.find('.js-got-label').attr('hidden', inst);
            $r.find('.js-now-label').attr('hidden', !inst);
        }
        function show(how) {
            var fee = how === 'trial' ? 0 : parseFloat(f('fee').val()) || 0;
            if (how === 'full') { f('received').val(fee || ''); }
            if (how === 'none' || how === 'trial') { f('received').val(''); }
            var got = Math.min(parseFloat(f('received').val()) || 0, fee), due = Math.round((fee - got) * 100) / 100;
            $r.find('.js-received').toggle(how === 'part' || how === 'inst');
            $r.find('.js-paid').toggle(how === 'full' || how === 'part' || (how === 'inst' && got > 0));
            $r.find('.js-due').toggle(due > 0 && how !== 'inst');
            f('payment_due_date').prop('required', due > 0 && how !== 'inst');
            $r.find('.js-inst-preview').text(how === 'inst' ? scParts(due, f('installments').val(), f('first_installment').val()) : '');
            $('.js-sum-fee').text(scMoney(fee));
            $('.js-sum-got').text(scMoney(got));
            $('.js-sum-due').text(scMoney(due)).toggleClass('sc-neg', due > 0);
            var e = f('end_date').val();
            $('.js-sum-until').text(e ? new Date(e + 'T00:00:00').toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '');
            $('.js-sum-package').text(f('package_id').find('option:selected').data('name') || '');
        }
        f('package_id').on('change', function () {
            f('fee').val(parseFloat($(this).find('option:selected').data('price')) || 0);
            setEnd();
            refresh();
        });
        f('start_date').on('change', function () { setEnd(); refresh(); });
        // changing to or from a trial changes how long it lasts
        var was = how();
        $r.on('change', '[name="paid_how"]', function () {
            if ((was === 'trial') !== (how() === 'trial')) { setEnd(); }
            if (was === 'full' && how() !== 'full') { f('received').val(''); }
            was = how();
        });
        $r.on('change', '[name="trial_days"]', endOfTrial);
        $r.on('change input', 'input', refresh);
        if (!f('end_date').val()) { endFromPackage(); }
        refresh();
    };
})(jQuery);
