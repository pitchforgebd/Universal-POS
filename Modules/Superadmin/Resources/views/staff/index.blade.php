@extends('layouts.app')
@section('title', __('superadmin::saas.staff'))
@php use Modules\Superadmin\Utils\FeeUtil; @endphp
@section('content')
<div class="sc-page">
    <header class="sc-head">
        <div><h1>@lang('superadmin::saas.staff')</h1><p>@lang('superadmin::saas.staff_sub')</p></div>
        <div class="sc-actions"><a class="sc-btn sc-btn--primary" href="{{ url('superadmin/staff/create') }}">@include('superadmin::layouts.partials.icon', ['name' => 'user-plus']) @lang('superadmin::saas.add_staff')</a></div>
    </header>
    <section class="sc-panel">
        @if ($staff->isEmpty())
            <p class="sc-empty">@lang('superadmin::saas.no_staff')</p>
        @else
            <div class="sc-panel-body--table"><table class="sc-table">
                <thead><tr><th>@lang('superadmin::saas.name')</th><th>@lang('superadmin::saas.may_do')</th><th>@lang('superadmin::saas.last_active')</th><th>@lang('superadmin::saas.status')</th><th></th></tr></thead>
                <tbody>
                    @foreach ($staff as $s)
                        <tr>
                            <td><span class="sc-shop">{{ $s->user->first_name }}</span><span class="sc-sub">{{ $s->user->username }}{{ $s->user->contact_number ? ' · ' . $s->user->contact_number : '' }}</span></td>
                            <td>{{ $s->permissions ? implode(', ', array_map(fn ($p) => __('superadmin::saas.perm_' . $p), $s->permissions)) : __('superadmin::saas.perm_none') }}</td>
                            <td>{{ isset($last[$s->user_id]) ? FeeUtil::date($last[$s->user_id]) : __('superadmin::saas.never') }}</td>
                            <td><span class="sc-chip {{ $s->is_active ? 'sc-chip--active' : '' }}">{{ $s->is_active ? __('superadmin::saas.can_log_in') : __('superadmin::saas.switched_off') }}</span></td>
                            <td><div class="sc-row-actions">
                                <a class="sc-btn sc-btn--sm" href="{{ url('superadmin/activity?user_id=' . $s->user_id) }}">@lang('superadmin::saas.activity')</a>
                                <a class="sc-btn sc-btn--sm" href="{{ url('superadmin/staff/' . $s->id . '/edit') }}">@lang('superadmin::saas.edit')</a>
                                <form method="post" action="{{ url('superadmin/staff/' . $s->id) }}" class="sc-inline" data-confirm="@lang('superadmin::saas.remove_staff_confirm')">@csrf @method('delete')<button class="sc-btn sc-btn--sm sc-btn--danger" title="@lang('superadmin::saas.remove')" aria-label="@lang('superadmin::saas.remove')">@include('superadmin::layouts.partials.icon', ['name' => 'trash'])</button></form>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
</div>
@endsection
