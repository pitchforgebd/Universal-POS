@extends('layouts.app')
@section('title', __('superadmin::saas.reminders'))
@php
    use Modules\Superadmin\Utils\FeeUtil;
    $lines = implode("\n", array_map(fn ($k, $v) => $k . '=' . $v, array_keys($sms['params']), $sms['params']));
@endphp
@section('content')
<div class="sc-page">
    <header class="sc-head"><div><h1>@lang('superadmin::saas.reminders')</h1><p>@lang('superadmin::saas.reminders_sub')</p></div></header>
    @if ($errors->any())<p class="sc-error" role="alert">{{ $errors->first() }}</p>@endif
    <div class="sc-cols">
        <form method="post" action="{{ url('superadmin/reminders') }}" class="sc-stack sc-once" id="reminder_form" autocomplete="off">
            @csrf @method('put')
            <section class="sc-panel">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.when_plan_ends')</h2></div>
                <div class="sc-panel-body"><div class="sc-fields">
                    <div class="sc-field"><label for="alert_days">@lang('superadmin::saas.alert_days')</label><input id="alert_days" type="number" name="alert_days" class="form-control" value="{{ old('alert_days', $alert_days) }}" min="1" max="60" required inputmode="numeric"><p class="sc-help">@lang('superadmin::saas.alert_days_help')</p></div>
                    <div class="sc-field"><label for="grace_days">@lang('superadmin::saas.grace_days')</label><input id="grace_days" type="number" name="grace_days" class="form-control" value="{{ old('grace_days', $grace_days) }}" min="0" max="60" required inputmode="numeric"><p class="sc-help">@lang('superadmin::saas.grace_days_help')</p></div>
                </div></div>
            </section>
            <section class="sc-panel">
                <div class="sc-panel-head"><div><h2>@lang('superadmin::saas.sms_gateway')</h2><p>@lang('superadmin::saas.sms_gateway_help')</p></div><span class="sc-chip {{ $ready ? 'sc-chip--active' : '' }}">{{ $ready ? __('superadmin::saas.sms_is_ready') : __('superadmin::saas.sms_is_not_ready') }}</span></div>
                <div class="sc-panel-body">
                    <div class="sc-field"><span class="sc-label">@lang('superadmin::saas.fill_in_for')</span><div class="sc-actions">@foreach ($presets as $k => $p)<button type="button" class="sc-btn sc-btn--sm" data-preset="{{ $k }}">{{ $p['label'] }}</button>@endforeach</div></div>
                    <div class="sc-fields" style="margin-top:16px">
                        <div class="sc-field sc-field--full"><label for="url">@lang('superadmin::saas.sms_url')</label><input id="url" type="url" name="url" class="form-control" value="{{ old('url', $sms['url']) }}" placeholder="https://"></div>
                        <div class="sc-field"><label for="to_param">@lang('superadmin::saas.sms_to_param')</label><input id="to_param" name="to_param" class="form-control" value="{{ old('to_param', $sms['to_param']) }}"></div>
                        <div class="sc-field"><label for="msg_param">@lang('superadmin::saas.sms_msg_param')</label><input id="msg_param" name="msg_param" class="form-control" value="{{ old('msg_param', $sms['msg_param']) }}"></div>
                        <div class="sc-field"><label for="sms_method">@lang('superadmin::saas.sms_method')</label>{!! Form::select('method', ['post' => 'POST', 'get' => 'GET'], old('method', $sms['method']), ['class' => 'form-control', 'id' => 'sms_method']) !!}</div>
                        <div class="sc-field sc-field--full"><label for="params">@lang('superadmin::saas.sms_params')</label><textarea id="params" name="params" class="form-control sc-code" rows="4" spellcheck="false" placeholder="api_key=...">{{ old('params', $lines) }}</textarea><p class="sc-help">@lang('superadmin::saas.sms_params_help')</p></div>
                    </div>
                    <div class="sc-features" style="margin-top:16px"><label style="grid-column:1/-1"><input type="checkbox" name="auto" value="1" @if ($sms['auto']) checked @endif><span>@lang('superadmin::saas.sms_auto')<small>@lang('superadmin::saas.sms_auto_help')</small></span></label></div>
                </div>
            </section>
            <div><button class="sc-btn sc-btn--primary">@lang('superadmin::saas.save_changes')</button></div>
        </form>
        <div class="sc-stack">
            <section class="sc-panel">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.sms_test')</h2></div>
                <form method="post" action="{{ url('superadmin/reminders/test') }}" class="sc-panel-body sc-once" id="sms_test">@csrf
                    <div class="sc-field"><label for="mobile">@lang('superadmin::saas.your_mobile')</label><div class="sc-with-btn"><input id="mobile" name="mobile" class="form-control" placeholder="01XXXXXXXXX" required inputmode="tel" @if (! $ready) disabled @endif><button class="sc-btn" @if (! $ready) disabled @endif>@lang('superadmin::saas.send')</button></div><p class="sc-help">{{ $ready ? __('superadmin::saas.sms_test_help') : __('superadmin::saas.sms_not_ready') }}</p></div>
                </form>
            </section>
            <section class="sc-panel">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.sms_log')</h2></div>
                @if ($log->isEmpty())
                    <p class="sc-empty">@lang('superadmin::saas.no_sms')</p>
                @else
                    <ul class="sc-list">@foreach ($log as $l)
                        <li><div><span class="sc-shop">{{ optional($l->business)->name ?: __('superadmin::saas.sms_test') }}</span><span class="sc-sub">{{ $l->mobile }} · {{ FeeUtil::date($l->created_at) }}, {{ $l->created_at->format('g:i A') }}</span>@if (! $l->ok)<span class="sc-sub sc-neg sc-wrap">{{ \Illuminate\Support\Str::limit($l->answer, 160) }}</span>@endif</div><span class="sc-chip sc-chip--{{ $l->ok ? 'active' : 'expired' }}">{{ $l->ok ? __('superadmin::saas.sms_ok') : __('superadmin::saas.sms_not_ok') }}</span></li>
                    @endforeach</ul>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
@section('javascript')
<script>
$(function () {
    var presets = @json($presets);
    $('[data-preset]').on('click', function () {
        var p = presets[$(this).data('preset')], old = {};
        // keep a key that is already typed
        $('#params').val().split('\n').forEach(function (l) { var i = l.indexOf('='); if (i > 0) { old[l.slice(0, i).trim()] = l.slice(i + 1).trim(); } });
        $('#url').val(p.url); $('#to_param').val(p.to_param); $('#msg_param').val(p.msg_param); $('#sms_method').val(p.method);
        $('#params').val(Object.keys(p.params).map(function (k) { return k + '=' + (old[k] || p.params[k]); }).join('\n')).trigger('focus');
    });
});
</script>
@endsection
