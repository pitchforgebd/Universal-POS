@extends('layouts.app')
@section('title', __('report.register_report'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">{{ __('report.register_report')}}</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.filters', ['title' => __('report.filters')])
              {!! Form::open(['url' => action([\App\Http\Controllers\ReportController::class, 'getStockReport']), 'method' => 'get', 'id' => 'register_report_filter_form' ]) !!}
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('register_user_id',  __('report.user') . ':') !!}
                        {!! Form::select('register_user_id', $users, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('report.all_users')]); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('register_status',  __('sale.status') . ':') !!}
                        {!! Form::select('register_status', ['open' => __('cash_register.open'), 'close' => __('cash_register.close')], null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('report.all')]); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('register_report_date_range', __('report.date_range') . ':') !!}
                        {!! Form::text('register_report_date_range', null , ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'register_report_date_range', 'readonly']); !!}
                    </div>
                </div>
                {!! Form::close() !!}
            @endcomponent
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary'])
                <table class="table table-bordered table-striped" id="register_report_table">
                    <thead>
                        <tr>
                            <th>@lang('report.open_time')</th>
                            <th>@lang('report.close_time')</th>
                            <th>@lang('sale.location')</th>
                            <th>@lang('report.user')</th>
                            <th>@lang('cash_register.total_card_slips')</th>
                            <th>@lang('cash_register.total_cheques')</th>
                            <th>@lang('cash_register.total_cash')</th>
                            <th>@lang('lang_v1.total_bank_transfer')</th>
                            <th>@lang('lang_v1.total_advance_payment')</th>
                            <th @if($payment_types['custom_pay_1'] === __('lang_v1.custom_payment', ['number' => 1])) class="bk-unused-pay" @endif>{{$payment_types['custom_pay_1']}}</th>
                            <th @if($payment_types['custom_pay_2'] === __('lang_v1.custom_payment', ['number' => 2])) class="bk-unused-pay" @endif>{{$payment_types['custom_pay_2']}}</th>
                            <th @if($payment_types['custom_pay_3'] === __('lang_v1.custom_payment', ['number' => 3])) class="bk-unused-pay" @endif>{{$payment_types['custom_pay_3']}}</th>
                            <th @if($payment_types['custom_pay_4'] === __('lang_v1.custom_payment', ['number' => 4])) class="bk-unused-pay" @endif>{{$payment_types['custom_pay_4']}}</th>
                            <th @if($payment_types['custom_pay_5'] === __('lang_v1.custom_payment', ['number' => 5])) class="bk-unused-pay" @endif>{{$payment_types['custom_pay_5']}}</th>
                            <th @if($payment_types['custom_pay_6'] === __('lang_v1.custom_payment', ['number' => 6])) class="bk-unused-pay" @endif>{{$payment_types['custom_pay_6']}}</th>
                            <th @if($payment_types['custom_pay_7'] === __('lang_v1.custom_payment', ['number' => 7])) class="bk-unused-pay" @endif>{{$payment_types['custom_pay_7']}}</th>
                            <th>@lang('cash_register.other_payments')</th>
                            <th>@lang('sale.total')</th>
                            <th class="not-export">@lang('messages.action')</th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr class="bg-gray font-17 text-center footer-total">
                            <td colspan="4"><strong>@lang('sale.total'):</strong></td>
                            <td class="footer_total_card_payment"></td>
                            <td class="footer_total_cheque_payment"></td>
                            <td class="footer_total_cash_payment"></td>
                            <td class="footer_total_bank_transfer_payment"></td>
                            <td class="footer_total_advance_payment"></td>'
                            <td class="footer_total_custom_pay_1"></td>
                            <td class="footer_total_custom_pay_2"></td>
                            <td class="footer_total_custom_pay_3"></td>
                            <td class="footer_total_custom_pay_4"></td>
                            <td class="footer_total_custom_pay_5"></td>
                            <td class="footer_total_custom_pay_6"></td>
                            <td class="footer_total_custom_pay_7"></td>
                            <td class="footer_total_other_payments"></td>
                            <td class="footer_total"></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            @endcomponent
        </div>
    </div>
</section>
<!-- /.content -->
<div class="modal fade view_register" tabindex="-1" role="dialog" 
    aria-labelledby="gridSystemModalLabel">
</div>

@endsection

@section('javascript')
    <script src="{{ asset('js/report.js?v=' . $asset_v) }}"></script>
    <script type="text/javascript">
        // hide custom payment columns nobody has named (they are always 0); re-checked on every
        // draw, so it works whatever the order the report script sets the table up in
        var bkHideUnusedPayColumns = function () {
            if (!$.fn.dataTable.isDataTable("#register_report_table")) { return; }
            var api = $("#register_report_table").DataTable();
            var unused = [];
            // read all positions first: hiding a column shifts the positions of the next ones
            $(api.table().header()).find("th.bk-unused-pay").each(function () {
                var i = api.column(this).index();
                if (i !== undefined && api.column(i).visible() && unused.indexOf(i) === -1) { unused.push(i); }
            });
            if (unused.length) {
                api.columns(unused).visible(false, false);
                api.columns.adjust();
            }
        };
        $(document).on("draw.dt init.dt", "#register_report_table", bkHideUnusedPayColumns);
        $(bkHideUnusedPayColumns);
    </script>
@endsection