@extends('layouts.app')
@section('title', __('courier.record_payout') . ' — ' . $courier_name)

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('courier.record_payout') — {{ $courier_name }}</h1>
</section>

<section class="content">
{!! Form::open(['url' => action([\App\Http\Controllers\CourierSettlementController::class, 'store'], [$courier]), 'method' => 'post', 'id' => 'payout_form']) !!}

@component('components.widget', ['title' => __('courier.parcels')])
    @if($bookings->isNotEmpty())
        <div class="form-group" style="max-width:640px;">
            <label for="find_codes">@lang('courier.find_parcels')</label>
            <textarea id="find_codes" class="form-control" rows="2"></textarea>
            <p class="help-block">@lang('courier.find_parcels_help')</p>
            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" id="find_btn">@lang('courier.tick_matching')</button>
            <span id="find_result" class="text-muted" role="status" style="margin-left:8px;"></span>
        </div>
        @if($truncated)
            <p class="text-muted">@lang('courier.settle_truncated', ['count' => $bookings->count()])</p>
        @endif
        <div class="table-responsive">
            <table class="table" id="payout_rows">
                <thead><tr>
                    <th style="width:36px;"><input type="checkbox" id="tick_all" aria-label="@lang('lang_v1.all')"></th>
                    <th>@lang('sale.invoice_no')</th>
                    <th>@lang('contact.customer')</th>
                    <th>@lang('courier.tracking_code')</th>
                    <th>@lang('sale.status')</th>
                    <th class="text-right">@lang('courier.cod')</th>
                    <th class="text-right">@lang('courier.due')</th>
                    <th style="min-width:120px;">@lang('courier.collected')</th>
                    <th style="min-width:120px;">@lang('courier.charge')</th>
                </tr></thead>
                <tbody>
                @foreach($bookings as $b)
                    @php $code = $b->tracking_code ?: $b->consignment_id; $on = $b->state === 'delivered'; @endphp
                    <tr data-codes="{{ mb_strtolower(implode(' ', array_filter([$b->tracking_code, $b->consignment_id, $b->merchant_order_id, $b->transaction->invoice_no]))) }}">
                        <td><input type="checkbox" class="row-tick" aria-label="{{ $b->transaction->invoice_no }}" @if($on) checked @endif></td>
                        <td>{{ $b->transaction->invoice_no }}</td>
                        <td>{{ $b->transaction->contact->name ?? $b->recipient_name }}</td>
                        <td><code>{{ $code }}</code></td>
                        <td>{{ $courierUtil->statusLabel($b->status) }}</td>
                        <td class="text-right">@format_currency($b->cod_amount)</td>
                        <td class="text-right">@if($b->due > 0) @format_currency($b->due) @else @lang('courier.settle_already_paid') @endif</td>
                        <td><input type="number" class="form-control row-collected" name="rows[{{ $b->id }}][collected]" aria-label="@lang('courier.collected') {{ $b->transaction->invoice_no }}" value="{{ round($b->suggested, 2) }}" min="0" max="{{ $b->due }}" step="0.01" required></td>
                        <td><input type="number" class="form-control row-fee" name="rows[{{ $b->id }}][fee]" aria-label="@lang('courier.charge') {{ $b->transaction->invoice_no }}" value="{{ $b->delivery_fee !== null ? round($b->delivery_fee, 2) : '' }}" min="0" step="0.01" placeholder="0"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-muted">@lang('courier.nothing_waiting')</p>
    @endif

    @if($show_all)
        <a href="{{ action([\App\Http\Controllers\CourierSettlementController::class, 'create'], [$courier]) }}">@lang('courier.hide_moving')</a>
    @elseif($hidden > 0)
        <a href="{{ action([\App\Http\Controllers\CourierSettlementController::class, 'create'], [$courier]) }}?all=1">@lang('courier.show_moving', ['count' => $hidden])</a>
    @endif
@endcomponent

