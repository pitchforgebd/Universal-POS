<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\App\Http\Controllers\ChallanController::class, 'save'], [$sale->id]), 'method' => 'post', 'id' => 'challan_form']) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('challan.challan') {{ $challan->challan_no }}</h4>
            <p class="text-muted" style="margin:4px 0 0;">@lang('sale.invoice_no'): {{ $sale->invoice_no }}@if(! $challan->exists) · @lang('challan.no_given_on_save')@endif</p>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-sm-6"><div class="form-group">
                    {!! Form::label('challan_date', __('challan.challan_date') . ':*') !!}
                    {!! Form::text('challan_date', \Carbon::parse($challan->challan_date)->format(session('business.date_format')), ['class' => 'form-control', 'id' => 'challan_date', 'required', 'readonly']) !!}
                </div></div>
                <div class="col-sm-6"><div class="form-group">
                    {!! Form::label('vehicle_no', __('challan.vehicle_no') . ':') !!}
                    {!! Form::text('vehicle_no', $challan->vehicle_no, ['class' => 'form-control', 'maxlength' => 60]) !!}
                </div></div>
                <div class="clearfix"></div>
                <div class="col-sm-6"><div class="form-group">
                    {!! Form::label('driver_name', __('challan.driver_name') . ':') !!}
                    {!! Form::text('driver_name', $challan->driver_name, ['class' => 'form-control', 'maxlength' => 100]) !!}
                </div></div>
                <div class="col-sm-6"><div class="form-group">
                    {!! Form::label('driver_phone', __('challan.driver_phone') . ':') !!}
                    {!! Form::text('driver_phone', $challan->driver_phone, ['class' => 'form-control', 'maxlength' => 40, 'inputmode' => 'tel']) !!}
                </div></div>
                <div class="clearfix"></div>
                <div class="col-sm-6"><div class="form-group">
                    {!! Form::label('receiver_name', __('challan.receiver_name') . ':') !!}
                    {!! Form::text('receiver_name', $challan->receiver_name, ['class' => 'form-control', 'maxlength' => 150]) !!}
                </div></div>
                <div class="col-sm-6"><div class="form-group">
                    {!! Form::label('receiver_phone', __('challan.receiver_phone') . ':') !!}
                    {!! Form::text('receiver_phone', $challan->receiver_phone, ['class' => 'form-control', 'maxlength' => 40, 'inputmode' => 'tel']) !!}
                </div></div>
                <div class="col-sm-12"><div class="form-group">
                    {!! Form::label('delivery_address', __('challan.delivery_address') . ':') !!}
                    {!! Form::textarea('delivery_address', $challan->delivery_address, ['class' => 'form-control', 'rows' => 2, 'maxlength' => 500]) !!}
                </div></div>
                <div class="col-sm-12"><div class="form-group">
                    {!! Form::label('challan_note', __('challan.note') . ':') !!}
                    {!! Form::text('note', $challan->note, ['class' => 'form-control', 'id' => 'challan_note', 'maxlength' => 500]) !!}
                </div></div>
                <div class="col-sm-12">
                    <label style="font-weight:normal;"><input type="checkbox" id="challan_two_copies"> @lang('challan.office_copy_too')</label>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="tw-dw-btn tw-dw-btn-neutral tw-text-white" data-dismiss="modal">@lang('messages.close')</button>
            <button type="submit" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-primary" data-print="0">@lang('messages.save')</button>
            <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white" data-print="1">@lang('challan.save_print')</button>
        </div>
        {!! Form::close() !!}
    </div>
</div>
<script type="text/javascript">
(function () {
    var form = $('#challan_form'), print = true;
    form.find('#challan_date').datepicker({ autoclose: true, format: datepicker_date_format });
    form.find('button[type=submit]').on('click', function () { print = $(this).data('print') == 1; });

    form.on('submit', function (e) {
        e.preventDefault();
        var buttons = form.find('button[type=submit]').prop('disabled', true);
        var copies = form.find('#challan_two_copies').is(':checked') ? '?copies=2' : '';
        $.ajax({
            method: 'POST', url: form.attr('action'), data: form.serialize(), dataType: 'json',
            success: function (r) {
                if (!r.success) { toastr.error(r.msg); return; }
                toastr.success(r.msg);
                form.closest('.modal').modal('hide');
                $('.dataTable').each(function () { if ($.fn.dataTable.isDataTable(this)) { $(this).DataTable().ajax.reload(null, false); } });
                if (print) {
                    // the app's own print link does the printing
                    $('<a class="print-invoice" style="display:none"></a>').data('href', r.print_url + copies).appendTo('body').trigger('click').remove();
                }
            },
            error: function (x) {
                var msg = LANG.something_went_wrong;
                if (x.responseJSON && x.responseJSON.errors) {
                    msg = $.map(x.responseJSON.errors, function (v) { return v.join(' '); }).join(' ');
                }
                toastr.error(msg);
            },
            complete: function () { buttons.prop('disabled', false); }
        });
    });
})();
</script>
