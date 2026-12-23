@extends('layouts.app')
@section('title', __('superadmin::saas.notices'))
@php use Modules\Superadmin\Utils\FeeUtil; @endphp
@section('content')
<div class="sc-page">
    <header class="sc-head"><div><h1>@lang('superadmin::saas.notices')</h1><p>@lang('superadmin::saas.notices_sub')</p></div></header>
    @if ($errors->any())<p class="sc-error" role="alert">{{ $errors->first() }}</p>@endif
    <div class="sc-cols">
        <section class="sc-panel">
            <div class="sc-panel-head"><h2>@lang('superadmin::saas.all_notices')</h2></div>
            @if ($notices->isEmpty())
                <p class="sc-empty">@lang('superadmin::saas.no_notices')</p>
            @else
                <div class="sc-panel-body--table"><table class="sc-table">
                    <thead><tr><th>@lang('superadmin::saas.message')</th><th>@lang('superadmin::saas.period')</th><th>@lang('superadmin::saas.status')</th><th></th></tr></thead>
                    <tbody>@foreach ($notices as $n)
                        @php $state = $n->starts_at->isFuture() ? 'later' : ($n->ends_at && $n->ends_at->isPast() ? 'over' : 'now'); @endphp
                        <tr>
                            <td class="sc-wrap">{{ $n->message }}<span class="sc-sub">{{ optional($n->author)->first_name }}</span></td>
                            <td>{{ FeeUtil::date($n->starts_at) }}<span class="sc-sub">@lang('superadmin::saas.until_date', ['date' => FeeUtil::date($n->ends_at)])</span></td>
                            <td><span class="sc-chip {{ $state == 'now' ? 'sc-chip--active' : '' }}">@lang('superadmin::saas.notice_' . $state)</span></td>
                            <td><div class="sc-row-actions">
                                <button type="button" class="sc-btn sc-btn--sm btn-modal" data-href="{{ url('superadmin/notices/' . $n->id . '/edit') }}" data-container=".view_modal">@lang('superadmin::saas.edit')</button>
                                <form method="post" action="{{ url('superadmin/notices/' . $n->id) }}" class="sc-inline" data-confirm="@lang('superadmin::saas.remove_notice_confirm')">@csrf @method('delete')<button class="sc-btn sc-btn--sm sc-btn--danger" title="@lang('superadmin::saas.remove')" aria-label="@lang('superadmin::saas.remove')">@include('superadmin::layouts.partials.icon', ['name' => 'trash'])</button></form>
                            </div></td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </section>
        <section class="sc-panel">
            <div class="sc-panel-head"><h2>@lang('superadmin::saas.new_notice')</h2></div>
            <form method="post" action="{{ url('superadmin/notices') }}" class="sc-panel-body sc-once" id="new_notice">@csrf
                @include('superadmin::notices.fields', ['notice' => null])
                <button class="sc-btn sc-btn--primary sc-btn--block" style="margin-top:16px">@lang('superadmin::saas.show_to_all')</button>
            </form>
        </section>
    </div>
</div>
@endsection
