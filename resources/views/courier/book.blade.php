@php
    $courierUtil = app(\App\Utils\CourierUtil::class);
    // a delivered parcel closes the sale for booking
    $latest = $bookings->first();
    $delivered = ! empty($latest) && $courierUtil->statusState($latest->status) === 'delivered';
@endphp
<div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\App\Http\Controllers\CourierController::class, 'store'], [$transaction->id]), 'method' => 'post', 'id' => 'courier_book_form']) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('courier.book_courier') — {{ $transaction->invoice_no }}</h4>
        </div>
        <div class="modal-body">

            @if($bookings->count())
                <table class="table table-condensed" style="margin-bottom:16px;">
                    <thead>
                        <tr>
                            <th>@lang('courier.courier')</th>
                            <th>@lang('courier.tracking_code')</th>
                            <th>@lang('courier.cod')</th>
                            <th>@lang('sale.status')</th>
                            <th>@lang('courier.booked_on')</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bookings as $b)
                            <tr>
                                <td>{{ \App\Utils\CourierUtil::COURIERS[$b->courier] ?? $b->courier }}</td>
                                <td><code>{{ $b->tracking_code ?: $b->consignment_id }}</code></td>
                                <td>@format_currency($b->cod_amount)</td>
                                <td>{{ $courierUtil->statusLabel($b->status) }}@if($b->settlement_id) · @lang('courier.paid_out')@endif
                                    @if($b->status_checked_at)<br><small class="text-muted">{{ @format_datetime($b->status_checked_at) }}</small>@endif
                                </td>
                                <td>{{ @format_datetime($b->created_at) }}</td>
                                <td class="text-right">
                                    @if(! $b->is_final)
                                        <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-xs courier-refresh" data-id="{{ $b->id }}">@lang('courier.check_status')</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if($delivered)
                <div class="alert alert-success" style="margin:0;">@lang('courier.already_delivered')</div>
            @elseif(empty($couriers))
                <div class="alert alert-warning" style="margin:0;">
                    @lang('courier.none_enabled')
                    @can('business_settings.access')
                        <a href="{{ action([\App\Http\Controllers\CourierController::class, 'settings']) }}">@lang('courier.open_settings')</a>
                    @endcan
                </div>
            @else
                @if($bookings->where('is_final', false)->count())
                    <p class="text-muted">@lang('courier.already_booked_note')</p>
                @endif
                <div class="row">
                    <div class="col-sm-4">
                        <div class="form-group">
                            {!! Form::label('courier', __('courier.courier') . ':*') !!}
                            {!! Form::select('courier', $couriers, array_key_first($couriers), ['class' => 'form-control', 'id' => 'courier_select', 'required']) !!}
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            {!! Form::label('recipient_name', __('courier.recipient_name') . ':*') !!}
                            {!! Form::text('recipient_name', $defaults['recipient_name'], ['class' => 'form-control', 'required', 'minlength' => 3, 'maxlength' => 64]) !!}
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            {!! Form::label('recipient_phone', __('courier.recipient_phone') . ':*') !!}
                            {!! Form::text('recipient_phone', $defaults['recipient_phone'], ['class' => 'form-control', 'required', 'placeholder' => '01XXXXXXXXX']) !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('recipient_address', __('courier.recipient_address') . ':*') !!}
                            {!! Form::textarea('recipient_address', $defaults['recipient_address'], ['class' => 'form-control', 'rows' => 2, 'required', 'minlength' => 10, 'maxlength' => 220, 'placeholder' => __('courier.address_placeholder')]) !!}
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            {!! Form::label('cod_amount', __('courier.cod_amount') . ':*') !!}
                            {!! Form::number('cod_amount', $defaults['cod_amount'], ['class' => 'form-control', 'required', 'min' => 0, 'step' => '0.01']) !!}
                            <p class="help-block">@lang('courier.cod_help')</p>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            {!! Form::label('weight', __('courier.weight_kg') . ':') !!}
                            {!! Form::number('weight', '0.5', ['class' => 'form-control', 'min' => '0.1', 'step' => '0.1', 'id' => 'courier_weight']) !!}
                        </div>
                    </div>
                    <div class="col-sm-4 courier-only" data-courier="pathao">
                        <div class="form-group">
                            {!! Form::label('delivery_type', __('courier.delivery_type') . ':') !!}
                            {!! Form::select('delivery_type', ['48' => __('courier.normal_delivery'), '12' => __('courier.on_demand_delivery')], $settings['pathao']['delivery_type'] ?? '48', ['class' => 'form-control']) !!}
                        </div>
                    </div>
                    <div class="col-sm-8 courier-only" data-courier="redx">
                        <div class="form-group">
                            {!! Form::label('delivery_area_id', __('courier.delivery_area') . ':*') !!}
                            <select name="delivery_area_id" id="redx_area" class="form-control" style="width:100%;">
                                <option value="">@lang('courier.loading_areas')</option>
                            </select>
                            <input type="hidden" name="delivery_area" id="redx_area_name">
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('item_description', __('courier.item_description') . ':') !!}
                            {!! Form::text('item_description', $defaults['item_description'], ['class' => 'form-control', 'maxlength' => 250]) !!}
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            {!! Form::label('note', __('courier.note_for_rider') . ':') !!}
                            {!! Form::text('note', null, ['class' => 'form-control', 'maxlength' => 250, 'placeholder' => __('courier.note_placeholder')]) !!}
                        </div>
                    </div>
                    {!! Form::hidden('parcel_value', $defaults['parcel_value']) !!}
                    {!! Form::hidden('item_quantity', $defaults['item_quantity']) !!}
                </div>
            @endif
        </div>
        <div class="modal-footer">
            <button type="button" class="tw-dw-btn tw-dw-btn-neutral tw-text-white" data-dismiss="modal">@lang('messages.close')</button>
            @if(! empty($couriers) && ! $delivered)
                <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white" id="courier_book_btn">@lang('courier.book_now')</button>
            @endif
        </div>
        {!! Form::close() !!}
    </div>
