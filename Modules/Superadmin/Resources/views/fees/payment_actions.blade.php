<div class="sc-row-actions">
    <a class="sc-btn sc-btn--sm" href="{{ url('superadmin/fees/payments/' . $p->id . '/receipt') }}" target="_blank" rel="noopener">@include('superadmin::layouts.partials.icon', ['name' => 'print']) @lang('superadmin::saas.receipt')</a>
    @can('saas.owner')<form method="post" action="{{ url('superadmin/fees/payments/' . $p->id) }}" class="sc-inline" data-confirm="@lang('superadmin::saas.remove_payment_confirm')">@csrf @method('delete')<button class="sc-btn sc-btn--sm sc-btn--danger" title="@lang('superadmin::saas.remove')" aria-label="@lang('superadmin::saas.remove')">@include('superadmin::layouts.partials.icon', ['name' => 'trash'])</button></form>@endcan
</div>
