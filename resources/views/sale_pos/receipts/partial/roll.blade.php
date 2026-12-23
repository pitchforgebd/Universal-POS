{{--
    Shared thermal receipt. $width : 80 or 58 (mm paper).
    Each item takes two lines: the name on its own, then quantity x price and the line total.
    That keeps long Bangla names readable on narrow paper.
--}}
@php
    $rd = $receipt_details;
    $doc = new \App\Utils\ReceiptPresenter($rd);
    $prices = empty($rd->hide_price);
    $text = \App\Utils\ReceiptPresenter::class;
@endphp
<style>
    .roll { font-family: 'BkTaka', 'Figtree', 'Nirmala UI', 'Kalpurush', 'SolaimanLipi', 'Noto Sans Bengali', Arial, sans-serif; color: #000; font-size: 13px; line-height: 1.4; font-weight: 500; font-variant-numeric: tabular-nums; max-width: 80mm; margin: 0 auto; overflow-wrap: anywhere; }
    .roll * { font-family: inherit; color: #000 !important; }
    .roll p { margin: 0; }
    .roll b, .roll strong { font-weight: 700; }
    .roll table { width: 100%; border-collapse: collapse; background: none; }
    .roll td, .roll th { padding: 1px 0; vertical-align: top; text-align: left; font-weight: inherit; }
    .roll .n { text-align: right; white-space: nowrap; padding-left: 8px; }
    .roll small { font-size: 11px; line-height: 1.35; }
    .roll small p { display: inline; }
    .roll .r-center { text-align: center; }
    .roll .r-center img, .roll .r-codes img { display: block; margin: 0 auto 6px; width: auto; max-width: 100%; }
    .roll .r-center img { max-height: 90px; }
    .roll .r-shop { font-size: 19px; font-weight: 700; line-height: 1.25; }
    .roll .r-title { margin-top: 6px; font-size: 15px; font-weight: 700; }
    .roll .r-block { margin-top: 6px; padding-top: 6px; border-top: 1px dashed #000; }
    .roll .r-meta td:last-child { text-align: right; padding-left: 8px; }
    .roll .r-items { margin-top: 6px; }
    .roll .r-items th { padding: 4px 0; border-top: 1px solid #000; border-bottom: 1px solid #000; font-weight: 700; }
    .roll .r-items tr { page-break-inside: avoid; break-inside: avoid; }
    .roll .r-items .r-name { padding-top: 5px; font-weight: 700; }
    .roll .r-items .r-name small { display: block; font-weight: 500; }
    .roll .r-items .r-calc td { padding: 0 0 5px; border-bottom: 1px dashed #000; }
    .roll .r-items .r-calc small { display: block; }
    .roll .r-items .r-modifier .r-name { font-weight: 500; }
    .roll .r-items tbody:last-child .r-calc:last-child td { border-bottom: 1px solid #000; }
    .roll .r-totals { margin-top: 6px; }
    .roll .r-totals .r-grand td { padding: 5px 0; font-size: 17px; font-weight: 700; border-top: 1px solid #000; border-bottom: 1px solid #000; }
    .roll .r-totals .r-grand + tr td { padding-top: 5px; }
    .roll .r-strong td { font-weight: 700; }
    .roll .r-codes { margin-top: 10px; text-align: center; }
    .roll .r-foot { margin-top: 10px; text-align: center; }
    .roll-58 { font-size: 12px; max-width: 58mm; }
    .roll-58 .r-shop { font-size: 17px; }
    .roll-58 .r-totals .r-grand td { font-size: 15px; }
    @media print { .roll { max-width: 100%; } }
</style>
<div class="roll roll-{{ $width }}">
    @if(! empty($rd->letter_head))
        <div class="r-center"><img style="width:100%; max-height:none;" src="{{ $rd->letter_head }}" alt=""></div>
    @else
        <div class="r-center">
            @if(! empty($rd->logo))<img src="{{ $rd->logo }}" alt="">@endif
            @if(! empty($rd->header_text))<div>{!! $rd->header_text !!}</div>@endif
            @if(! empty($rd->display_name))<p class="r-shop">{{ $rd->display_name }}</p>@endif
            @if(! empty($rd->address))<p>{!! $rd->address !!}</p>@endif
            @if(! empty($rd->contact))<p>{!! $rd->contact !!}</p>@endif
            @if(! empty($rd->website))<p>{{ $rd->website }}</p>@endif
            @if(! empty($rd->location_custom_fields))<p>{{ $rd->location_custom_fields }}</p>@endif
            @foreach($doc->subHeadings() as $sub_heading)<p>{{ $sub_heading }}</p>@endforeach
            @foreach($doc->taxNumbers() as $row)<p>{!! $row['label'] !!}: <b>{!! $row['value'] !!}</b></p>@endforeach
        </div>
    @endif
    @if(! empty($rd->invoice_heading))<p class="r-title r-center">{!! $rd->invoice_heading !!}</p>@endif

    <div class="r-block"><table class="r-meta">
        @foreach($doc->meta() as $row)
            <tr class="{{ $row['type'] === 'strong' ? 'r-strong' : '' }}"><td>{!! $row['label'] !!}</td><td>{!! $row['value'] !!}</td></tr>
        @endforeach
    </table></div>

    @if(! empty($rd->customer_label) || ! empty($rd->customer_info) || count($doc->customer()) || ! empty($rd->customer_custom_fields))
        <div class="r-block">
            @if(! empty($rd->customer_label))<p><b>{{ $text::label($rd->customer_label) }}</b></p>@endif
            @if(! empty($rd->customer_info))<div>{!! $rd->customer_info !!}</div>@endif
            @if(count($doc->customer()))
                <table class="r-meta">@foreach($doc->customer() as $row)<tr><td>{!! $row['label'] !!}</td><td>{!! $row['value'] !!}</td></tr>@endforeach</table>
            @endif
            @if(! empty($rd->customer_custom_fields))<p>{!! $rd->customer_custom_fields !!}</p>@endif
        </div>
    @endif

    <table class="r-items">
        <thead><tr>
            <th>{!! $rd->table_product_label !!}</th>
            <th class="n">{!! $prices ? $rd->table_subtotal_label : $rd->table_qty_label !!}</th>
        </tr></thead>
        <tbody>
        @foreach($rd->lines as $line)
            <tr><td colspan="2" class="r-name">{{ $loop->iteration }}. {{ $text::itemName($line) }}
                @foreach($doc->itemNotes($line) as $note)<small>{!! $note !!}</small>@endforeach
            </td></tr>
            <tr class="r-calc">
                @if($prices)
                    <td>{{ $line['quantity'] }} {{ $line['units'] }} × {{ $line['unit_price_before_discount'] ?? $line['unit_price'] }}
                        @if($text::unitTax($line) !== '')<small>{{ $text::unitTax($line) }}</small>@endif
                        @if($text::itemDiscount($line) !== '')<small>{{ $text::label($rd->item_discount_label ?? '') ?: $text::label($rd->line_discount_label ?? '') }}: {{ $text::itemDiscount($line) }}</small>@endif
                        @if(! empty($rd->discounted_unit_price_label))<small>{{ $text::label($rd->discounted_unit_price_label) }}: {{ $line['unit_price_inc_tax'] }}</small>@endif
                        @if($doc->hasBaseUnit($line))<small>{{ $text::baseUnitQuantity($line) }}</small>@endif
                    </td>
                    <td class="n"><b>{{ $line['line_total'] }}</b></td>
                @else
                    <td>@if($doc->hasBaseUnit($line))<small>{{ $text::baseUnitQuantity($line) }}</small>@endif</td>
                    <td class="n">{{ $line['quantity'] }} {{ $line['units'] }}</td>
                @endif
            </tr>
            @foreach($line['modifiers'] ?? [] as $modifier)
                <tr class="r-modifier"><td colspan="2" class="r-name">+ {{ $text::itemName($modifier) }}
                    @foreach($doc->itemNotes($modifier) as $note)<small>{!! $note !!}</small>@endforeach
                </td></tr>
                <tr class="r-calc">
                    <td>{{ $modifier['quantity'] }} {{ $modifier['units'] }}@if($prices) × {{ $modifier['unit_price_inc_tax'] }}@endif</td>
                    <td class="n">@if($prices){{ $modifier['line_total'] }}@endif</td>
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table>

    <table class="r-totals">
        @foreach($doc->counts() as $row)<tr><td>{!! $row['label'] !!}</td><td class="n">{!! $row['value'] !!}</td></tr>@endforeach
        @if($prices)
            @foreach($doc->totals() as $row)<tr><td>{!! $row['label'] !!}</td><td class="n">{!! $row['value'] !!}</td></tr>@endforeach
            <tr class="r-grand"><td>{!! $text::label($rd->total_label) !!}</td><td class="n">{{ $rd->total }}</td></tr>
            @foreach($doc->balance() as $row)
                <tr class="{{ $row['type'] === 'strong' ? 'r-strong' : '' }}"><td>{!! $row['label'] !!}</td><td class="n">{!! $row['value'] !!}</td></tr>
            @endforeach
        @endif
    </table>
    @if($prices && ! empty($rd->total_in_words))<p class="r-block">{{ ucfirst($rd->total_in_words) }}</p>@endif

    @if($prices && ! empty($rd->tax_summary_label) && ! empty($rd->taxes))
        <div class="r-block">
            <p><b>{{ $rd->tax_summary_label }}</b></p>
            <table>@foreach($doc->taxes() as $row)<tr><td>{!! $row['label'] !!}</td><td class="n">{!! $row['value'] !!}</td></tr>@endforeach</table>
        </div>
    @endif

    @if(! empty($rd->additional_notes))<p class="r-block">{!! nl2br($rd->additional_notes) !!}</p>@endif

    @if($rd->show_barcode || ($rd->show_qr_code && ! empty($rd->qr_code_text)))
        <div class="r-codes">
            @if($rd->show_barcode)<img src="data:image/png;base64,{{ DNS1D::getBarcodePNG($rd->invoice_no, 'C128', 2, 30, [0, 0, 0], true) }}" alt="">@endif
            @if($rd->show_qr_code && ! empty($rd->qr_code_text))<img src="data:image/png;base64,{{ DNS2D::getBarcodePNG($rd->qr_code_text, 'QRCODE', 3, 3, [0, 0, 0]) }}" alt="">@endif
        </div>
    @endif
    @if(! empty($rd->footer_text))<div class="r-foot">{!! $rd->footer_text !!}</div>@endif
</div>