@if($bookings->isNotEmpty())
@component('components.widget', ['title' => __('courier.record_payout')])
    <div class="row">
        <div class="col-sm-4"><div class="form-group">
            {!! Form::label('settled_on', __('courier.payout_date') . ':*') !!}
            {!! Form::text('settled_on', @format_date('now'), ['class' => 'form-control', 'required', 'readonly', 'id' => 'settled_on']) !!}
        </div></div>
        <div class="col-sm-4"><div class="form-group">
            {!! Form::label('reference', __('courier.payout_reference') . ':') !!}
            {!! Form::text('reference', null, ['class' => 'form-control', 'maxlength' => 100]) !!}
        </div></div>
        <div class="col-sm-4"><div class="form-group">
            {!! Form::label('method', __('courier.received_by') . ':*') !!}
            {!! Form::select('method', $payment_types, isset($payment_types['bank_transfer']) ? 'bank_transfer' : null, ['class' => 'form-control', 'required', 'id' => 'method']) !!}
        </div></div>
        @if(! empty($accounts))
            <div class="col-sm-4"><div class="form-group">
                {!! Form::label('account_id', __('lang_v1.payment_account') . ':') !!}
                {!! Form::select('account_id', $accounts, null, ['class' => 'form-control', 'id' => 'account_id']) !!}
            </div></div>
        @endif
        <div class="col-sm-4"><div class="form-group">
            {!! Form::label('other_charge', __('courier.other_charge') . ':') !!}
            {!! Form::number('other_charge', null, ['class' => 'form-control', 'min' => 0, 'step' => '0.01', 'placeholder' => '0', 'id' => 'other_charge']) !!}
            <p class="help-block">@lang('courier.other_charge_help')</p>
        </div></div>
        <div class="col-sm-4"><div class="form-group">
            {!! Form::label('note', __('lang_v1.payment_note') . ':') !!}
            {!! Form::text('note', null, ['class' => 'form-control', 'maxlength' => 500]) !!}
        </div></div>
    </div>
    <table class="table" style="max-width:420px;" aria-live="polite">
        <tr><td>@lang('courier.parcels')</td><td class="text-right" id="sum_count"></td></tr>
        <tr><td>@lang('courier.collected')</td><td class="text-right" id="sum_collected"></td></tr>
        <tr><td>@lang('courier.charges')</td><td class="text-right" id="sum_fee"></td></tr>
        <tr><th>@lang('courier.net_payout')<br><small class="text-muted" style="font-weight:400;">@lang('courier.net_payout_help')</small></th>
            <th class="text-right" id="sum_net" style="font-size:20px;"></th></tr>
    </table>
    <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white" id="payout_btn">@lang('courier.record_payout')</button>
    <a href="{{ action([\App\Http\Controllers\CourierSettlementController::class, 'index']) }}" class="tw-dw-btn tw-dw-btn-outline">@lang('messages.cancel')</a>
@endcomponent
@endif
{!! Form::close() !!}
</section>
@endsection

@section('javascript')
<script type="text/javascript">
$(function () {
    var rows = $('#payout_rows tbody tr');
    function num(el) { return parseFloat($(el).val()) || 0; }
    function money(v) { return __currency_trans_from_en(v, true); }

    // unticked rows are disabled, so they are not sent
    function update() {
        var n = 0, collected = 0, fee = num('#other_charge');
        rows.each(function () {
            var on = $(this).find('.row-tick').prop('checked');
            $(this).find('.row-collected,.row-fee').prop('disabled', !on);
            if (on) { n++; collected += num($(this).find('.row-collected')); fee += num($(this).find('.row-fee')); }
        });
        $('#sum_count').text(n);
        $('#sum_collected').text(money(collected));
        $('#sum_fee').text(money(fee));
        $('#sum_net').text(money(collected - fee));
        $('#tick_all').prop('checked', n > 0 && n === rows.length).prop('indeterminate', n > 0 && n < rows.length);
        $('#payout_btn').prop('disabled', n === 0);
    }
    $('#payout_form').on('input change', 'input', function () {
        if (this.id === 'tick_all') { rows.find('.row-tick').prop('checked', this.checked); }
        update();
    });
    $('#settled_on').datepicker({ autoclose: true, endDate: 'today' });

    $('#find_btn').on('click', function () {
        var wanted = $.unique($('#find_codes').val().toLowerCase().split(/[\s,;]+/).filter(Boolean).sort());
        if (!wanted.length) { return; }
        var found = {}, n = 0;
        rows.each(function () {
            var hit = false;
            $.each(String($(this).data('codes')).split(' '), function (i, c) { if (wanted.indexOf(c) !== -1) { hit = true; found[c] = 1; } });
            $(this).find('.row-tick').prop('checked', hit);
            if (hit) { n++; }
        });
        var missing = wanted.filter(function (c) { return !found[c]; });
        $('#find_result').text(@json(__('courier.matched')).replace(':count', n)
            + (missing.length ? ' ' + @json(__('courier.not_matched')).replace(':codes', missing.join(', ').toUpperCase()) : ''));
        update();
    });

    $('#payout_form').on('submit', function (e) {
        e.preventDefault();
        var form = $(this), btn = $('#payout_btn').prop('disabled', true);
        $.ajax({
            method: 'POST', url: form.attr('action'), data: form.serialize(), dataType: 'json',
            success: function (r) {
                if (r.success) { window.location = r.redirect; return; }
                toastr.error(r.msg); btn.prop('disabled', false);
            },
            error: function (x) {
                var msg = LANG.something_went_wrong;
                if (x.responseJSON && x.responseJSON.errors) { msg = $.map(x.responseJSON.errors, function (v) { return v.join(' '); }).join(' '); }
                toastr.error(msg); btn.prop('disabled', false);
            }
        });
    });
    update();
});
</script>
@endsection
