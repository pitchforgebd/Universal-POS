{{-- One conversation. $team: seen from the console, else from the shop. --}}
@extends('layouts.app')
@section('title', $ticket->subject)
@php
    $base = $team ? 'superadmin/tickets' : 'support';
    $tone = ['open' => 'expiring', 'answered' => 'active', 'closed' => 'plain'][$ticket->status];
@endphp
@section('content')
<div class="sc-page">
    <header class="sc-head">
        <div>
            <h1>{{ $ticket->subject }} <span class="sc-chip sc-chip--{{ $tone }}">@lang('superadmin::saas.ticket_' . $ticket->status . ($team || $ticket->status != 'open' ? '' : '_shop'))</span></h1>
            <p>@if ($team)<a class="sc-link" style="font-size:14px" href="{{ url('superadmin/business/' . $ticket->business_id) }}">{{ optional($ticket->business)->name }}</a> · {{ optional($ticket->user)->first_name }}{{ optional($ticket->user)->contact_number ? ' · ' . $ticket->user->contact_number : '' }}@else{{ __('superadmin::saas.reported_by', ['name' => optional($ticket->user)->first_name]) }}@endif</p>
        </div>
        <div class="sc-actions">
            <a class="sc-btn" href="{{ url($base) }}">@lang('superadmin::saas.back_to_list')</a>
            @if ($team)<form method="post" action="{{ url($base . '/' . $ticket->id . '/close') }}" class="sc-inline">@csrf<button class="sc-btn">{{ $ticket->status == 'closed' ? __('superadmin::saas.open_again') : __('superadmin::saas.close_ticket') }}</button></form>@endif
        </div>
    </header>
    <section class="sc-panel sc-narrow sc-thread">
        <ol>
            @foreach ($ticket->messages as $m)
                @php $me = $m->from_team == $team; @endphp
                <li class="{{ $m->from_team ? 'is-team' : '' }}">
                    <p class="sc-thread-who"><b>{{ $m->from_team ? ($team ? optional($m->user)->first_name : __('superadmin::saas.support_team')) : optional($m->user)->first_name }}</b> <time datetime="{{ $m->created_at->toIso8601String() }}">{{ \Modules\Superadmin\Utils\FeeUtil::date($m->created_at) }}, {{ $m->created_at->format('g:i A') }}</time></p>
                    <p class="sc-thread-body">{{ $m->body }}</p>
                    @if ($m->image)<a href="{{ url('support/image/' . $m->id) }}" target="_blank" rel="noopener"><img src="{{ url('support/image/' . $m->id) }}" alt="@lang('superadmin::saas.screenshot')" loading="lazy"></a>@endif
                </li>
            @endforeach
        </ol>
        <form method="post" action="{{ url($base . '/' . $ticket->id . '/reply') }}" enctype="multipart/form-data" class="sc-panel-body sc-once" id="reply_form">
            @csrf
            @if ($errors->any())<p class="sc-error" role="alert">{{ $errors->first() }}</p>@endif
            <div class="sc-field"><label for="body">@lang('superadmin::saas.your_reply')</label><textarea id="body" name="body" class="form-control" rows="4" maxlength="5000" required>{{ old('body') }}</textarea></div>
            <div class="sc-note-foot">
                <div class="sc-field"><label for="image">@lang('superadmin::saas.screenshot') <em>(@lang('superadmin::saas.optional'))</em></label><input id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp"></div>
                <button class="sc-btn sc-btn--primary">@lang('superadmin::saas.send_reply')</button>
            </div>
        </form>
    </section>
</div>
@endsection
