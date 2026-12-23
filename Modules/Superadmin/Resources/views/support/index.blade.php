@extends('layouts.app')
@section('title', __('superadmin::saas.help'))
@php use Modules\Superadmin\Utils\FeeUtil; $wa = FeeUtil::whatsappLink($support_phone, config('app.name') . ', ' . session('business.name') . ': '); @endphp
@section('content')
<div class="sc-page">
    <header class="sc-head">
        <div><h1>@lang('superadmin::saas.help')</h1><p>@lang('superadmin::saas.help_sub')</p></div>
        @if ($support_phone)<div class="sc-actions">
            @if ($wa)<a class="sc-btn sc-btn--wa" href="{{ $wa }}" target="_blank" rel="noopener">@include('superadmin::layouts.partials.icon', ['name' => 'whatsapp']) WhatsApp</a>@endif
            <a class="sc-btn" href="tel:{{ preg_replace('/[^0-9+]/', '', $support_phone) }}">@include('superadmin::layouts.partials.icon', ['name' => 'phone']) @lang('superadmin::saas.call_support', ['phone' => $support_phone])</a>
        </div>@endif
    </header>
    <div class="sc-cols">
        <section class="sc-panel">
            <div class="sc-panel-head"><h2>@lang('superadmin::saas.report_problem')</h2></div>
            <form method="post" action="{{ url('support') }}" enctype="multipart/form-data" class="sc-panel-body sc-stack sc-once" id="ticket_form">
                @csrf
                @if ($errors->any())<p class="sc-error" role="alert">{{ $errors->first() }}</p>@endif
                <div class="sc-field"><label for="subject">@lang('superadmin::saas.ticket_subject')</label><input id="subject" name="subject" class="form-control" value="{{ old('subject') }}" maxlength="150" required placeholder="@lang('superadmin::saas.ticket_subject_ph')"></div>
                <div class="sc-field"><label for="body">@lang('superadmin::saas.ticket_body')</label><textarea id="body" name="body" class="form-control" rows="5" maxlength="5000" required placeholder="@lang('superadmin::saas.ticket_body_ph')">{{ old('body') }}</textarea></div>
                <div class="sc-field"><label for="image">@lang('superadmin::saas.screenshot') <em>(@lang('superadmin::saas.optional'))</em></label><input id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp"><p class="sc-help">@lang('superadmin::saas.screenshot_help')</p></div>
                <div><button class="sc-btn sc-btn--primary">@lang('superadmin::saas.send_ticket')</button></div>
            </form>
        </section>
        <section class="sc-panel">
            <div class="sc-panel-head"><h2>@lang('superadmin::saas.my_tickets')</h2></div>
            @if ($tickets->isEmpty())
                <p class="sc-empty">@lang('superadmin::saas.no_my_tickets')</p>
            @else
                <ul class="sc-list">@foreach ($tickets as $t)
                    <li><div><a class="sc-shop" href="{{ url('support/' . $t->id) }}">{{ $t->subject }}</a><span class="sc-sub">{{ optional($t->user)->first_name }} · {{ FeeUtil::date($t->last_message_at) }}</span></div><span class="sc-chip sc-chip--{{ ['open' => 'expiring', 'answered' => 'active', 'closed' => 'plain'][$t->status] }}">@lang('superadmin::saas.ticket_' . $t->status . ($t->status == 'open' ? '_shop' : ''))</span></li>
                @endforeach</ul>
                @if ($tickets->hasPages())<div class="sc-panel-body">{{ $tickets->links() }}</div>@endif
            @endif
        </section>
    </div>
</div>
@endsection
