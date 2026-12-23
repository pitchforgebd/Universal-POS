@extends('layouts.app')
@section('title', __('superadmin::saas.edit_details'))
@section('content')
<div class="sc-page">
    <header class="sc-head"><div><h1>@lang('superadmin::saas.edit_details')</h1><p>{{ $business->name }}</p></div></header>
    <form method="post" action="{{ url('superadmin/business/' . $business->id) }}" class="sc-stack sc-once" style="max-width:900px">
        @csrf @method('put')
        @include('superadmin::business.partials.shop_fields')
        <div class="sc-actions">
            <button type="submit" class="sc-btn sc-btn--primary">@lang('superadmin::saas.save_changes')</button>
            <a class="sc-btn" href="{{ url('superadmin/business/' . $business->id) }}">@lang('superadmin::saas.cancel')</a>
        </div>
    </form>
</div>
@endsection
