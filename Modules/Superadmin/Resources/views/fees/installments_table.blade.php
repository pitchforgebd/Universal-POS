{{-- $installments from FeeUtil::installments() --}}
@php use Modules\Superadmin\Utils\FeeUtil; @endphp
<table class="sc-table">
    <thead><tr><th>@lang('superadmin::saas.pay_by')</th><th class="sc-r">@lang('superadmin::saas.amount')</th><th class="sc-r">@lang('superadmin::saas.status')</th></tr></thead>
    <tbody>
        @foreach ($installments as $p)
            <tr>
                <td>{{ FeeUtil::date($p->due_date) }}</td>
                <td class="sc-r sc-num">{{ FeeUtil::money($p->amount) }}@if ($p->paid > 0 && $p->left > 0)<span class="sc-sub">@lang('superadmin::saas.left_amount', ['amount' => FeeUtil::money($p->left)])</span>@endif</td>
                <td class="sc-r"><span class="sc-chip sc-chip--{{ ['paid' => 'active', 'late' => 'expired', 'open' => 'plain'][$p->state] }}">@lang('superadmin::saas.part_' . $p->state)</span></td>
            </tr>
        @endforeach
    </tbody>
</table>
