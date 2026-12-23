{{--
    মূসক-৬.৩ (Mushak-6.3) — Tax invoice, VAT & SD Rules 2016, rule 40(1)(c) & (f).
    Own-format version: keeps the form name and the prescribed information.
    SD and VAT are split from tax groups by name (a sub-tax whose name contains "SD" or
    "সম্পূরক" is supplementary duty); a single tax rate is treated as VAT.
--}}
@php
    $rd = $receipt_details;
    $fmt = function ($n) { return \App\Utils\Util::sessionNumber($n); };
    $isSd = function ($name) { return preg_match('/\bSD\b|সম্পূরক/iu', (string) $name) === 1; };

    $rows = [];
    $tot = ['value' => 0, 'sd' => 0, 'vat' => 0, 'total' => 0];
    foreach ($rd->lines as $line) {
        $qty = (float) ($line['quantity_uf'] ?? 0);
        $value = (float) ($line['line_total_exc_tax_uf'] ?? 0);
        $total = (float) ($line['line_total_uf'] ?? 0);
        $sd = 0; $vat = 0; $sd_rate = null; $vat_rate = null;

        if (! empty($line['group_tax_details'])) {
            // groupTaxDetails(): 'amount' is the sub-tax rate (%), 'calculated_tax' is the money
            foreach ($line['group_tax_details'] as $t) {
                if ($isSd($t['name'] ?? '')) {
                    $sd += (float) ($t['calculated_tax'] ?? 0);
                    $sd_rate = (float) ($sd_rate ?? 0) + (float) ($t['amount'] ?? 0);
                } else {
                    $vat += (float) ($t['calculated_tax'] ?? 0);
                    $vat_rate = (float) ($vat_rate ?? 0) + (float) ($t['amount'] ?? 0);
                }
            }
        } else {
            $vat = (float) ($line['tax_unformatted'] ?? 0) * $qty;
            $vat_rate = $line['tax_percent'] ?? null;
        }

        $rows[] = [
            'name' => trim(($line['name'] ?? '').' '.($line['product_variation'] ?? '').' '.($line['variation'] ?? '')),
            'unit' => $line['units'] ?? '',
            'qty' => $qty,
            'unit_price' => $qty > 0 ? $value / $qty : 0,
            'value' => $value,
            'sd_rate' => $sd_rate,
            'sd' => $sd,
            'vat_rate' => $vat_rate,
            'vat' => $vat,
            'total' => $total,
        ];
        $tot['value'] += $value; $tot['sd'] += $sd; $tot['vat'] += $vat; $tot['total'] += $total;
    }

    $parts = explode(' ', trim((string) ($rd->invoice_date ?? '')), 2);
    $issue_date = $parts[0] ?? '';
    $issue_time = $parts[1] ?? '';
    $bin = trim((string) ($rd->tax_info1 ?? ''), " ,");
    // contact_address starts with the buyer name, which already has its own row
    $destination = preg_replace('/^\s*'.preg_quote((string) ($rd->customer_name ?? ''), '/').'\s*(<br\s*\/?>|,)?\s*/u', '', (string) ($rd->customer_info ?? ''));
    $rate = function ($r) { return $r === null || $r === '' ? '—' : rtrim(rtrim(number_format((float) $r, 2, '.', ''), '0'), '.').'%'; };
