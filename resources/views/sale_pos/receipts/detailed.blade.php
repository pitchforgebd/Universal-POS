{{-- Detailed: every price step of each line in its own column. --}}
@include('sale_pos.receipts.partial.a4', [
    'theme' => 'grid',
    'columns' => ['sl', 'name', 'code', 'qty', 'price', 'discount_always', 'unit_tax', 'price_inc', 'total'],
])
