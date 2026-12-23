@php use Modules\Superadmin\Utils\FeeUtil; @endphp
@if ($rows->isEmpty())
    <p class="sc-empty">{{ $empty }}</p>
@else
    <table class="sc-table">
        <thead><tr>
            <th>@lang('superadmin::saas.shop')</th>
            <th>@lang('superadmin::saas.valid_until')</th>
            <th class="sc-r">@lang('superadmin::saas.fee_due')</th>
            <th></th>
        </tr></thead>
        <tbody>
            @foreach ($rows as $r)
                <tr>
                    <td><a class="sc-shop" href="{{ url('superadmin/business/' . $r->id) }}">{{ $r->name }}</a><span class="sc-sub">{{ $r->owner_name }}{{ $r->mobile ? ' · ' . $r->mobile : '' }}</span></td>
                    <td>@include('superadmin::business.partials.valid_until')</td>
                    <td class="sc-r">
                        @if ($r->due > 0)
                            @include('superadmin::fees.due_cell')
                        @else
                            <span class="sc-sub">@lang('superadmin::saas.nothing_due')</span>
                        @endif
                    </td>
                    <td>@include('superadmin::business.partials.row_actions', ['wa' => FeeUtil::whatsappLink($r->mobile, app(FeeUtil::class)->reminderText($r))])</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
