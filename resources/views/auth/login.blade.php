@extends('layouts.auth_split')
@section('title', __('superadmin::saas.login_title'))
@section('form')
@php
    $lang = app()->getLocale();
    $status = session('status');
    $bad = $errors->any();
@endphp
        <form method="POST" action="{{ route('login') }}" class="lg-form" id="login-form">
            @csrf
            <h1>@lang('superadmin::saas.login_title')</h1>
            <p class="lg-sub">@lang('superadmin::saas.login_sub')</p>
            @if ($bad)
                <p class="lg-msg" role="alert">{{ $errors->first() }}</p>
            @elseif (is_array($status) && ! empty($status['msg']))
                <p class="lg-msg" role="alert">{{ $status['msg'] }}</p>
            @endif
            <div class="lg-field {{ $bad ? 'is-bad' : '' }}">
                <label for="username">@lang('superadmin::saas.username')</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false">
            </div>
            <div class="lg-field has-pass {{ $bad ? 'is-bad' : '' }}">
                <label for="password">@lang('superadmin::saas.password')</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
                <button type="button" class="lg-eye" aria-pressed="false" aria-label="@lang('superadmin::saas.show_password')" title="@lang('superadmin::saas.show_password')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M21 12c-2.4 4 -5.4 6 -9 6s-6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6s6.6 2 9 6"/></svg></button>
            </div>
            <div class="lg-row">
                <label><input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}> @lang('superadmin::saas.remember')</label>
                <a href="{{ route('password.request') }}?lang={{ $lang }}">@lang('superadmin::saas.forgot')</a>
            </div>
            @if (config('constants.enable_recaptcha'))
                <div class="lg-field"><div class="g-recaptcha" data-sitekey="{{ config('constants.google_recaptcha_key') }}"></div></div>
            @endif
            <button type="submit" class="lg-submit">@lang('superadmin::saas.login_button')</button>
        </form>
@endsection
