<div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">{{ \App\Utils\CourierUtil::COURIERS[$settlement->courier] ?? $settlement->courier }} — {{ @format_date($settlement->settled_on) }}@if($settlement->reference) · {{ $settlement->reference }}@endif</h4>
        </div>
        <div class="modal-body">
            <div class="table-responsive">
                <table class="table table-condensed">
                    <thead><tr>
                        <th>@lang('sale.invoice_no')</th>
                        <th>@lang('contact.customer')</th>
                        <th>@lang('courier.tracking_code')</th>
                        <th class="text-right">@lang('courier.collected')</th>
                        <th class="text-right">@lang('courier.charge')</th>
                    </tr></thead>
                    <tbody>
                    @foreach($settlement->bookings as $b)
                        <tr>
                            <td>{{ $b->transaction->invoice_no ?? $b->merchant_order_id }}</td>
                            <td>{{ $b->transaction->contact->name ?? $b->recipient_name }}</td>
                            <td><code>{{ $b->tracking_code ?: $b->consignment_id }}</code></td>
                            <td class="text-right">@format_currency($b->collected_amount)</td>
                            <td class="text-right">@format_currency($b->settled_fee)</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        @if($settlement->other_charge > 0)
                            <tr><td colspan="4" class="text-right">@lang('courier.other_charge')</td><td class="text-right">@format_currency($settlement->other_charge)</td></tr>
                        @endif
                        <tr><th colspan="4" class="text-right">@lang('courier.net_payout')</th><th class="text-right">@format_currency($settlement->net_amount)</th></tr>
                    </tfoot>
                </table>
            </div>
            <p class="text-muted" style="margin:0;">@lang('courier.received_by'): {{ $payment_types[$settlement->method] ?? $settlement->method }}@if($settlement->note)<br>{{ $settlement->note }}@endif</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="tw-dw-btn tw-dw-btn-neutral tw-text-white" data-dismiss="modal">@lang('messages.close')</button>
        </div>
    </div>
</div>