</div>

<script type="text/javascript">
(function () {
    var weights = @json(['pathao' => $settings['pathao']['default_weight'] ?? '0.5', 'redx' => $settings['redx']['default_weight'] ?? '0.5', 'steadfast' => '0.5']);
    var areasLoaded = false;

    function loadRedxAreas() {
        if (areasLoaded) { return; }
        areasLoaded = true;
        $.getJSON('/courier/redx-areas', function (r) {
            var sel = $('#redx_area').empty();
            if (!r.success || !r.areas.length) {
                sel.append($('<option>').val('').text(r.msg || @json(__('courier.no_areas'))));
                areasLoaded = false;
                return;
            }
            sel.append($('<option>').val('').text(@json(__('courier.select_area'))));
            $.each(r.areas, function (i, a) {
                sel.append($('<option>').val(a.id).text(a.label).attr('data-name', a.name));
            });
            if ($.fn.select2) { sel.select2({ dropdownParent: $('#courier_book_form').closest('.modal') }); }
        });
    }

    function switchCourier() {
        var c = $('#courier_select').val();
        $('.courier-only').each(function () {
            var on = $(this).data('courier') === c;
            $(this).toggle(on).find('select,input').prop('disabled', !on);
        });
        if (weights[c]) { $('#courier_weight').val(weights[c]); }
        if (c === 'redx') { loadRedxAreas(); }
    }

    $('#courier_select').on('change', switchCourier);
    switchCourier();

    $('#redx_area').on('change', function () {
        $('#redx_area_name').val($(this).find('option:selected').data('name') || '');
    });

    $('#courier_book_form').on('submit', function (e) {
        e.preventDefault();
        var form = $(this), btn = $('#courier_book_btn');
        btn.prop('disabled', true);
        $.ajax({
            method: 'POST', url: form.attr('action'), data: form.serialize(), dataType: 'json',
            success: function (r) {
                if (r.success) {
                    toastr.success(r.msg);
                    form.closest('.modal').modal('hide');
                    $('.dataTable').each(function () { if ($.fn.dataTable.isDataTable(this)) { $(this).DataTable().ajax.reload(null, false); } });
                } else {
                    toastr.error(r.msg);
                }
            },
            error: function (x) {
                var msg = @json(__('messages.something_went_wrong'));
                if (x.responseJSON && x.responseJSON.errors) {
                    msg = $.map(x.responseJSON.errors, function (v) { return v.join(' '); }).join(' ');
                }
                toastr.error(msg);
            },
            complete: function () { btn.prop('disabled', false); }
        });
    });

    $('.courier-refresh').on('click', function () {
        var btn = $(this);
        btn.prop('disabled', true);
        $.ajax({
            method: 'POST', url: '/courier/refresh/' + btn.data('id'), dataType: 'json',
            success: function (r) {
                if (r.success) {
                    toastr.success(r.msg);
                    $('.dataTable').each(function () { if ($.fn.dataTable.isDataTable(this)) { $(this).DataTable().ajax.reload(null, false); } });
                    form_reload_modal(btn);
                } else { toastr.error(r.msg); }
            },
            complete: function () { btn.prop('disabled', false); }
        });
    });

    // reopen the same modal so the status table shows the new values
    function form_reload_modal(btn) {
        var modal = btn.closest('.modal');
        $.get(@json(action([\App\Http\Controllers\CourierController::class, 'create'], [$transaction->id])), function (html) { modal.html(html); });
    }
})();
</script>
