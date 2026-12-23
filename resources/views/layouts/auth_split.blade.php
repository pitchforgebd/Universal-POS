@php
    $lang = app()->getLocale();
    $support = \App\System::getProperty('support_phone');
    $pages = Module::has('Superadmin') ? \Modules\Superadmin\Entities\SuperadminFrontendPage::where('is_shown', 1)->orderBy('menu_order')->get(['title', 'slug']) : collect();
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - {{ config('app.name') }}</title>
    @include('layouts.partials.css')
    @if (config('constants.enable_recaptcha'))<script src="https://www.google.com/recaptcha/api.js" async defer></script>@endif
</head>
<body>
<div class="lg">
    <aside class="lg-side">
        <div class="lg-brand">
            <span aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M3 7v1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1h-18l2 -4h14l2 4"/><path d="M5 21v-10.15"/><path d="M19 21v-10.15"/><path d="M9 21v-4a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v4"/></svg></span>
            {{ config('app.name') }}
        </div>
        <div class="lg-pitch">
            <h2>@lang('superadmin::saas.hero_title')</h2>
            <p>@lang('superadmin::saas.hero_sub')</p>
        </div>
        {{-- sample receipt, decoration only --}}
        <div class="lg-slip" aria-hidden="true">
            <strong>@lang('superadmin::saas.slip_shop')</strong>
            <hr>
            <div><span>@lang('superadmin::saas.slip_1')</span><span>120</span></div>
            <div><span>@lang('superadmin::saas.slip_2')</span><span>180</span></div>
            <div><span>@lang('superadmin::saas.slip_3')</span><span>100</span></div>
            <hr>
            <div class="is-total"><span>@lang('superadmin::saas.slip_total')</span><span>৳ 400</span></div>
            <div><span>@lang('superadmin::saas.method_bkash')</span><span>৳ 400</span></div>
        </div>
    </aside>
    <main class="lg-main">
        <nav class="lg-lang" aria-label="@lang('superadmin::saas.language')">
            <a href="{{ url()->current() }}?lang=bn" lang="bn" @if ($lang == 'bn') aria-current="true" @endif>বাংলা</a>
            <a href="{{ url()->current() }}?lang=en" lang="en" @if ($lang == 'en') aria-current="true" @endif>English</a>
        </nav>
        @yield('form')
        <p class="lg-foot">
            @lang('superadmin::saas.need_account')
            @if ($support)
                {!! __('superadmin::saas.need_account_call', ['phone' => '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $support)) . '">' . e($support) . '</a>']) !!}
            @else
                @lang('superadmin::saas.need_account_nophone')
            @endif
            @if ($pages->isNotEmpty())
                <br>@foreach ($pages as $p)<a href="{{ url('page/' . $p->slug) }}">{{ $p->title }}</a>@if (! $loop->last) · @endif @endforeach
            @endif
        </p>
    </main>
</div>
<script>
    document.querySelectorAll('.lg-eye').forEach(function (eye) {
        eye.addEventListener('click', function () {
            var p = eye.parentNode.querySelector('input'), show = p.type === 'password';
            p.type = show ? 'text' : 'password';
            eye.setAttribute('aria-pressed', show);
            p.focus();
        });
    });
</script>
</body>
</html>
