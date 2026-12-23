@extends('layouts.app')
@section('title', __('superadmin::saas.fee_collection'))
@php use Modules\Superadmin\Utils\FeeUtil; @endphp
@section('content')
<div class="sc-page">
    <header class="sc-head"><div><h1>@lang('superadmin::saas.fee_collection')</h1><p>@lang('superadmin::saas.fees_sub')</p></div></header>
    <div class="bk-kpi-strip bk-kpi-strip--4 sc-fee-kpis">
        <div class="bk-kpi"><p class="bk-kpi-label"><span class="bk-dot bk-dot--neg"></span>@lang('superadmin::saas.fees_due')</p><p class="bk-kpi-value">{{ FeeUtil::money($summary['due']) }}</p></div>
        <div class="bk-kpi"><p class="bk-kpi-label">@lang('superadmin::saas.received_today')</p><p class="bk-kpi-value">{{ FeeUtil::money($collected_today) }}</p></div>
        <div class="bk-kpi"><p class="bk-kpi-label">@lang('superadmin::saas.received_month')</p><p class="bk-kpi-value">{{ FeeUtil::money($collected_month) }}</p></div>
        <div class="bk-kpi"><p class="bk-kpi-label">@lang('superadmin::saas.received_year')</p><p class="bk-kpi-value">{{ FeeUtil::money($collected_year) }}</p></div>
    </div>
    <section class="sc-panel" data-tabs>
        <div class="sc-tabs" role="tablist">
            <button type="button" class="sc-tab is-active" role="tab" aria-selected="true" data-tab="due">@lang('superadmin::saas.tab_due') <b class="{{ $due->count() ? 'is-alert' : '' }}">{{ $due->count() }}</b></button>
            <button type="button" class="sc-tab" role="tab" aria-selected="false" data-tab="ending">@lang('superadmin::saas.tab_ending') <b>{{ $ending->count() }}</b></button>
            <button type="button" class="sc-tab" role="tab" aria-selected="false" data-tab="ended">@lang('superadmin::saas.tab_ended') <b class="{{ $ended->count() ? 'is-alert' : '' }}">{{ $ended->count() }}</b></button>
            <button type="button" class="sc-tab" role="tab" aria-selected="false" data-tab="received">@lang('superadmin::saas.tab_received')</button>
        </div>
        <div data-pane="due" class="sc-panel-body--table">@include('superadmin::fees.rows', ['rows' => $due, 'empty' => __('superadmin::saas.no_due')])</div>
        <div data-pane="ending" class="sc-panel-body--table" hidden>@include('superadmin::fees.rows', ['rows' => $ending, 'empty' => __('superadmin::saas.no_ending')])</div>
        <div data-pane="ended" class="sc-panel-body--table" hidden>@include('superadmin::fees.rows', ['rows' => $ended, 'empty' => __('superadmin::saas.no_ended')])</div>
        <div data-pane="received" hidden>
            <div class="sc-panel-body"><div class="table-responsive">
                <table class="table" id="payments_table" style="width:100%">
                    <thead><tr><th>@lang('superadmin::saas.date')</th><th>@lang('superadmin::saas.shop')</th><th>@lang('superadmin::saas.amount')</th><th>@lang('superadmin::saas.method')</th><th>@lang('superadmin::saas.reference')</th><th>@lang('superadmin::saas.received_by')</th><th></th></tr></thead>
                </table>
            </div></div>
        </div>
    </section>
</div>
@endsection
@section('javascript')
<script>
$(function () {
    var table;
    $('[data-tabs]').on('sc:tab', function (e, tab) {
        history.replaceState(null, '', '#' + tab);
        if (tab !== 'received' || table) { return; }
        table = $('#payments_table').DataTable({
            processing: true, serverSide: true, fixedHeader: false, aaSorting: [[0, 'desc']],
            ajax: @json(url('superadmin/fees/payments')),
            columns: [
                { data: 'paid_on', name: 'paid_on', searchable: false },
                { data: 'business_name', name: 'business_name' },
                { data: 'amount', name: 'amount', searchable: false },
                { data: 'method', name: 'method' },
                { data: 'reference', name: 'reference' },
                { data: 'receiver_name', name: 'receiver_name' },
                { data: 'action', orderable: false, searchable: false }
            ]
        });
    });
    var h = location.hash.slice(1);
    if (['ending', 'ended', 'received'].indexOf(h) > -1) { $('.sc-tab[data-tab=' + h + ']').trigger('click'); }
});
</script>
@endsection
