{{-- Elegant: blue headings, prices before VAT with VAT added in the totals. --}}
@include('sale_pos.receipts.partial.a4', [
    'theme' => 'accent',
    'before_tax' => true,
    'columns' => ['sl', 'name', 'code', 'qty', 'price', 'net_price', 'discount', 'total_before_tax'],
])
