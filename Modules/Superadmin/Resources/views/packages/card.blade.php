{{-- $package, $permission_formatted, $mode: admin or subscriber --}}
@php use Modules\Superadmin\Utils\FeeUtil; $period = ($package->interval_count > 1 ? $package->interval_count . ' ' : '') . __('superadmin::saas.unit_' . $package->interval . ($package->interval_count > 1 ? '' : '_one')); @endphp
<article class="sc-panel sc-plan">
    <div class="sc-plan-top">
        <h2>{{ $package->name }}</h2>
        <span class="sc-actions" style="gap:4px">
            @if ($package->mark_package_as_popular)<span class="sc-chip sc-chip--expiring">@lang('superadmin::lang.popular')</span>@endif
            @if ($mode == 'admin')
                @if ($package->is_private)<span class="sc-chip">@lang('superadmin::saas.hidden_package')</span>@endif
                <span class="sc-chip {{ $package->is_active ? 'sc-chip--active' : '' }}">{{ $package->is_active ? __('superadmin::lang.active') : __('superadmin::lang.inactive') }}</span>
            @endif
        </span>
    </div>
    @if ($package->price > 0)
        <p class="sc-plan-price">{{ FeeUtil::money($package->price) }}</p><span class="sc-sub">@lang('superadmin::saas.per_period', ['period' => $period])</span>
    @else
        <p class="sc-plan-price" style="font-family:inherit;font-size:20px">@lang('superadmin::saas.' . ($mode == 'admin' ? 'no_price' : 'ask_price'))</p><span class="sc-sub">{{ ($package->interval_count > 1 ? '' : '1 ') . $period }}</span>
    @endif
    <ul>
        @foreach (['location_count' => __('superadmin::saas.locations'), 'user_count' => __('superadmin::saas.users'), 'product_count' => __('superadmin::saas.products'), 'invoice_count' => __('superadmin::lang.invoices')] as $f => $label)
            <li>{{ $package->$f == 0 ? __('superadmin::lang.unlimited') : $package->$f }} {{ $label }}</li>
        @endforeach
        @foreach ((array) $package->custom_permissions as $permission => $value)
            @isset($permission_formatted[$permission])<li>{{ $permission_formatted[$permission] }}</li>@endisset
        @endforeach
        @if ($package->trial_days)<li>{{ $package->trial_days }} @lang('superadmin::lang.trial_days')</li>@endif
    </ul>
    @if ($mode == 'admin')
        <p class="sc-help" style="margin:0 0 14px">{{ $package->shops == 0 ? __('superadmin::saas.no_shop_on_it') : ($package->shops == 1 ? __('superadmin::saas.shop_on_it') : __('superadmin::saas.shops_on_it', ['count' => $package->shops])) }}</p>
        <div class="sc-plan-foot">
            <a class="sc-btn sc-btn--sm" href="{{ url('superadmin/packages/' . $package->id . '/edit') }}">@include('superadmin::layouts.partials.icon', ['name' => 'edit']) @lang('superadmin::saas.edit')</a>
            <form method="post" action="{{ url('superadmin/packages/' . $package->id) }}" class="sc-inline" data-confirm="@lang('superadmin::saas.delete_package_confirm')">@csrf @method('delete')<button class="sc-btn sc-btn--sm sc-btn--danger">@include('superadmin::layouts.partials.icon', ['name' => 'trash']) @lang('superadmin::saas.delete')</button></form>
        </div>
    @else
        <div class="sc-plan-foot">
            @if ($package->enable_custom_link)
                <a class="sc-btn sc-btn--primary" href="{{ $package->custom_link }}">{{ $package->custom_link_text }}</a>
            @else
                <a class="sc-btn sc-btn--primary" href="{{ action([\Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'pay'], [$package->id]) }}">{{ $package->price > 0 ? __('superadmin::lang.pay_and_subscribe') : __('superadmin::saas.request_plan') }}</a>
            @endif
        </div>
    @endif
</article>
