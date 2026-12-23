@extends('layouts.app')
@section('title', __('superadmin::saas.all_subscribers'))
@section('content')
<div class="sc-page">
    <header class="sc-head">
        <div>
            <h1>@lang('superadmin::saas.all_subscribers')</h1>
            <p>@lang('superadmin::saas.registration_closed')</p>
        </div>
        <div class="sc-actions">
            @can('saas.add_shops')<a class="sc-btn sc-btn--primary" href="{{ url('superadmin/business/create') }}">@include('superadmin::layouts.partials.icon', ['name' => 'user-plus']) @lang('superadmin::saas.add_subscriber')</a>@endcan
        </div>
    </header>

    <section class="sc-panel">
        <div class="sc-tabs" role="group" aria-label="@lang('superadmin::saas.status')">
            @foreach (['' => ['all', 'total'], 'active' => ['status_active', 'active'], 'expiring' => ['status_expiring', 'expiring'], 'expired' => ['status_expired', 'expired'], 'none' => ['status_none', 'none'], 'trial' => ['on_trial', 'trial'], 'due' => ['fee_due', 'due_count'], 'inactive' => ['status_inactive', 'inactive']] as $key => [$label, $count])
                <button type="button" class="sc-tab js-status {{ (string) $status === (string) $key ? 'is-active' : '' }}" data-status="{{ $key }}">@lang('superadmin::saas.' . $label) <b class="{{ in_array($key, ['expired', 'none', 'due'], true) && $summary[$count] > 0 ? 'is-alert' : '' }}">{{ $summary[$count] }}</b></button>
            @endforeach
        </div>
        <div class="sc-filters">
            <label>@lang('superadmin::saas.package')
                {!! Form::select('package_id', $packages, null, ['id' => 'package_id', 'class' => 'form-control', 'placeholder' => __('superadmin::saas.all')]) !!}
            </label>
            <label>@lang('superadmin::saas.sales_filter')
                {!! Form::select('no_transaction_since', $quiet, null, ['id' => 'no_transaction_since', 'class' => 'form-control', 'placeholder' => __('superadmin::saas.all')]) !!}
            </label>
        </div>
        <div class="sc-panel-body">
            <div class="table-responsive">
                <table class="table" id="subscribers_table" style="width:100%">
                    <thead><tr>
                        <th>@lang('superadmin::saas.shop')</th>
                        <th>@lang('superadmin::saas.mobile')</th>
                        <th>@lang('superadmin::saas.package')</th>
                        <th>@lang('superadmin::saas.valid_until')</th>
                        <th>@lang('superadmin::saas.fee_due')</th>
                        <th>@lang('superadmin::saas.status')</th>
                        <th>@lang('superadmin::saas.added_on')</th>
                        <th></th>
                    </tr></thead>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection
@section('javascript')
<script>
$(function () {
    var status = @json((string) $status);
    var table = $('#subscribers_table').DataTable({
        processing: true, serverSide: true, fixedHeader: false, aaSorting: [[6, 'desc']],
        ajax: { url: @json(url('superadmin/business')), data: function (d) {
            d.status = status;
            d.package_id = $('#package_id').val();
            d.no_transaction_since = $('#no_transaction_since').val();
        } },
        columns: [
            { data: 'name', name: 'name' },
            { data: 'mobile', name: 'mobile' },
            { data: 'package_name', name: 'package_name' },
            { data: 'end_date', name: 'end_date', searchable: false },
            { data: 'due', name: 'due', searchable: false },
            { data: 'status', name: 'status', searchable: false },
            { data: 'created_at', name: 'created_at', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });
    $('.js-status').on('click', function () {
        $('.js-status').removeClass('is-active');
        $(this).addClass('is-active');
        status = String($(this).data('status'));
        table.ajax.reload();
    });
    $('#package_id, #no_transaction_since').on('change', function () { table.ajax.reload(); });
});
</script>
@endsection
