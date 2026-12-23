@extends('layouts.app')
@section('title', __('superadmin::saas.add_subscriber'))
@section('content')
<div class="sc-page">
    <header class="sc-head"><div><h1>@lang('superadmin::saas.add_subscriber')</h1><p>@lang('superadmin::saas.add_intro')</p></div></header>
    @if ($packages->isEmpty())
        <section class="sc-panel"><p class="sc-empty">@lang('superadmin::saas.no_packages_yet') <a class="sc-link" href="{{ url('superadmin/packages/create') }}">@lang('superadmin::saas.add_package')</a></p></section>
    @else
        <form method="post" action="{{ url('superadmin/business') }}" class="sc-form-cols sc-once" id="add_subscriber">
            @csrf
            <div class="sc-stack">
                @include('superadmin::business.partials.shop_fields')
                <section class="sc-panel">
                    <div class="sc-panel-head"><div><h2>@lang('superadmin::saas.step_plan')</h2><p>@lang('superadmin::saas.step_plan_help')</p></div></div>
                    <div class="sc-panel-body">@include('superadmin::business.partials.plan_fields', ['start' => today()->toDateString()])</div>
                </section>
            </div>
            <aside class="sc-panel sc-sticky">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.summary')</h2></div>
                <div class="sc-panel-body">
                    <dl class="sc-slip">
                        <div><dt>@lang('superadmin::saas.shop')</dt><dd class="js-sum-name"></dd></div>
                        <div><dt>@lang('superadmin::saas.username')</dt><dd class="js-sum-user"></dd></div>
                        <div><dt>@lang('superadmin::saas.package')</dt><dd class="js-sum-package"></dd></div>
                        <div><dt>@lang('superadmin::saas.valid_until')</dt><dd class="js-sum-until"></dd></div>
                        <div class="sc-total"><dt>@lang('superadmin::saas.fee')</dt><dd class="sc-num js-sum-fee"></dd></div>
                        <div><dt>@lang('superadmin::saas.amount_received')</dt><dd class="sc-num js-sum-got"></dd></div>
                        <div><dt>@lang('superadmin::saas.still_due')</dt><dd class="sc-num js-sum-due"></dd></div>
                    </dl>
                    <button type="submit" class="sc-btn sc-btn--primary sc-btn--block" style="margin-top:16px">@lang('superadmin::saas.create_subscriber')</button>
                </div>
            </aside>
        </form>
    @endif
</div>
@endsection
@section('javascript')
<script>
$(function () {
    scPlanForm('#add_subscriber .js-plan');
    var help = $('.js-username-help'), helpText = help.text(), touched = $('#username').val() !== '';
    function sum() { $('.js-sum-name').text($('#name').val()); $('.js-sum-user').text($('#username').val()); }
    function check() {
        var u = $('#username').val();
        help.removeClass('sc-pos sc-neg').text(helpText);
        if (u.length < 4) { return; }
        $.post(@json(url('business/register/check-username')), { _token: @json(csrf_token()), username: u }, function (r) {
            if ($('#username').val() !== u) { return; }
            var ok = String(r).trim() === 'true';
            help.addClass(ok ? 'sc-pos' : 'sc-neg').text(ok ? @json(__('superadmin::saas.username_free')) : @json(__('superadmin::saas.err_username_taken')));
        }, 'text');
    }
    // suggests a username from an English shop name until the field is edited by hand
    $('#name').on('input', function () {
        if (!touched) {
            $('#username').val(this.value.toLowerCase().replace(/[^a-z0-9]+/g, '').slice(0, 20));
        }
        sum();
    }).on('change', check);
    $('#username').on('input', function () { touched = true; sum(); }).on('change', check);
    $('.js-generate').on('click', function () {
        var c = 'abcdefghjkmnpqrstuvwxyz23456789', a = new Uint32Array(8);
        crypto.getRandomValues(a);
        $('#password').val(Array.from(a, function (n) { return c[n % c.length]; }).join(''));
    });
    sum();
});
</script>
@endsection
