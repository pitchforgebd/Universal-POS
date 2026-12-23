<div class="sc-row-actions">
    @can('saas.fees')
    @if ($r->due > 0)
        <button type="button" class="sc-btn sc-btn--sm btn-modal" data-href="{{ url('superadmin/fees/' . $r->id . '/receive') }}" data-container=".view_modal">@lang('superadmin::saas.receive_fee')</button>
    @else
        <button type="button" class="sc-btn sc-btn--sm btn-modal" data-href="{{ action([\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController::class, 'create'], ['business_id' => $r->id]) }}" data-container=".view_modal">{{ $r->end_date ? __('superadmin::saas.renew') : __('superadmin::saas.give_plan') }}</button>
    @endif
    @if ($wa && ($r->due > 0 || $r->end_date === null || $r->days_left <= 30))
        <a class="sc-btn sc-btn--sm sc-btn--wa" href="{{ $wa }}" target="_blank" rel="noopener" title="@lang('superadmin::saas.remind_whatsapp')" aria-label="@lang('superadmin::saas.remind_whatsapp')">@include('superadmin::layouts.partials.icon', ['name' => 'whatsapp'])</a>
    @endif
    @endcan
    <a class="sc-btn sc-btn--sm" href="{{ url('superadmin/business/' . $r->id) }}">@lang('superadmin::saas.open')</a>
</div>
