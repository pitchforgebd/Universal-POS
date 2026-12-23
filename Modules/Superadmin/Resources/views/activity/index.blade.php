@extends('layouts.app')
@section('title', __('superadmin::saas.activity'))
@php use Modules\Superadmin\Utils\FeeUtil; @endphp
@section('content')
<div class="sc-page">
    <header class="sc-head"><div><h1>@lang('superadmin::saas.activity')</h1><p>@lang('superadmin::saas.activity_sub')</p></div></header>
    <section class="sc-panel">
        <form method="get" class="sc-filters">
            <label>@lang('superadmin::saas.person') {!! Form::select('user_id', $people, request('user_id'), ['class' => 'form-control', 'placeholder' => __('superadmin::saas.all')]) !!}</label>
            <label>@lang('superadmin::saas.what_happened') {!! Form::select('action', $actions, request('action'), ['class' => 'form-control', 'placeholder' => __('superadmin::saas.all')]) !!}</label>
            <label>@lang('superadmin::saas.shop') {!! Form::select('business_id', $shops, request('business_id'), ['class' => 'form-control', 'placeholder' => __('superadmin::saas.all')]) !!}</label>
            <label>@lang('superadmin::saas.from') <input type="date" name="from" class="form-control" value="{{ request('from') }}"></label>
            <label>@lang('superadmin::saas.to') <input type="date" name="to" class="form-control" value="{{ request('to') }}"></label>
            <button class="sc-btn">@lang('superadmin::saas.show')</button>
        </form>
        @if ($rows->isEmpty())
            <p class="sc-empty">@lang('superadmin::saas.no_activity')</p>
        @else
            <div class="sc-panel-body--table"><table class="sc-table">
                <thead><tr><th>@lang('superadmin::saas.date')</th><th>@lang('superadmin::saas.person')</th><th>@lang('superadmin::saas.what_happened')</th><th>@lang('superadmin::saas.shop')</th></tr></thead>
                <tbody>
                    @foreach ($rows as $a)
                        <tr>
                            <td>{{ FeeUtil::date($a->created_at) }}<span class="sc-sub">{{ $a->created_at->format('g:i A') }}</span></td>
                            <td>{{ $a->user_name }}</td>
                            <td>{{ $a->text() }}</td>
                            <td>@if ($a->business_id && $a->action != 'shop_deleted')<a class="sc-shop" href="{{ url('superadmin/business/' . $a->business_id) }}">{{ $a->business_name }}</a>@else{{ $a->business_name }}@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            @if ($rows->hasPages())<div class="sc-panel-body">{{ $rows->links() }}</div>@endif
        @endif
    </section>
</div>
@endsection
