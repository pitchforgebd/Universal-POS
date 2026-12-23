@if ($r->end_date)
    {{ \Modules\Superadmin\Utils\FeeUtil::date($r->end_date) }}
    <span class="sc-sub {{ $r->days_left < 0 ? 'sc-neg' : '' }}">@include('superadmin::business.partials.days', ['days' => $r->days_left])</span>
    @if ($r->days_left < 0 && ($scUntil = app(\Modules\Superadmin\Utils\FeeUtil::class)->sellsUntil($r)))<span class="sc-sub">@lang('superadmin::saas.sells_until', ['date' => \Modules\Superadmin\Utils\FeeUtil::date($scUntil)])</span>@endif
@else
    <span class="sc-sub">@lang('superadmin::saas.no_package')</span>
@endif
