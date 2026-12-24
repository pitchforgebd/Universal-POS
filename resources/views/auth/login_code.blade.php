@extends('layouts.auth_split')
@section('title', __('user.two_factor_login_title'))
@section('form')
        <form method="POST" action="{{ route('login.code') }}" class="lg-form">
            @csrf
            <h1>@lang('user.two_factor_login_title')</h1>
            <p class="lg-sub">@lang('user.two_factor_login_help')</p>
            @if ($errors->any())
                <p class="lg-msg" role="alert">{{ $errors->first() }}</p>
            @endif
            <div class="lg-field {{ $errors->any() ? 'is-bad' : '' }}">
                <label for="code">@lang('user.two_factor_code')</label>
                <input id="code" name="code" type="text" required autofocus autocomplete="one-time-code" autocapitalize="none" spellcheck="false" maxlength="20">
            </div>
            <button type="submit" class="lg-submit">@lang('user.two_factor_continue')</button>
            <p class="lg-back"><a href="{{ route('login') }}">@lang('superadmin::saas.back_to_login')</a></p>
        </form>
@endsection
