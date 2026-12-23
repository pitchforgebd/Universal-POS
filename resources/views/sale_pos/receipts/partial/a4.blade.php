{{--
    Shared A4 invoice. Used by classic, elegant, detailed and columnize-taxes.
    $theme : plain | accent | grid
    $columns : which item columns to print, in order
    $before_tax : prices listed before VAT, VAT added in the totals
--}}
@php
    $rd = $receipt_details;
    $doc = new \App\Utils\ReceiptPresenter($rd);
    $before_tax = $before_tax ?? false;
    $show_code = ! empty($rd->show_cat_code) && $rd->show_cat_code == 1;
    $symbol = $rd->currency['symbol'] ?? '';
    $sums = ['taxable' => 0, 'tax' => []];

    // VAT of one line under one tax heading: [amount, percent] pairs
    $line_taxes = function ($line, $heading) {
        $found = [];
        if (! empty($line['group_tax_details'])) {
            foreach ($line['group_tax_details'] as $tax) {
                if (strpos($tax['name'], $heading) !== false) {
                    $found[] = [$tax['calculated_tax'], $tax['amount']];
                }
            }
        } elseif (! empty($line['tax_name']) && strpos($line['tax_name'], $heading) !== false) {
            $found[] = [$line['tax_unformatted'] * $line['quantity_uf'], $line['tax_percent']];
        }

        return $found;
    };

    $columns = array_values(array_filter($columns, function ($column) use ($rd, $show_code) {
        if ($column === 'code') return $show_code;
        if ($column === 'net_price') return ! empty($rd->discounted_unit_price_label);
        if ($column === 'discount') return ! empty($rd->item_discount_label);
        if ($column === 'taxes') return ! empty($rd->table_tax_headings);
        return true;
    }));
    $dense = count($columns) + (in_array('taxes', $columns) ? count($rd->table_tax_headings) - 1 : 0) > 7;
