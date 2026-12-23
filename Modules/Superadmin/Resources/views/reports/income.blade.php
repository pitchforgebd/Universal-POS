@extends('layouts.app')
@section('title', __('superadmin::saas.income_report'))
@php
    use Modules\Superadmin\Utils\FeeUtil;
    $max = max(array_column($r['months'], 'received')) ?: 1;
    $y = today()->year;
    $quick = [
        __('superadmin::saas.this_month') => [today()->startOfMonth()->toDateString(), today()->toDateString()],
        __('superadmin::saas.this_year') => ["$y-01-01", today()->toDateString()],
        __('superadmin::saas.last_year') => [($y - 1) . '-01-01', ($y - 1) . '-12-31'],
    ];
@endphp
@section('content')
<div class="sc-page">
    <header class="sc-head">
        <div><h1>@lang('superadmin::saas.income_report')</h1><p>{{ FeeUtil::date($from) }} - {{ FeeUtil::date($to) }}</p></div>
        <div class="sc-actions"><a class="sc-btn" href="{{ url('superadmin/reports/income/export?from=' . $from . '&to=' . $to) }}">@include('superadmin::layouts.partials.icon', ['name' => 'download']) @lang('superadmin::saas.download_excel')</a></div>
    </header>
    <form method="get" class="sc-filters sc-filters--bare">
        <label>@lang('superadmin::saas.from') <input type="date" name="from" class="form-control" value="{{ $from }}"></label>
        <label>@lang('superadmin::saas.to') <input type="date" name="to" class="form-control" value="{{ $to }}"></label>
        <button class="sc-btn">@lang('superadmin::saas.show')</button>
        @foreach ($quick as $label => [$a, $b])<a class="sc-btn {{ $a == $from && $b == $to ? 'is-on' : '' }}" href="{{ url('superadmin/reports/income?from=' . $a . '&to=' . $b) }}">{{ $label }}</a>@endforeach
    </form>
    <div class="bk-kpi-strip bk-kpi-strip--4 sc-fee-kpis">
        <div class="bk-kpi"><p class="bk-kpi-label">@lang('superadmin::saas.received')</p><p class="bk-kpi-value">{{ FeeUtil::money($r['total']) }}</p></div>
        <div class="bk-kpi"><p class="bk-kpi-label">@lang('superadmin::saas.new_shops')</p><p class="bk-kpi-value">{{ $r['new'] }}</p></div>
        <div class="bk-kpi"><p class="bk-kpi-label">@lang('superadmin::saas.lost_shops')</p><p class="bk-kpi-value">{{ $r['lost']->count() }}</p></div>
        <div class="bk-kpi"><p class="bk-kpi-label">@lang('superadmin::saas.due_today')</p><p class="bk-kpi-value">{{ FeeUtil::money($r['due']) }}</p></div>
    </div>
    <section class="sc-panel">
        <div class="sc-panel-head"><h2>@lang('superadmin::saas.by_month')</h2></div>
        @if ($r['total'] > 0 && count($r['months']) > 1 && count($r['months']) <= 12)
            <div class="sc-panel-body"><div class="sc-bars" style="grid-template-columns:repeat({{ count($r['months']) }}, minmax(0, 1fr))" aria-hidden="true">
                @foreach ($r['months'] as $m)<div class="sc-bar {{ $m['received'] > 0 ? '' : 'is-zero' }}" title="{{ $m['label'] }}: {{ FeeUtil::money($m['received']) }}"><b>{{ $m['received'] > 0 ? FeeUtil::money($m['received']) : '' }}</b><i style="height: {{ round($m['received'] / $max * 78, 1) }}%"></i><span>{{ $m['short'] }}</span></div>@endforeach
            </div></div>
        @endif
        <div class="sc-panel-body--table"><table class="sc-table">
            <thead><tr><th>@lang('superadmin::saas.month')</th><th class="sc-r">@lang('superadmin::saas.received')</th><th class="sc-r">@lang('superadmin::saas.new_shops')</th><th class="sc-r">@lang('superadmin::saas.lost_shops')</th></tr></thead>
            <tbody>@foreach ($r['months'] as $m)<tr><td>{{ $m['label'] }}</td><td class="sc-r sc-num">{{ FeeUtil::money($m['received']) }}</td><td class="sc-r sc-num">{{ $m['new'] }}</td><td class="sc-r sc-num">{{ $m['lost'] }}</td></tr>@endforeach</tbody>
        </table></div>
    </section>
    <div class="sc-thirds">
        @foreach (['by_package' => 'packages', 'by_district' => 'districts', 'by_method' => 'methods'] as $title => $k)
            <section class="sc-panel">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.' . $title)</h2></div>
                @if ($r[$k]->isEmpty())
                    <p class="sc-empty">@lang('superadmin::saas.no_income')</p>
                @else
                    <ul class="sc-list">@foreach ($r[$k] as $g)<li><div>{{ $g->label }}<span class="sc-sub">{{ $g->shops == 1 ? __('superadmin::saas.one_shop') : __('superadmin::saas.n_shops', ['count' => $g->shops]) }}</span></div><span class="sc-num">{{ FeeUtil::money($g->total) }}</span></li>@endforeach</ul>
                @endif
            </section>
        @endforeach
    </div>
    <section class="sc-panel">
        <div class="sc-panel-head"><div><h2>@lang('superadmin::saas.lost_shops')</h2><p>@lang('superadmin::saas.lost_help')</p></div></div>
        @if ($r['lost']->isEmpty())
            <p class="sc-empty">@lang('superadmin::saas.no_lost')</p>
        @else
            <div class="sc-panel-body--table"><table class="sc-table">
                <thead><tr><th>@lang('superadmin::saas.shop')</th><th>@lang('superadmin::saas.package')</th><th>@lang('superadmin::saas.ended_on')</th><th class="sc-r">@lang('superadmin::saas.fee')</th></tr></thead>
                <tbody>@foreach ($r['lost'] as $s)<tr><td><a class="sc-shop" href="{{ url('superadmin/business/' . $s->id) }}">{{ $s->name }}</a><span class="sc-sub">{{ $s->mobile }}</span></td><td>{{ $s->package_name }}@if ($s->ends_in_trial) <span class="sc-chip">@lang('superadmin::saas.trial')</span>@endif</td><td>{{ FeeUtil::date($s->end_date) }}</td><td class="sc-r sc-num">{{ FeeUtil::money($s->package_price) }}</td></tr>@endforeach</tbody>
            </table></div>
        @endif
    </section>
</div>
@endsection
