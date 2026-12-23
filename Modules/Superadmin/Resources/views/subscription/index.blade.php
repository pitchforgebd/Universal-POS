@extends('layouts.app')
@section('title', __('superadmin::saas.my_subscription'))
@php use Modules\Superadmin\Utils\FeeUtil; @endphp
@section('content')
<div class="sc-page">
    @include('superadmin::layouts.partials.currency')
    <header class="sc-head"><div><h1>@lang('superadmin::saas.my_subscription')</h1><p>@lang('superadmin::saas.my_sub_sub')</p></div></header>

    <div class="sc-cols">
        <section class="sc-panel">
            <div class="sc-panel-head"><h2>@lang('superadmin::saas.current_plan')</h2>@if ($active)<span class="sc-chip sc-chip--active">{{ $active->package_details['name'] }}</span>@if ($active->is_trial) <span class="sc-chip">@lang('superadmin::saas.free_trial')</span>@endif @endif</div>
            <div class="sc-panel-body">
                @if ($active)
                    @php
                        $total = max(1, $active->start_date->diffInDays($active->end_date));
                        $used = min(100, round($active->start_date->diffInDays(today()) / $total * 100));
                        $left = today()->diffInDays($active->end_date, false);
                    @endphp
                    <dl class="sc-slip"><div><dt>@lang('superadmin::saas.period')</dt><dd>{{ FeeUtil::date($active->start_date) }} - {{ FeeUtil::date($active->end_date) }}</dd></div></dl>
                    <div class="sc-meter {{ $left <= 30 ? 'is-warn' : '' }}"><i style="width: {{ $used }}%"></i></div>
                    <span class="sc-sub">@include('superadmin::business.partials.days', ['days' => $left])@if ($left < 0) · @lang('superadmin::saas.sells_until', ['date' => FeeUtil::date($active->end_date->copy()->addDays(\Modules\Superadmin\Entities\Subscription::grace_days()))])@endif</span>
                    <dl class="sc-slip" style="margin-top:8px">
                        <div class="sc-total"><dt>@lang('superadmin::saas.fee')</dt><dd class="sc-num">{{ FeeUtil::money($active->package_price) }}</dd></div>
                    </dl>
                @else
                    <p class="sc-neg" style="margin:0">@lang('superadmin::lang.no_active_subscription')</p>
                @endif
                <dl class="sc-slip">
                    <div><dt>@lang('superadmin::saas.due')</dt><dd class="sc-num {{ $due > 0 ? 'sc-neg' : '' }}">{{ $due > 0 ? FeeUtil::money($due) : __('superadmin::saas.nothing_due') }}</dd></div>
                </dl>
                @if ($installments->isNotEmpty())<div class="sc-parts sc-parts--in">@include('superadmin::fees.installments_table')</div>@endif
                @foreach ($nexts as $next)
                    <p class="sc-help">@lang('superadmin::saas.next_plan', ['package' => $next->package_details['name'], 'date' => FeeUtil::date($next->start_date)])
                        <a href="{{ route('force-active', $next->id) }}" class="sc-link force_activate_now">@lang('superadmin::lang.force_activate_now')</a></p>
                @endforeach
                @foreach ($waiting as $w)
                    <p class="sc-help">@lang('superadmin::saas.waiting_note', ['package' => $w->package_details['name']])</p>
                @endforeach
            </div>
        </section>
        <section class="sc-panel">
            <div class="sc-panel-head"><h2>@lang('superadmin::saas.how_to_pay')</h2></div>
            <div class="sc-panel-body">
                @if ($pay_to !== '')
                    <p class="sc-pay-to">{{ $pay_to }}</p>
                    <p class="sc-help">@lang('superadmin::saas.how_to_pay_after')</p>
                @else
                    <p class="sc-pay-to">@lang('superadmin::saas.how_to_pay_missing')</p>
                @endif
                @if ($support_phone)
                    <a class="sc-btn" style="margin-top:12px" href="tel:{{ preg_replace('/[^0-9+]/', '', $support_phone) }}">@include('superadmin::layouts.partials.icon', ['name' => 'phone']) @lang('superadmin::saas.call_support', ['phone' => $support_phone])</a>
                @endif
            </div>
        </section>
    </div>

    <section class="sc-panel">
        <div class="sc-panel-head"><h2>@lang('superadmin::saas.my_payments')</h2></div>
        @if ($payments->isEmpty())
            <p class="sc-empty">@lang('superadmin::saas.no_my_payments')</p>
        @else
            <div class="sc-panel-body--table"><table class="sc-table">
                <thead><tr><th>@lang('superadmin::saas.date')</th><th>@lang('superadmin::saas.method')</th><th>@lang('superadmin::saas.reference')</th><th class="sc-r">@lang('superadmin::saas.amount')</th></tr></thead>
                <tbody>@foreach ($payments as $p)<tr><td>{{ FeeUtil::date($p->paid_on) }}</td><td>{{ FeeUtil::methodLabel($p->method) }}</td><td>{{ $p->reference }}</td><td class="sc-r sc-num">{{ FeeUtil::money($p->amount) }}</td></tr>@endforeach</tbody>
            </table></div>
        @endif
    </section>

    @if ($packages->isNotEmpty())
        <section class="sc-stack">
            <div class="sc-head"><h1 style="font-size:18px;line-height:26px">@lang('superadmin::saas.choose_plan')</h1></div>
            <div class="sc-plans">
                @foreach ($packages as $package)
                    @include('superadmin::packages.card', ['mode' => 'subscriber'])
                @endforeach
            </div>
        </section>
    @endif

    <section class="sc-panel">
        <div class="sc-panel-head"><h2>@lang('superadmin::saas.subscription_history')</h2></div>
        <div class="sc-panel-body"><div class="table-responsive">
            <table class="table" id="all_subscriptions_table" style="width:100%">
                <thead><tr>
                    <th>@lang('superadmin::saas.package')</th><th>@lang('superadmin::saas.start_date')</th><th>@lang('superadmin::saas.end_date')</th>
                    <th>@lang('superadmin::saas.fee')</th><th>@lang('superadmin::saas.method')</th><th>@lang('superadmin::saas.status')</th><th>@lang('messages.action')</th>
                </tr></thead>
            </table>
        </div></div>
    </section>
</div>
@endsection
@section('javascript')
<script>
$(function () {
    $('#all_subscriptions_table').DataTable({
        processing: true, serverSide: true, fixedHeader: false, aaSorting: [[1, 'desc']],
        ajax: @json(action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'allSubscriptions'])),
        columns: [
            { data: 'package_name', name: 'P.name' }, { data: 'start_date', name: 'start_date' }, { data: 'end_date', name: 'end_date' },
            { data: 'package_price', name: 'package_price' }, { data: 'paid_via', name: 'paid_via' }, { data: 'status', name: 'status' },
            { data: 'action', name: 'action', searchable: false, orderable: false }
        ],
        fnDrawCallback: function () { __currency_convert_recursively($('#all_subscriptions_table'), true); }
    });
    $(document).on('click', '.force_activate_now', function (e) {
        e.preventDefault();
        var href = $(this).attr('href');
        swal({ title: LANG.sure, text: @json(__('superadmin::saas.force_confirm')), icon: 'warning', buttons: true, dangerMode: true }).then(function (yes) {
            if (!yes) { return; }
            $.getJSON(href, function (r) { if (r.success == true) { toastr.success(r.msg); location.reload(); } else { toastr.error(r.msg); } });
        });
    });
});
</script>
@endsection
