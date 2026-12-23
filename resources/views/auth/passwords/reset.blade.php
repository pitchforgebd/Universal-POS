@extends('layouts.auth_split')
@section('title', __('superadmin::saas.new_password'))
@section('form')
        <form method="POST" action="{{ route('password.request') }}" class="lg-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <h1>@lang('superadmin::saas.new_password')</h1>
            <p class="lg-sub">@lang('superadmin::saas.password_help')</p>
            @if ($errors->any())
                <p class="lg-msg" role="alert">{{ $errors->first() }}</p>
            @elseif (is_string(session('status')))
                <p class="lg-msg lg-msg--ok" role="status">{{ session('status') }}</p>
            @endif
            <div class="lg-field">
                <label for="email">@lang('superadmin::saas.email')</label>
                <input id="email" name="email" type="email" value="{{ $email ?? old('email') }}" required autocomplete="email">
            </div>
            <div class="lg-field has-pass">
                <label for="password">@lang('superadmin::saas.new_password')</label>
                <input id="password" name="password" type="password" required autocomplete="new-password">
                <button type="button" class="lg-eye" aria-pressed="false" aria-label="@lang('superadmin::saas.show_password')" title="@lang('superadmin::saas.show_password')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M21 12c-2.4 4 -5.4 6 -9 6s-6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6s6.6 2 9 6"/></svg></button>
            </div>
            <div class="lg-field has-pass">
                <label for="password_confirmation">@lang('superadmin::saas.repeat_password')</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                <button type="button" class="lg-eye" aria-pressed="false" aria-label="@lang('superadmin::saas.show_password')" title="@lang('superadmin::saas.show_password')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M21 12c-2.4 4 -5.4 6 -9 6s-6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6s6.6 2 9 6"/></svg></button>
            </div>
            <button type="submit" class="lg-submit">@lang('superadmin::saas.save_password')</button>
            <p class="lg-back"><a href="{{ route('login') }}?lang={{ app()->getLocale() }}">@lang('superadmin::saas.back_to_login')</a></p>
        </form>
@endsection