@endphp
<div class="mushak63">
    <style>
        .mushak63 { font-family: 'Nirmala UI', 'Kalpurush', 'SolaimanLipi', 'Noto Sans Bengali', 'Figtree', sans-serif; color: #000; font-size: 12px; line-height: 1.45; }
        .mushak63 .m-head { position: relative; text-align: center; margin-bottom: 10px; }
        .mushak63 .m-head p { margin: 0; }
        .mushak63 .m-form { position: absolute; right: 0; top: 0; border: 1px solid #000; padding: 4px 10px; font-weight: 600; }
        .mushak63 .m-title { font-size: 16px; font-weight: 600; margin-top: 4px !important; }
        .mushak63 .m-rule { font-size: 11px; }
        .mushak63 .m-grid { width: 100%; border-collapse: collapse; margin: 8px 0; }
        .mushak63 .m-grid td { padding: 2px 4px; vertical-align: top; }
        .mushak63 .m-label { white-space: nowrap; width: 1%; }
        .mushak63 table.m-items { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .mushak63 table.m-items th, .mushak63 table.m-items td { border: 1px solid #000; padding: 4px; vertical-align: top; }
        .mushak63 table.m-items th { font-weight: 600; text-align: center; font-size: 11px; background: #f3f3f3; }
        .mushak63 table.m-items td.n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .mushak63 table.m-items td.c { text-align: center; }
        .mushak63 table.m-items tr.m-total td { font-weight: 600; }
        .mushak63 .m-sign { margin-top: 36px; width: 100%; }
        .mushak63 .m-sign td { padding: 3px 4px; white-space: nowrap; }
        .mushak63 .m-note { font-size: 10px; margin-top: 10px; }
        @media print { .mushak63 table.m-items th { background: #f3f3f3 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
    </style>

    <div class="m-head">
        <div class="m-form">মূসক-৬.৩</div>
        <p>গণপ্রজাতন্ত্রী বাংলাদেশ সরকার</p>
        <p>জাতীয় রাজস্ব বোর্ড</p>
        <p class="m-title">কর চালানপত্র</p>
        <p class="m-rule">[বিধি ৪০ এর উপ-বিধি (১) এর দফা (গ) ও দফা (চ) দ্রষ্টব্য]</p>
    </div>

    <table class="m-grid">
        <tr>
            <td class="m-label">নিবন্ধিত ব্যক্তির নাম:</td>
            <td>{{ $rd->display_name ?? '' }}</td>
            <td class="m-label">চালানপত্র নম্বর:</td>
            <td>{{ $rd->invoice_no ?? '' }}</td>
        </tr>
        <tr>
            <td class="m-label">নিবন্ধিত ব্যক্তির বিআইএন:</td>
            <td>{{ $bin !== '' ? $bin : '____________________' }}</td>
            <td class="m-label">ইস্যুর তারিখ:</td>
            <td>{{ $issue_date }}</td>
        </tr>
        <tr>
            <td class="m-label">চালানপত্র ইস্যুর ঠিকানা:</td>
            <td>{!! strip_tags((string) ($rd->address ?? ''), '<br>') !!}</td>
            <td class="m-label">ইস্যুর সময়:</td>
            <td>{{ $issue_time }}</td>
        </tr>
    </table>

    <table class="m-grid">
        <tr>
            <td class="m-label">ক্রেতার নাম:</td>
            <td>{{ $rd->customer_name ?? '' }}</td>
            <td class="m-label">ক্রেতার বিআইএন:</td>
            <td>{{ ! empty($rd->customer_tax_number) ? $rd->customer_tax_number : '—' }}</td>
        </tr>
        <tr>
            <td class="m-label">সরবরাহের গন্তব্যস্থল:</td>
            <td colspan="3">{!! trim(strip_tags($destination, '<br><b>')) !== '' ? strip_tags($destination, '<br><b>') : '—' !!}</td>
        </tr>
        <tr>
            <td class="m-label">যানবাহনের প্রকৃতি ও নম্বর:</td>
            <td colspan="3">{{ ! empty($rd->shipping_details) ? strip_tags($rd->shipping_details) : '—' }}</td>
        </tr>
    </table>

    <table class="m-items">
        <thead>
            <tr>
                <th>ক্রমিক সংখ্যা</th>
                <th>পণ্য বা সেবার বর্ণনা (প্রযোজ্য ক্ষেত্রে ব্র্যান্ড নামসহ)</th>
                <th>সরবরাহের একক</th>
                <th>পরিমাণ</th>
                <th>একক মূল্য (টাকায়)</th>
                <th>মোট মূল্য (টাকায়)</th>
                <th>সম্পূরক শুল্কের হার</th>
                <th>সম্পূরক শুল্কের পরিমাণ (টাকায়)</th>
                <th>মূল্য সংযোজন করের হার / সুনির্দিষ্ট কর</th>
                <th>মূল্য সংযোজন কর / সুনির্দিষ্ট কর এর পরিমাণ (টাকায়)</th>
                <th>সকল প্রকার শুল্ক ও করসহ মূল্য</th>
            </tr>
            <tr>
                @for ($i = 1; $i <= 11; $i++)<th>({{ $i }})</th>@endfor
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $i => $r)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>{{ $r['name'] }}</td>
                    <td class="c">{{ $r['unit'] }}</td>
                    <td class="n">{{ \App\Utils\Util::sessionNumber($r['qty'], session('business.quantity_precision', 2)) }}</td>
                    <td class="n">{{ $fmt($r['unit_price']) }}</td>
                    <td class="n">{{ $fmt($r['value']) }}</td>
                    <td class="c">{{ $r['sd'] > 0 ? $rate($r['sd_rate']) : '—' }}</td>
                    <td class="n">{{ $fmt($r['sd']) }}</td>
                    <td class="c">{{ $r['vat'] > 0 ? $rate($r['vat_rate']) : 'অব্যাহতি' }}</td>
                    <td class="n">{{ $fmt($r['vat']) }}</td>
                    <td class="n">{{ $fmt($r['total']) }}</td>
                </tr>
            @endforeach
            <tr class="m-total">
                <td colspan="5" style="text-align:right;">সর্বমোট</td>
                <td class="n">{{ $fmt($tot['value']) }}</td>
                <td></td>
                <td class="n">{{ $fmt($tot['sd']) }}</td>
                <td></td>
                <td class="n">{{ $fmt($tot['vat']) }}</td>
                <td class="n">{{ $fmt($tot['total']) }}</td>
            </tr>
            @if (! empty($rd->discount) && (float) str_replace([',', ' '], '', strip_tags((string) $rd->discount)) != 0)
                <tr>
                    <td colspan="10" style="text-align:right;">ছাড় (চালানপত্রের উপর)</td>
                    <td class="n">(-) {{ strip_tags((string) $rd->discount) }}</td>
                </tr>
            @endif
            @if (! empty($rd->shipping_charges) && (float) str_replace([',', ' '], '', strip_tags((string) $rd->shipping_charges)) != 0)
                <tr>
                    <td colspan="10" style="text-align:right;">পরিবহন খরচ</td>
                    <td class="n">{{ strip_tags((string) $rd->shipping_charges) }}</td>
                </tr>
            @endif
            <tr class="m-total">
                <td colspan="10" style="text-align:right;">প্রদেয় মোট মূল্য</td>
                <td class="n">{{ strip_tags((string) ($rd->total ?? '')) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="m-sign">
        <tr>
            <td style="width:60%;"></td>
            <td>প্রতিষ্ঠান কর্তৃপক্ষের দায়িত্বপ্রাপ্ত ব্যক্তির নাম: ____________________</td>
        </tr>
        <tr>
            <td></td>
            <td>পদবি: ____________________</td>
        </tr>
        <tr>
            <td></td>
            <td>স্বাক্ষর ও সীল: ____________________</td>
        </tr>
    </table>

    <p class="m-note">
        * উৎসে কর্তনযোগ্য সরবরাহের ক্ষেত্রে ফরমটি সমন্বিত কর চালানপত্র ও উৎসে কর কর্তন সনদপত্র হিসেবে বিবেচিত হবে এবং উহা উৎসে কর কর্তনযোগ্য সরবরাহের ক্ষেত্রে প্রযোজ্য হবে।
    </p>
</div>