@endphp
@include('sale_pos.receipts.partial.a4_style')
<div class="inv inv-{{ $theme }} @if($dense) inv-dense @endif">
    @if(! empty($rd->letter_head))
        <img class="i-letterhead" src="{{ $rd->letter_head }}" alt="">
    @endif
    @if(empty($rd->letter_head) && ! empty($rd->header_text))
        <div class="i-headertext">{!! $rd->header_text !!}</div>
    @endif

    <table class="i-head"><tr>
        @if(empty($rd->letter_head))
            @if(! empty($rd->logo))<td class="i-logo"><img src="{{ $rd->logo }}" alt=""></td>@endif
            <td class="i-seller">
                @if(! empty($rd->display_name))<p class="i-shop">{{ $rd->display_name }}</p>@endif
                @foreach($doc->subHeadings() as $sub_heading)<p>{{ $sub_heading }}</p>@endforeach
                @if(! empty($rd->address))<p>{!! $rd->address !!}</p>@endif
                @if(! empty($rd->contact))<p>{!! $rd->contact !!}</p>@endif
                @if(! empty($rd->website))<p>{{ $rd->website }}</p>@endif
                @if(! empty($rd->location_custom_fields))<p>{{ $rd->location_custom_fields }}</p>@endif
                @foreach($doc->taxNumbers() as $row)<p>{!! $row['label'] !!}: <b>{!! $row['value'] !!}</b></p>@endforeach
            </td>
        @endif
        @if(! empty($rd->invoice_heading))
            <td class="i-title">{!! $rd->invoice_heading !!}</td>
        @endif
    </tr></table>

    <table class="i-info"><tr>
        <td class="i-party">
            @if(! empty($rd->customer_label))<p class="i-label">{{ \App\Utils\ReceiptPresenter::label($rd->customer_label) }}</p>@endif
            @if(! empty($rd->customer_info))<div class="i-customer">{!! $rd->customer_info !!}</div>@endif
            @foreach($doc->customer() as $row)<p>{!! $row['label'] !!}: <b>{!! $row['value'] !!}</b></p>@endforeach
            @if(! empty($rd->customer_custom_fields))<p>{!! $rd->customer_custom_fields !!}</p>@endif
        </td>
        <td class="i-meta"><table>
            @foreach($doc->meta() as $row)
                <tr><td>{!! $row['label'] !!}</td><td>@if($row['type'] === 'strong')<b>{!! $row['value'] !!}</b>@else{!! $row['value'] !!}@endif</td></tr>
            @endforeach
        </table></td>
    </tr></table>

    @if(! empty($rd->repair_checklist_label) || ! empty($rd->checked_repair_checklist))
        <div class="row">@includeIf('sale_pos.receipts.partial.common_repair_invoice')</div>
    @endif

    <table class="i-items">
        <thead>
            {{-- on long invoices each printed page says which invoice it belongs to --}}
            @if(count($rd->lines) > 14)
                <tr class="i-running"><td colspan="30">{!! $rd->invoice_no_prefix !!} {{ $rd->invoice_no }}</td></tr>
            @endif
            <tr>
            @foreach($columns as $column)
                @switch($column)
                    @case('sl')<th class="i-sl">#</th>@break
                    @case('name')<th class="i-name">{!! $rd->table_product_label !!}</th>@break
                    @case('code')<th>{!! $rd->cat_code_label !!}</th>@break
                    @case('qty')<th class="n">{!! $rd->table_qty_label !!}</th>@break
                    @case('price')<th class="n">{!! $rd->table_unit_price_label !!}</th>@break
                    @case('net_price')<th class="n">{!! $rd->discounted_unit_price_label !!}</th>@break
                    @case('discount')<th class="n">{!! $rd->item_discount_label !!}</th>@break
                    @case('discount_always')<th class="n">{!! $rd->line_discount_label !!}</th>@break
                    @case('unit_tax')<th class="n">{!! $rd->line_tax_label !!}</th>@break
                    @case('price_inc')<th class="n">{!! $rd->table_unit_price_label !!} <small>(@lang('product.inc_of_tax'))</small></th>@break
                    @case('taxable')<th class="n">Taxable Value <small>({{ $symbol }})</small></th>@break
                    @case('taxes')
                        @foreach($rd->table_tax_headings as $heading)<th class="n">{{ $heading }} <small>({{ $symbol }})</small></th>@endforeach
                        @break
                    @case('total')@case('total_before_tax')<th class="n">{!! $rd->table_subtotal_label !!}</th>@break
                @endswitch
            @endforeach
            </tr>
        </thead>
        <tbody>
        @foreach($rd->lines as $line)
            <tr>
            @foreach($columns as $column)
                @switch($column)
                    @case('sl')<td class="i-sl">{{ $loop->parent->iteration }}</td>@break
                    @case('name')
                        <td class="i-name">
                            @if(! empty($line['image']))<img src="{{ $line['image'] }}" alt="">@endif
                            <span>{{ \App\Utils\ReceiptPresenter::itemName($line) }}</span>
                            @foreach($doc->itemNotes($line, ! $show_code) as $note)<small>{!! $note !!}</small>@endforeach
                        </td>
                        @break
                    @case('code')<td>{{ $line['cat_code'] ?? '' }}</td>@break
                    @case('qty')
                        <td class="n">{{ $line['quantity'] }} {{ $line['units'] }}
                            @if($doc->hasBaseUnit($line))<small>{{ \App\Utils\ReceiptPresenter::baseUnitQuantity($line) }}</small>@endif
                        </td>
                        @break
                    @case('price')
                        <td class="n">{{ $line['unit_price_before_discount'] ?? $line['unit_price'] }}
                            @if(! $before_tax && ! in_array('net_price', $columns) && ! in_array('unit_tax', $columns) && ! in_array('taxable', $columns) && \App\Utils\ReceiptPresenter::unitTax($line) !== '')<small>{{ \App\Utils\ReceiptPresenter::unitTax($line) }}</small>@endif
                        </td>
                        @break
                    @case('net_price')@case('price_inc')<td class="n">{{ $line['unit_price_inc_tax'] }}</td>@break
                    @case('discount')@case('discount_always')<td class="n">{{ \App\Utils\ReceiptPresenter::itemDiscount($line) ?: '-' }}</td>@break
                    @case('unit_tax')<td class="n">{{ $line['tax'] }} <small>{{ $line['tax_name'] }}</small></td>@break
                    @case('taxable')
                        @php $taxable = $line['price_exc_tax'] ?? ($line['quantity_uf'] * $line['unit_price_uf']); $sums['taxable'] += $taxable; @endphp
                        <td class="n">{{ $doc->amount($taxable) }}</td>
                        @break
                    @case('taxes')
                        @foreach($rd->table_tax_headings as $heading)
                            <td class="n">
                                @foreach($line_taxes($line, $heading) as $tax)
                                    @php $sums['tax'][$heading] = ($sums['tax'][$heading] ?? 0) + $tax[0]; @endphp
                                    {{ $doc->amount($tax[0]) }}<small>{{ (float) $tax[1] }}%</small>
                                @endforeach
                            </td>
                        @endforeach
                        @break
                    @case('total')<td class="n">{{ $line['line_total'] }}</td>@break
                    @case('total_before_tax')<td class="n">{{ $line['line_total_exc_tax'] ?? $line['line_total'] }}</td>@break
                @endswitch
            @endforeach
            </tr>
            @foreach($line['modifiers'] ?? [] as $modifier)
                <tr class="i-modifier">
                @foreach($columns as $column)
                    @switch($column)
                        @case('name')
                            <td class="i-name"><span>+ {{ \App\Utils\ReceiptPresenter::itemName($modifier) }}</span>
                                @foreach($doc->itemNotes($modifier, ! $show_code) as $note)<small>{!! $note !!}</small>@endforeach
                            </td>
                            @break
                        @case('code')<td>{{ $modifier['cat_code'] ?? '' }}</td>@break
                        @case('qty')<td class="n">{{ $modifier['quantity'] }} {{ $modifier['units'] }}</td>@break
                        @case('price')<td class="n">{{ $theme === 'plain' ? $modifier['unit_price_inc_tax'] : $modifier['unit_price_exc_tax'] }}</td>@break
                        @case('net_price')@case('price_inc')<td class="n">{{ $modifier['unit_price_inc_tax'] }}</td>@break
                        @case('taxes')@foreach($rd->table_tax_headings as $heading)<td></td>@endforeach @break
                        @case('total')@case('total_before_tax')<td class="n">{{ $modifier['line_total'] }}</td>@break
                        @default<td></td>
                    @endswitch
                @endforeach
                </tr>
            @endforeach
        @endforeach
        @if(in_array('taxable', $columns))
            <tr class="i-sum">
                <td colspan="{{ array_search('taxable', $columns) }}" class="n">{{ \App\Utils\ReceiptPresenter::label($rd->total_label) }}</td>
                <td class="n">{{ $doc->amount($sums['taxable']) }}</td>
                @if(in_array('taxes', $columns))
                    @foreach($rd->table_tax_headings as $heading)<td class="n">{{ $doc->amount($sums['tax'][$heading] ?? 0) }}</td>@endforeach
                @endif
                <td class="n">{{ $doc->amount($rd->subtotal_unformatted ?? 0) }}</td>
            </tr>
        @endif
        </tbody>
    </table>

    <div class="i-end">
        <table class="i-close"><tr>
            <td class="i-left">
                @if(! empty($rd->total_in_words))<p class="i-words">{{ $rd->total_in_words }}</p>@endif
                @if(empty($rd->hide_price) && ! empty($rd->tax_summary_label) && ! empty($rd->taxes))
                    <table class="i-taxes">
                        <tr><td colspan="2" class="i-label">{{ $rd->tax_summary_label }}</td></tr>
                        @foreach($doc->taxes() as $row)<tr><td>{!! $row['label'] !!}</td><td class="n">{!! $row['value'] !!}</td></tr>@endforeach
                    </table>
                @endif
                @if(! empty($rd->additional_notes))<p class="i-notes">{!! nl2br($rd->additional_notes) !!}</p>@endif
                @if($rd->show_barcode || ($rd->show_qr_code && ! empty($rd->qr_code_text)))
                    <div class="i-codes">
                        @if($rd->show_qr_code && ! empty($rd->qr_code_text))<img src="data:image/png;base64,{{ DNS2D::getBarcodePNG($rd->qr_code_text, 'QRCODE', 3, 3, [0, 0, 0]) }}" alt="">@endif
                        @if($rd->show_barcode)<img src="data:image/png;base64,{{ DNS1D::getBarcodePNG($rd->invoice_no, 'C128', 2, 30, [0, 0, 0], true) }}" alt="">@endif
                    </div>
                @endif
            </td>
            <td class="i-right"><table class="i-totals">
                @foreach(array_merge($doc->counts(), $doc->totals($before_tax)) as $row)
                    <tr><td>{!! $row['label'] !!}</td><td class="n">{!! $row['value'] !!}</td></tr>
                @endforeach
                <tr class="i-grand"><td>{!! \App\Utils\ReceiptPresenter::label($rd->total_label) !!}</td><td class="n">{{ $rd->total }}</td></tr>
                @foreach($doc->balance() as $row)
                    <tr class="{{ $row['type'] === 'strong' ? 'i-strong' : '' }}"><td>{!! $row['label'] !!}</td><td class="n">{!! $row['value'] !!}</td></tr>
                @endforeach
            </table></td>
        </tr></table>

        <table class="i-sign"><tr>
            <td><span>@lang('lang_v1.customer_signature')</span></td>
            <td></td>
            <td><span>@lang('lang_v1.authorized_signatory')</span></td>
        </tr></table>

        @if(! empty($rd->footer_text))<div class="i-foot">{!! $rd->footer_text !!}</div>@endif
    </div>
</div>
