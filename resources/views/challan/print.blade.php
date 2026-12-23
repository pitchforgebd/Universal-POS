{{-- A4 delivery challan. Bangla and English side by side, because the reader may use either. No prices. --}}
@php
    $contact = $sale->contact;
    $location = $sale->location;
    $address = trim(str_replace('<br>', ', ', (string) optional($location)->location_address), ' ,');
    $phones = implode(', ', array_filter([optional($location)->mobile, optional($location)->alternate_number]));
    $customer = ! empty($contact) && ! $contact->is_default ? implode(', ', array_filter([$contact->supplier_business_name, $contact->name])) : '';
    $logo = ! empty($business->logo) && file_exists(public_path('uploads/business_logos/'.$business->logo)) ? asset('uploads/business_logos/'.$business->logo) : null;
    $total_text = collect($totals)->map(function ($qty, $unit) use ($number) { return trim($number($qty).' '.$unit); })->implode(' + ');
@endphp
<style>
    .chl { font-family: 'Nirmala UI', 'Kalpurush', 'SolaimanLipi', 'Noto Sans Bengali', 'Figtree', sans-serif; color: #000; font-size: 13px; line-height: 1.5; }
    .chl + .chl { page-break-before: always; break-before: page; }
    .chl table { width: 100%; border-collapse: collapse; }
    .chl p { margin: 0; }
    .chl .c-head td { vertical-align: top; padding: 0; }
    .chl .c-logo { width: 1%; padding-right: 14px !important; }
    .chl .c-logo img { max-height: 64px; max-width: 150px; }
    .chl .c-shop { font-size: 21px; font-weight: 700; line-height: 1.25; }
    .chl .c-title { text-align: right; white-space: nowrap; }
    .chl .c-title b { font-size: 22px; line-height: 1.25; }
    .chl .c-copy { display: inline-block; border: 1px solid #000; padding: 1px 10px; margin-top: 4px; font-size: 12px; }
    .chl .c-info { margin: 14px 0; border-top: 2px solid #000; border-bottom: 1px solid #000; }
    .chl .c-info > tbody > tr > td { width: 50%; vertical-align: top; padding: 8px 0; }
    .chl .c-info > tbody > tr > td + td { padding-left: 20px; }
    .chl .c-kv td { padding: 1px 0; vertical-align: top; }
    .chl .c-kv td:first-child { width: 128px; padding-right: 8px; }
    .chl .c-kv td:last-child { font-weight: 600; overflow-wrap: anywhere; }
    .chl .c-items th, .chl .c-items td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
    .chl .c-items th { font-weight: 700; text-align: left; background: #eee; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .chl .c-items thead { display: table-header-group; }
    .chl .c-items tr { page-break-inside: avoid; }
    .chl .c-items .r { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .chl .c-items small { font-size: 11px; }
    .chl .c-end { page-break-inside: avoid; }
    .chl .c-sign { margin-top: 64px; }
    .chl .c-sign td { width: 33.33%; text-align: center; padding: 0 14px; }
    .chl .c-sign span { display: block; border-top: 1px solid #000; padding-top: 4px; }
    .chl .c-foot { margin-top: 18px; font-size: 11px; }
</style>
@foreach($copies as $copy)
<div class="chl">
    <table class="c-head"><tr>
        @if($logo)<td class="c-logo"><img src="{{ $logo }}" alt=""></td>@endif
        <td>
            <p class="c-shop">{{ $business->name }}</p>
            @if(! empty($location) && $location->name !== $business->name)<p>{{ $location->name }}</p>@endif
            @if($address !== '')<p>{{ $address }}</p>@endif
            @if($phones !== '')<p>ফোন / Phone: {{ $phones }}</p>@endif
        </td>
        <td class="c-title">
            <b>চালান / CHALLAN</b><br>
            <span class="c-copy">{{ $copy === 'office' ? 'অফিস কপি / Office copy' : 'গ্রাহক কপি / Customer copy' }}</span>
        </td>
    </tr></table>

    <table class="c-info"><tbody><tr>
        <td><table class="c-kv">
            <tr><td>গ্রাহক / Customer</td><td>{{ $customer !== '' ? $customer : ($challan->receiver_name ?: '—') }}</td></tr>
            @if($challan->receiver_name && $challan->receiver_name !== $customer && $customer !== '')<tr><td>প্রাপক / Receiver</td><td>{{ $challan->receiver_name }}</td></tr>@endif
            @if($challan->receiver_phone)<tr><td>ফোন / Phone</td><td>{{ $challan->receiver_phone }}</td></tr>@endif
            <tr><td>ঠিকানা / Address</td><td>{!! $challan->delivery_address ? nl2br(e($challan->delivery_address)) : '—' !!}</td></tr>
        </table></td>
        <td><table class="c-kv">
            <tr><td>চালান নং / No.</td><td>{{ $challan->challan_no }}</td></tr>
            <tr><td>তারিখ / Date</td><td>{{ $challan->challan_date->format(session('business.date_format')) }}</td></tr>
            <tr><td>ইনভয়েস / Invoice</td><td>{{ $sale->invoice_no }}</td></tr>
            @if($challan->vehicle_no)<tr><td>গাড়ি নং / Vehicle</td><td>{{ $challan->vehicle_no }}</td></tr>@endif
            @if($challan->driver_name || $challan->driver_phone)<tr><td>ড্রাইভার / Driver</td><td>{{ implode(', ', array_filter([$challan->driver_name, $challan->driver_phone])) }}</td></tr>@endif
        </table></td>
    </tr></tbody></table>

    <table class="c-items">
        <thead><tr>
            <th style="width:52px;">ক্রম<br>SL</th>
            <th>পণ্যের বিবরণ<br>Description</th>
            <th class="r" style="width:130px;">পরিমাণ<br>Quantity</th>
            <th style="width:150px;">মন্তব্য<br>Remarks</th>
        </tr></thead>
        <tbody>
        @foreach($lines as $line)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $line['name'] }}@if($line['sku'] || $line['lot'])<br><small>{{ implode(' · ', array_filter([$line['sku'], $line['lot'] ? 'Lot '.$line['lot'] : null])) }}</small>@endif</td>
                <td class="r">{{ $number($line['qty']) }} {{ $line['unit'] }}</td>
                <td>{{ $line['note'] }}</td>
            </tr>
        @endforeach
            <tr>
                <td colspan="2" class="r"><b>মোট / Total</b></td>
                <td class="r"><b>{{ $total_text }}</b></td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <div class="c-end">
        @if($challan->note)<p style="margin-top:10px;"><b>নোট / Note:</b> {{ $challan->note }}</p>@endif
        <p style="margin-top:12px;">উপরের পণ্য গুনে, ভালো অবস্থায় বুঝে পেলাম।<br>Received the above goods in good condition.</p>
        <table class="c-sign"><tr>
            <td><span>প্রাপকের স্বাক্ষর ও তারিখ<br>Received by, date</span></td>
            <td><span>ডেলিভারিদাতার স্বাক্ষর<br>Delivered by</span></td>
            <td><span>কর্তৃপক্ষের স্বাক্ষর<br>Authorised by</span></td>
        </tr></table>
        <p class="c-foot">এটি পণ্য সরবরাহের চালান, মূসক-৬.৩ (কর চালানপত্র) নয়। / This is a delivery challan, not a Mushak-6.3 VAT invoice.</p>
    </div>
</div>
@endforeach
