@extends('layouts.app')
@section('title', __('superadmin::saas.dash_title'))
@php
    use Modules\Superadmin\Utils\FeeUtil;
    $max = max(array_column($monthly, 'total')) ?: 1;
    $any = array_sum(array_column($monthly, 'total')) > 0;
@endphp
@section('content')
<div class="sc-page">
    <header class="sc-head">
        <div>
            <h1>@lang('superadmin::saas.dash_title')</h1>
            <p>@lang('superadmin::saas.dash_sub', ['count' => $summary['total'], 'date' => FeeUtil::date(today())])</p>
        </div>
        <div class="sc-actions">
            @can('saas.fees')<a class="sc-btn" href="{{ url('superadmin/fees') }}">@include('superadmin::layouts.partials.icon', ['name' => 'cash']) @lang('superadmin::saas.fee_collection')</a>@endcan
            @can('saas.add_shops')<a class="sc-btn sc-btn--primary" href="{{ url('superadmin/business/create') }}">@include('superadmin::layouts.partials.icon', ['name' => 'user-plus']) @lang('superadmin::saas.add_subscriber')</a>@endcan
        </div>
    </header>

    @can('saas.fees')
    <div class="sc-kpis">
        <div class="bk-kpi-hero">
            <div class="bk-kpi-hero-head"><p class="bk-kpi-hero-label">@lang('superadmin::saas.collected_this_month')</p></div>
            <p class="bk-kpi-hero-value">{{ FeeUtil::money($collected_month) }}</p>
            <p class="bk-kpi-hero-range">@lang('superadmin::saas.last_month_was', ['amount' => FeeUtil::money($collected_last_month)])</p>
        </div>
        <div class="bk-kpi-strip">
            <a class="bk-kpi" href="{{ url('superadmin/business') }}">
                <p class="bk-kpi-label"><span class="bk-dot bk-dot--pos"></span>@lang('superadmin::saas.running_subscribers')</p>
                <p class="bk-kpi-value">{{ $summary['running'] }}</p>
                <p class="sc-kpi-note">@lang('superadmin::saas.of_total', ['total' => $summary['total']])</p>
            </a>
            <a class="bk-kpi" href="{{ url('superadmin/fees') }}#due">
                <p class="bk-kpi-label"><span class="bk-dot bk-dot--neg"></span>@lang('superadmin::saas.fees_due')</p>
                <p class="bk-kpi-value">{{ FeeUtil::money($summary['due']) }}</p>
                <p class="sc-kpi-note">{{ $summary['due_count'] == 1 ? __('superadmin::saas.from_shop') : __('superadmin::saas.from_shops', ['count' => $summary['due_count']]) }}</p>
            </a>
            <a class="bk-kpi" href="{{ url('superadmin/fees') }}#ending">
                <p class="bk-kpi-label"><span class="bk-dot bk-dot--warn"></span>@lang('superadmin::saas.ending_30')</p>
                <p class="bk-kpi-value">{{ $renewal_count }}</p>
                <p class="sc-kpi-note">@lang('superadmin::saas.worth', ['amount' => FeeUtil::money($renewal_value)])</p>
            </a>
            <a class="bk-kpi" href="{{ url('superadmin/fees') }}#ended">
                <p class="bk-kpi-label"><span class="bk-dot bk-dot--slate"></span>@lang('superadmin::saas.expired_plans')</p>
                <p class="bk-kpi-value">{{ $summary['expired'] + $summary['none'] }}</p>
                <p class="sc-kpi-note">@lang('superadmin::saas.need_renewal')</p>
            </a>
        </div>
    </div>

    @endcan

    @if ($follow_ups->isNotEmpty() || $tickets->isNotEmpty())
        <div class="sc-halves">
            @if ($follow_ups->isNotEmpty())
                <section class="sc-panel">
                    <div class="sc-panel-head"><h2>@lang('superadmin::saas.call_today')</h2><span class="sc-chip">{{ $follow_ups->count() }}</span></div>
                    <ul class="sc-list">@foreach ($follow_ups as $n)
                        <li><div><a class="sc-shop" href="{{ url('superadmin/business/' . $n->business_id) }}#notes">{{ optional($n->business)->name }}</a><span class="sc-note-text sc-sub">{{ \Illuminate\Support\Str::limit($n->note, 140) }}</span>@if ($n->follow_up_on->lt(today()))<span class="sc-sub sc-neg">@lang('superadmin::saas.call_on', ['date' => FeeUtil::date($n->follow_up_on)])</span>@endif</div>
                        <form method="post" action="{{ url('superadmin/notes/' . $n->id . '/done') }}" class="sc-inline">@csrf<button class="sc-btn sc-btn--sm">@lang('superadmin::saas.mark_done')</button></form></li>
                    @endforeach</ul>
                </section>
            @endif
            @if ($tickets->isNotEmpty())
                <section class="sc-panel">
                    <div class="sc-panel-head"><h2>@lang('superadmin::saas.tickets_waiting')</h2><a class="sc-link" href="{{ url('superadmin/tickets') }}">@lang('superadmin::saas.view_all')</a></div>
                    <ul class="sc-list">@foreach ($tickets as $t)<li><div><a class="sc-shop" href="{{ url('superadmin/tickets/' . $t->id) }}">{{ $t->subject }}</a><span class="sc-sub">{{ optional($t->business)->name }} · {{ optional($t->last_message_at)->locale(app()->getLocale())->diffForHumans() }}</span></div><a class="sc-btn sc-btn--sm" href="{{ url('superadmin/tickets/' . $t->id) }}">@lang('superadmin::saas.answer')</a></li>@endforeach</ul>
                </section>
            @endif
        </div>
    @endif

    @if ($waiting->isNotEmpty() && auth()->user()->can('saas.fees'))
        <section class="sc-panel">
            <div class="sc-panel-head"><h2>@lang('superadmin::saas.waiting_requests')</h2><a class="sc-link" href="{{ url('superadmin/superadmin-subscription?status=waiting') }}">@lang('superadmin::saas.view_all')</a></div>
            <ul class="sc-list">
                @foreach ($waiting as $w)
                    <li>
                        <div><a class="sc-shop" href="{{ url('superadmin/business/' . $w->business_id) }}">{{ optional($w->business)->name }}</a><span class="sc-sub">{{ optional($w->package)->name }} · {{ FeeUtil::money($w->package_price) }} · {{ FeeUtil::date($w->created_at) }}</span></div>
                        <a class="sc-btn sc-btn--sm" href="{{ url('superadmin/superadmin-subscription?status=waiting') }}">@lang('superadmin::saas.review')</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="sc-cols">
        <div class="sc-stack">
            <section class="sc-panel">
                <div class="sc-panel-head">
                    <div><h2>@lang('superadmin::saas.needs_attention')</h2><p>@lang('superadmin::saas.needs_attention_sub')</p></div>
                    @can('saas.fees')<a class="sc-link" href="{{ url('superadmin/fees') }}">@lang('superadmin::saas.view_all')</a>@endcan
                </div>
                <div class="sc-panel-body--table">
                    @include('superadmin::fees.rows', ['rows' => $attention, 'empty' => __('superadmin::saas.nobody_needs_call')])
                </div>
            </section>

            @can('saas.fees')
            <section class="sc-panel">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.fees_received_12')</h2>@can('saas.reports')<a class="sc-link" href="{{ url('superadmin/reports/income') }}">@lang('superadmin::saas.income_report')</a>@endcan</div>
                @if ($any)
                    <div class="sc-panel-body">
                        <div class="sc-bars" role="img" aria-label="@lang('superadmin::saas.fees_received_12')">
                            @foreach ($monthly as $m)
                                <div class="sc-bar {{ $m['total'] > 0 ? '' : 'is-zero' }}" title="{{ $m['label'] }}: {{ FeeUtil::money($m['total']) }}">
                                    <b>{{ $m['total'] > 0 ? FeeUtil::money($m['total']) : '' }}</b>
                                    <i style="height: {{ round($m['total'] / $max * 78, 1) }}%"></i>
                                    <span>{{ $m['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <p class="sc-empty">@lang('superadmin::saas.no_fees_yet')</p>
                @endif
            </section>
            @endcan
        </div>

        <div class="sc-stack">
            @if ($setup)
                <details class="sc-panel sc-setup" open>
                    <summary class="sc-panel-head"><h2>@lang('superadmin::saas.setup_title')</h2><span class="sc-sub">{{ count($setup) }}</span></summary>
                    <ul class="sc-list">
                        @foreach ($setup as $s)
                            <li><div>{{ $s['text'] }}</div><a class="sc-link" href="{{ $s['url'] }}">{{ $s['action'] }}</a></li>
                        @endforeach
                    </ul>
                </details>
            @endif
            @can('saas.fees')
            <section class="sc-panel">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.recent_payments')</h2><a class="sc-link" href="{{ url('superadmin/fees') }}#received">@lang('superadmin::saas.view_all')</a></div>
                @if ($payments->isEmpty())
                    <p class="sc-empty">@lang('superadmin::saas.no_payments_yet')</p>
                @else
                    <ul class="sc-list">
                        @foreach ($payments as $p)
                            <li><div><a class="sc-shop" href="{{ url('superadmin/business/' . $p->business_id) }}">{{ optional($p->business)->name }}</a><span class="sc-sub">{{ FeeUtil::date($p->paid_on) }} · {{ FeeUtil::methodLabel($p->method) }}</span></div><span class="sc-num sc-pos">{{ FeeUtil::money($p->amount) }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </section>
            @endcan
            <section class="sc-panel">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.newest_subscribers')</h2><a class="sc-link" href="{{ url('superadmin/business') }}">@lang('superadmin::saas.view_all')</a></div>
                @if ($newest->isEmpty())
                    <p class="sc-empty">@lang('superadmin::saas.no_subscribers_yet')</p>
                @else
                    <ul class="sc-list">
                        @foreach ($newest as $n)
                            <li><div><a class="sc-shop" href="{{ url('superadmin/business/' . $n->id) }}">{{ $n->name }}</a><span class="sc-sub">{{ $n->package_name ?: __('superadmin::saas.no_package') }} · {{ FeeUtil::date($n->created_at) }}</span></div>@include('superadmin::business.partials.status_chip', ['status' => $n->status, 'trial' => $n->on_trial && $n->days_left >= 0])</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
