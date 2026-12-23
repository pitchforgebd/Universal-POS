@php use Modules\Superadmin\Utils\FeeUtil; $late = \Carbon\Carbon::parse($r->due_date)->diffInDays(today(), false); @endphp
<span class="sc-num sc-neg">{{ FeeUtil::money($r->due_now) }}</span>
<span class="sc-sub">{{ $late > 0 ? __('superadmin::saas.days_late', ['days' => $late]) : __('superadmin::saas.due_on', ['date' => FeeUtil::date($r->due_date)]) }}</span>
@if ($r->due - $r->due_now > 0.004)<span class="sc-sub">@lang('superadmin::saas.of_all_due', ['amount' => FeeUtil::money($r->due)])</span>@endif
