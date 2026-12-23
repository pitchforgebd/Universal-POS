@extends('layouts.auth_split')
@section('title', __('superadmin::saas.forgot'))
@section('form')
        <form method="POST" action="{{ route('password.email') }}" class="lg-form">
            @csrf
            <h1>@lang('superadmin::saas.forgot')</h1>
            <p class="lg-sub">@lang('superadmin::saas.forgot_sub')</p>
            @if ($errors->any())
                <p class="lg-msg" role="alert">{{ $errors->first() }}</p>
            @elseif (is_string(session('status')))
                <p class="lg-msg lg-msg--ok" role="status">{{ session('status') }}</p>
            @endif
            <div class="lg-field">
                <label for="email">@lang('superadmin::saas.email')</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>
            <button type="submit" class="lg-submit">@lang('superadmin::saas.send_link')</button>
            <p class="lg-back"><a href="{{ route('login') }}?lang={{ app()->getLocale() }}">@lang('superadmin::saas.back_to_login')</a></p>
        </form>
@endsection
