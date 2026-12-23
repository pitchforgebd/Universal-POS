{{-- Columnize taxes: one column per tax heading set in the invoice layout. --}}
@include('sale_pos.receipts.partial.a4', [
    'theme' => 'grid',
    'columns' => ['sl', 'name', 'code', 'qty', 'price', 'net_price', 'discount', 'taxable', 'taxes', 'total'],
])
