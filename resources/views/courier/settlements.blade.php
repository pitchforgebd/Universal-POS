@extends('layouts.app')
@section('title', __('courier.payouts'))

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('courier.payouts')</h1>
    <p class="text-muted" style="margin:4px 0 0;">@lang('courier.payouts_help')</p>
</section>

<section class="content">
    @component('components.widget', ['title' => __('courier.waiting')])
        @if(empty($summary))
            <p class="text-muted" style="margin:0;">@lang('courier.nothing_waiting')</p>
        @else
            <div class="table-responsive">
                <table class="table" id="courier_waiting">
                    <thead><tr>
                        <th>@lang('courier.courier')</th>
                        <th class="text-right">@lang('courier.delivered_parcels')</th>
                        <th class="text-right">@lang('courier.cod_to_receive')</th>
                        <th class="text-right">@lang('courier.returned_parcels')</th>
                        <th class="text-right">@lang('courier.moving_parcels')</th>
                        <th></th>
                    </tr></thead>
                    <tbody>
                    @foreach($summary as $courier => $s)
                        <tr>
                            <td>{{ \App\Utils\CourierUtil::COURIERS[$courier] ?? $courier }}</td>
                            <td class="text-right">{{ $s['delivered'] }}</td>
                            <td class="text-right"><strong>@format_currency($s['delivered_cod'])</strong></td>
                            <td class="text-right">{{ $s['cancelled'] }}</td>
                            <td class="text-right">{{ $s['moving'] }}</td>
                            <td class="text-right">
                                <a class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-sm" href="{{ action([\App\Http\Controllers\CourierSettlementController::class, 'create'], [$courier]) }}">@lang('courier.record_payout')</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endcomponent

    @component('components.widget', ['title' => __('courier.past_payouts')])
        @if($settlements->isEmpty())
            <p class="text-muted" style="margin:0;">@lang('courier.no_payouts')</p>
        @else
            <div class="table-responsive">
                <table class="table" id="courier_payouts">
                    <thead><tr>
                        <th>@lang('courier.payout_date')</th>
                        <th>@lang('courier.courier')</th>
                        <th>@lang('courier.payout_reference')</th>
                        <th>@lang('courier.received_by')</th>
                        <th class="text-right">@lang('courier.parcels')</th>
                        <th class="text-right">@lang('courier.collected')</th>
                        <th class="text-right">@lang('courier.charges')</th>
                        <th class="text-right">@lang('courier.net_payout')</th>
                        <th></th>
                    </tr></thead>
                    <tbody>
                    @foreach($settlements as $s)
                        <tr>
                            <td>{{ @format_date($s->settled_on) }}</td>
                            <td>{{ \App\Utils\CourierUtil::COURIERS[$s->courier] ?? $s->courier }}</td>
                            <td>{{ $s->reference }}</td>
                            <td>{{ $payment_types[$s->method] ?? $s->method }}</td>
                            <td class="text-right">{{ $s->bookings_count }}</td>
                            <td class="text-right">@format_currency($s->total_collected)</td>
                            <td class="text-right">@format_currency($s->total_fee + $s->other_charge)</td>
                            <td class="text-right"><strong>@format_currency($s->net_amount)</strong></td>
                            <td class="text-right" style="white-space:nowrap;">
                                <a href="#" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm btn-modal" data-container=".view_modal" data-href="{{ action([\App\Http\Controllers\CourierSettlementController::class, 'show'], [$s->id]) }}">@lang('messages.view')</a>
                                @if(auth()->user()->can('delete_sell_payment') && (empty($s->expense_ids) || auth()->user()->can('expense.delete')))
                                    <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-error tw-dw-btn-sm undo-payout" data-href="{{ action([\App\Http\Controllers\CourierSettlementController::class, 'destroy'], [$s->id]) }}">@lang('courier.undo_payout')</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $settlements->links() }}
        @endif
    @endcomponent
</section>
@endsection

@section('javascript')
<script type="text/javascript">
$(document).on('click', '.undo-payout', function () {
    var btn = $(this);
    swal({ title: LANG.sure, text: @json(__('courier.undo_confirm')), icon: 'warning', buttons: true, dangerMode: true }).then(function (ok) {
        if (!ok) { return; }
        btn.prop('disabled', true);
        $.ajax({
            method: 'DELETE', url: btn.data('href'), dataType: 'json',
            success: function (r) { toastr.success(r.msg); setTimeout(function () { location.reload(); }, 800); },
            error: function () { btn.prop('disabled', false); toastr.error(LANG.something_went_wrong); }
        });
    });
});
</script>
@endsection
