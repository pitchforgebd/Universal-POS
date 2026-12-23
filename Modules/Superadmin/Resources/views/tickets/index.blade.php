@extends('layouts.app')
@section('title', __('superadmin::saas.tickets'))
@php use Modules\Superadmin\Utils\FeeUtil; @endphp
@section('content')
<div class="sc-page">
    <header class="sc-head"><div><h1>@lang('superadmin::saas.tickets')</h1><p>@lang('superadmin::saas.tickets_sub')</p></div></header>
    <section class="sc-panel">
        <nav class="sc-tabs" aria-label="@lang('superadmin::saas.status')">
            @foreach (['open', 'answered', 'closed'] as $s)
                <a class="sc-tab {{ $status == $s ? 'is-active' : '' }}" href="{{ url('superadmin/tickets?status=' . $s) }}" @if ($status == $s) aria-current="page" @endif>@lang('superadmin::saas.ticket_' . $s) <b class="{{ $s == 'open' && ! empty($counts['open']) ? 'is-alert' : '' }}">{{ $counts[$s] ?? 0 }}</b></a>
            @endforeach
        </nav>
        @if ($tickets->isEmpty())
            <p class="sc-empty">@lang('superadmin::saas.no_tickets_' . $status)</p>
        @else
            <ul class="sc-list">
                @foreach ($tickets as $t)
                    <li>
                        <div><a class="sc-shop" href="{{ url('superadmin/tickets/' . $t->id) }}">{{ $t->subject }}</a><span class="sc-sub">{{ optional($t->business)->name }} · {{ optional($t->user)->first_name }} · {{ optional($t->last_message_at)->locale(app()->getLocale())->diffForHumans() }}</span></div>
                        <a class="sc-btn sc-btn--sm" href="{{ url('superadmin/tickets/' . $t->id) }}">@lang('superadmin::saas.open')</a>
                    </li>
                @endforeach
            </ul>
            @if ($tickets->hasPages())<div class="sc-panel-body">{{ $tickets->links() }}</div>@endif
        @endif
    </section>
</div>
@endsection
