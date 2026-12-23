@extends('layouts.app')
@php
    $title = $staff ? __('superadmin::saas.edit_staff', ['name' => $staff->user->first_name]) : __('superadmin::saas.add_staff');
    $on = old('permissions', $errors->any() ? [] : ($staff ? $staff->permissions : ['add_shops', 'fees']));
    $u = optional($staff)->user;
@endphp
@section('title', $title)
@section('content')
<div class="sc-page">
    <header class="sc-head"><div><h1>{{ $title }}</h1><p>@lang('superadmin::saas.staff_form_sub')</p></div></header>
    <form method="post" action="{{ url('superadmin/staff' . ($staff ? '/' . $staff->id : '')) }}" class="sc-stack sc-narrow sc-once" autocomplete="off">
        @csrf @if ($staff) @method('put') @endif
        <section class="sc-panel">
            <div class="sc-panel-head"><h2>@lang('superadmin::saas.staff_login')</h2></div>
            <div class="sc-panel-body"><div class="sc-fields">
                @foreach ([['name', 'name', $u ? trim($u->first_name . ' ' . $u->last_name) : ''], ['mobile', 'mobile', optional($u)->contact_number], ['username', 'username', optional($u)->username]] as [$f, $l, $v])
                    <div class="sc-field {{ $errors->has($f) ? 'has-error' : '' }}"><label for="{{ $f }}">@lang('superadmin::saas.' . $l) @if ($f == 'mobile')<em>(@lang('superadmin::saas.optional'))</em>@endif</label><input id="{{ $f }}" name="{{ $f }}" class="form-control" value="{{ old($f, $v) }}" @if ($f != 'mobile') required @endif autocomplete="off">@error($f)<p class="sc-error">{{ $message }}</p>@enderror</div>
                @endforeach
                <div class="sc-field {{ $errors->has('password') ? 'has-error' : '' }}"><label for="password">{{ $staff ? __('superadmin::saas.new_password') : __('superadmin::saas.password') }} @if ($staff)<em>(@lang('superadmin::saas.optional'))</em>@endif</label><input id="password" type="password" name="password" class="form-control" minlength="6" @if (! $staff) required @endif autocomplete="new-password"><p class="sc-help">@lang('superadmin::saas.password_help')</p>@error('password')<p class="sc-error">{{ $message }}</p>@enderror</div>
                <div class="sc-field"><label for="language">@lang('superadmin::saas.language')</label>{!! Form::select('language', $languages, old('language', optional($u)->language ?: 'bn'), ['class' => 'form-control', 'id' => 'language']) !!}</div>
            </div></div>
        </section>
        <section class="sc-panel">
            <div class="sc-panel-head"><div><h2>@lang('superadmin::saas.may_do')</h2><p>@lang('superadmin::saas.may_do_help')</p></div></div>
            <div class="sc-panel-body sc-features">
                @foreach (\App\Utils\SaasAccess::PERMISSIONS as $p)
                    <label><input type="checkbox" name="permissions[]" value="{{ $p }}" @if (in_array($p, (array) $on)) checked @endif><span>@lang('superadmin::saas.perm_' . $p)<small>@lang('superadmin::saas.perm_' . $p . '_h')</small></span></label>
                @endforeach
            </div>
            <p class="sc-help sc-panel-note">@lang('superadmin::saas.owner_only')</p>
        </section>
        @if ($staff)
            <section class="sc-panel"><div class="sc-panel-body sc-features"><label><input type="checkbox" name="is_active" value="1" @if ($errors->any() ? old('is_active') : $staff->is_active) checked @endif><span>@lang('superadmin::saas.can_log_in')<small>@lang('superadmin::saas.switch_off_help')</small></span></label></div></section>
        @endif
        <div class="sc-actions"><button class="sc-btn sc-btn--primary">{{ $staff ? __('superadmin::saas.save_changes') : __('superadmin::saas.add_staff') }}</button> <a class="sc-btn" href="{{ url('superadmin/staff') }}">@lang('superadmin::saas.cancel')</a></div>
    </form>
</div>
@endsection
