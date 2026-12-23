@extends('layouts.app')
@section('title', __('challan.challans'))

@section('content')
<section class="content-header no-print">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('challan.challans')</h1>
    <p class="text-muted" style="margin:4px 0 0;">@lang('challan.challans_help')</p>
</section>

<section class="content no-print">
    @component('components.widget', ['title' => __('challan.new_challan')])
        <div class="row"><div class="col-md-6">
            <label for="challan_sale" class="sr-only">@lang('challan.pick_sale')</label>
            <select id="challan_sale" class="form-control" style="width:100%;"></select>
        </div></div>
    @endcomponent

    @component('components.filters', ['title' => __('report.filters')])
        <div class="col-md-3"><div class="form-group">
            {!! Form::label('challan_location', __('purchase.business_location') . ':') !!}
            {!! Form::select('challan_location', $locations, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all')]) !!}
        </div></div>
        <div class="col-md-3"><div class="form-group">
            {!! Form::label('challan_status', __('sale.status') . ':') !!}
            {!! Form::select('challan_status', ['pending' => __('challan.pending'), 'delivered' => __('challan.delivered')], null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all')]) !!}
        </div></div>
        <div class="col-md-3"><div class="form-group">
            {!! Form::label('challan_range', __('report.date_range') . ':') !!}
            {!! Form::text('challan_range', null, ['class' => 'form-control', 'readonly', 'placeholder' => __('lang_v1.select_a_date_range')]) !!}
        </div></div>
    @endcomponent

    @component('components.widget')
        {{-- tall enough for the action menu when there are only a few rows --}}
        <div class="table-responsive" style="min-height:380px;">
            <table class="table table-bordered table-striped" id="challan_table" style="width:100%;">
                <thead><tr>
                    <th>@lang('messages.action')</th>
                    <th>@lang('challan.challan_date')</th>
                    <th>@lang('challan.challan_no')</th>
                    <th>@lang('sale.invoice_no')</th>
                    <th>@lang('contact.customer')</th>
                    <th>@lang('challan.receiver')</th>
                    <th>@lang('challan.vehicle')</th>
                    <th>@lang('sale.location')</th>
                    <th>@lang('sale.status')</th>
                </tr></thead>
            </table>
        </div>
    @endcomponent
</section>
@endsection

@section('javascript')
<script type="text/javascript">
$(document).ready(function () {
    var range = null;
    var table = $('#challan_table').DataTable({
        processing: true, serverSide: true, fixedHeader: false, aaSorting: [[1, 'desc'], [2, 'desc']],
        ajax: {
            url: '{{ action([\App\Http\Controllers\ChallanController::class, 'index']) }}',
            data: function (d) {
                d.location_id = $('#challan_location').val();
                d.status = $('#challan_status').val();
                if (range) { d.start_date = range[0]; d.end_date = range[1]; }
            }
        },
        columns: [
            { data: 'action', name: 'action', orderable: false, searchable: false },
            { data: 'challan_date', name: 'challans.challan_date', searchable: false },
            { data: 'challan_no', name: 'challans.challan_no' },
            { data: 'invoice_no', name: 'transactions.invoice_no' },
            { data: 'customer_name', name: 'customer_name', orderable: false },
            { data: 'delivery_address', name: 'delivery_address', orderable: false },
            { data: 'vehicle_no', name: 'challans.vehicle_no' },
            { data: 'location_name', name: 'bl.name' },
            { data: 'delivered_at', name: 'challans.delivered_at', searchable: false }
        ]
    });

    $('#challan_location, #challan_status').on('change', function () { table.ajax.reload(); });
    $('#challan_range').daterangepicker(dateRangeSettings, function (start, end) {
        $('#challan_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
        range = [start.format('YYYY-MM-DD'), end.format('YYYY-MM-DD')];
        table.ajax.reload();
    }).on('cancel.daterangepicker', function () { $(this).val(''); range = null; table.ajax.reload(); }).val('');

    $('#challan_sale').select2({
        placeholder: @json(__('challan.pick_sale')),
        ajax: { url: '{{ action([\App\Http\Controllers\ChallanController::class, 'searchSales']) }}', dataType: 'json', delay: 250,
            data: function (p) { return { q: p.term }; } }
    }).on('select2:select', function (e) {
        var id = e.params.data.id;
        $(this).val(null).empty().trigger('change');
        $.get('{{ url('challans/sale') }}/' + id, function (html) { $('.view_modal').html(html).modal('show'); });
    });

    $(document).on('click', '.challan-delivered', function (e) {
        e.preventDefault();
        $.post($(this).data('href'), function (r) { toastr.success(r.msg); table.ajax.reload(null, false); })
            .fail(function () { toastr.error(LANG.something_went_wrong); });
    });

    $(document).on('click', '.challan-delete', function (e) {
        e.preventDefault();
        var href = $(this).data('href');
        swal({ title: LANG.sure, text: @json(__('challan.delete_confirm')), icon: 'warning', buttons: true, dangerMode: true }).then(function (ok) {
            if (!ok) { return; }
            $.ajax({ method: 'DELETE', url: href, dataType: 'json',
                success: function (r) { toastr.success(r.msg); table.ajax.reload(null, false); },
                error: function () { toastr.error(LANG.something_went_wrong); } });
        });
    });
});
</script>
@endsection
