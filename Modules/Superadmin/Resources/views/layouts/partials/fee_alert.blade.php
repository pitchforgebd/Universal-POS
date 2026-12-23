@include('superadmin::layouts.partials.notices')
{{-- Fee alert for the shop: the owner sees every alert, staff only hear about an ended plan. --}}
@php
    $scUser = auth()->user();
    $scAlert = null;
    if ($scUser && $scUser->user_type != 'user_customer') {
        $scAlert = app(\Modules\Superadmin\Utils\FeeUtil::class)->alertFor($scUser->business_id);
        $scPayer = $scUser->can('superadmin.access_package_subscriptions');
        if ($scAlert && ! $scPayer && $scAlert['kind'] != 'expired') {
            $scAlert = null;
        }
        $scPhone = \App\System::getProperty('support_phone');
    }
@endphp
@if ($scAlert)
    <div class="sc-alert sc-alert--{{ $scAlert['kind'] }} no-print" role="alert">
        @include('superadmin::layouts.partials.icon', ['name' => 'alert'])
        <p>{{ \Modules\Superadmin\Utils\FeeUtil::alertText($scAlert) }} @if (! $scPayer) @lang('superadmin::saas.alert_staff') @endif</p>
        @if ($scPayer)
            @if ($scPhone)<a class="sc-btn sc-btn--sm" href="tel:{{ preg_replace('/[^0-9+]/', '', $scPhone) }}">@include('superadmin::layouts.partials.icon', ['name' => 'phone']) @lang('superadmin::saas.call_support', ['phone' => $scPhone])</a>@endif
            @if (request()->segment(1) != 'subscription')<a class="sc-btn sc-btn--sm sc-btn--primary" href="{{ url('subscription') }}">@lang('superadmin::saas.pay_now')</a>@endif
        @endif
    </div>
@endif
