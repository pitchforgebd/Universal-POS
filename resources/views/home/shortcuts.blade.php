{{-- Quick links at the top of the dashboard. Each one follows the same rule as its sidebar menu item. --}}
@php
    $bkUser = auth()->user();
    $bkMods = session('business.enabled_modules') ?: [];
    $bkOn = function ($module) use ($bkMods) {
        return in_array($module, $bkMods);
    };
    $bkShortcuts = array_filter([
        ['cash-register', __('sale.pos_sale'), url('pos/create'), $bkOn('pos_sale') && $bkUser->can('sell.create')],
        ['note-pencil', __('sale.add_sale'), url('sells/create'), $bkOn('add_sale') && $bkUser->can('direct_sell.access')],
        ['package', __('product.add_product'), url('products/create'), $bkUser->can('product.create')],
        ['shopping-cart', __('purchase.add_purchase'), url('purchases/create'), $bkOn('purchases') && $bkUser->can('purchase.create')],
        ['wallet', __('expense.add_expense'), url('expenses/create'), $bkOn('expenses') && $bkUser->can('expense.add')],
        ['users-three', __('report.customer'), url('contacts?type=customer'), $bkUser->can('customer.view') || $bkUser->can('customer.view_own')],
        ['truck', __('challan.challans'), url('challans'), \App\Http\Controllers\ChallanController::allowed()],
        ['chart-bar', __('report.stock_report'), url('reports/stock-report'), $bkUser->can('stock_report.view')],
    ], function ($shortcut) {
        return $shortcut[3];
    });
@endphp
@if (!empty($bkShortcuts))
    <nav class="bk-shortcuts" aria-label="{{ __('home.shortcuts') }}">
        @foreach ($bkShortcuts as [$bkIcon, $bkLabel, $bkUrl])
            <a href="{{ $bkUrl }}" class="bk-shortcut">
                {!! bk_icon($bkIcon, '') !!}
                <span>{{ $bkLabel }}</span>
            </a>
        @endforeach
    </nav>
@endif
