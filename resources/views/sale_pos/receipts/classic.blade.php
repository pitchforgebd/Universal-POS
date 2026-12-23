{{-- Classic: black ink only, light rules. Prints well on any A4 printer. --}}
@include('sale_pos.receipts.partial.a4', [
    'theme' => 'plain',
    'columns' => ['sl', 'name', 'qty', 'price', 'net_price', 'discount', 'total'],
])
