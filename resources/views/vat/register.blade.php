@extends('layouts.app')
@section('title', __('vat.form_'.str_replace('.', '_', $form)))

@php
    $bn = fn ($s) => strtr((string) $s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    $titles = [
        '6.1' => ['ক্রয় হিসাব পুস্তক', '(পণ্য বা সেবা প্রক্রিয়াকরণে সম্পৃক্ত এমন নিবন্ধিত বা তালিকাভুক্ত ব্যক্তির জন্য প্রযোজ্য)', '[বিধি ৪০(১) এর দফা (ক) এবং ৪১ এর দফা (ক) দ্রষ্টব্য]'],
        '6.2' => ['বিক্রয় হিসাব পুস্তক', '(পণ্য বা সেবা প্রক্রিয়াকরণে সম্পৃক্ত এমন নিবন্ধিত বা তালিকাভুক্ত ব্যক্তির জন্য প্রযোজ্য)', '[বিধি ৪০ এর উপ-বিধি (১) এর দফা (খ) এবং বিধি ৪১ এর দফা (ক) দ্রষ্টব্য]'],
        '6.2.1' => ['ক্রয়-বিক্রয় হিসাব পুস্তক', '(পণ্য বা সেবা প্রক্রিয়াকরণে সম্পৃক্ত নয় (ব্যবসায়ী) এমন নিবন্ধিত বা তালিকাভুক্ত ব্যক্তির জন্য প্রযোজ্য)', '[বিধি ৪০(১) এবং ৪১ দ্রষ্টব্য]'],
    ][$form];
    $money = fn ($v) => \App\Utils\Util::sessionNumber(round($v, 2) + 0);
    $qty = fn ($v) => \App\Utils\Util::sessionNumber(round($v, 4) + 0, session('business.quantity_precision', 2));
    // neighbouring columns of one group share a heading cell
    $heads = [];
    foreach ($table['columns'] as $c) {
        $last = count($heads) - 1;
        if ($c[0] !== null && $last >= 0 && $heads[$last]['group'] === $c[0]) { $heads[$last]['span']++; }
        else { $heads[] = ['group' => $c[0], 'label' => $c[1], 'span' => 1]; }
    }
    $address = $location ? implode(', ', array_filter([$location->landmark, $location->city, $location->state, $location->zip_code])) : '';
    $query = ['month' => $month->format('Y-m')] + ($location_id ? ['location_id' => $location_id] : []);
@endphp

@section('css')
<style>
    .vatreg { font-family: 'Nirmala UI', 'Kalpurush', 'SolaimanLipi', 'Noto Sans Bengali', 'Figtree', sans-serif; color: #000; background: #fff; }
    .vatreg .v-head { position: relative; text-align: center; margin-bottom: 10px; font-size: 13px; }
    .vatreg .v-head p { margin: 0; }
    .vatreg .v-form { position: absolute; right: 0; top: 0; border: 1px solid #000; padding: 3px 10px; font-weight: 600; }
    .vatreg .v-title { font-size: 16px; font-weight: 600; }
    .vatreg table { width: 100%; border-collapse: collapse; font-size: 11px; }
    .vatreg th, .vatreg td { border: 1px solid #777; padding: 3px 4px; vertical-align: top; }
    .vatreg th { text-align: center; font-weight: 600; background: #f3f3f3; }
    .vatreg td.n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .vatreg td.t { min-width: 72px; }
    .vatreg .v-scroll { overflow-x: auto; }
    @media print {
        @page { size: A3 landscape; margin: 8mm; }
        .vatreg table { font-size: 8px; }
        .vatreg td.t { min-width: 0; }
        .vatreg .v-scroll { overflow: visible; }
        .vatreg thead { display: table-header-group; }
        .vatreg tr { page-break-inside: avoid; }
    }
</style>
@endsection

@section('content')
<section class="content-header no-print">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('vat.form_'.str_replace('.', '_', $form))</h1>
</section>
<section class="content">
    <div class="no-print" style="margin-bottom:12px;display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:8px;">
            <input type="month" name="month" aria-label="@lang('vat.month')" class="form-control" style="width:auto;" value="{{ $month->format('Y-m') }}" min="2015-01" onchange="this.form.submit()">
            <select name="location_id" aria-label="@lang('purchase.business_location')" class="form-control" style="width:auto;max-width:240px;" onchange="this.form.submit()">
                @foreach($business_locations as $id => $name)
                    <option value="{{ $id }}" @if((string) $id === (string) $location_id) selected @endif>{{ $name }}</option>
                @endforeach
            </select>
        </form>
        <a class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" href="{{ action([\App\Http\Controllers\VatController::class, 'index']) }}?month={{ $month->format('Y-m') }}">@lang('vat.all_forms')</a>
        <a class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" id="vat_download" href="{{ action([\App\Http\Controllers\VatController::class, 'register'], [$form]) }}?{{ http_build_query($query + ['download' => 1]) }}">@lang('vat.download')</a>
        <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-sm" onclick="window.print()">@lang('messages.print')</button>
    </div>
    @if($total_rows > count($table['rows']))
        <div class="alert alert-warning" id="vat_cut">@lang('vat.rows_cut', ['shown' => count($table['rows']), 'total' => $total_rows])</div>
    @endif

    @component('components.widget')
    <div class="vatreg">
        <div class="v-head">
            <div class="v-form">মূসক-{{ $bn($form) }}</div>
            <p><strong>{{ $business->name }}</strong></p>
            <p>{{ $address }}</p>
            <p>ব্যবসা সনাক্তকরণ সংখ্যা (বিআইএন): {{ $business->tax_number_1 ?: '____________________' }}</p>
            <p class="v-title">{{ $titles[0] }}</p>
            <p>{{ $titles[1] }}</p>
            <p>{{ $titles[2] }}</p>
            <p>কর মেয়াদ: {{ $bn($month->format('m/Y')) }}</p>
        </div>
        <div class="v-scroll">
        <table id="vat_register">
            <thead>
                <tr>@foreach($heads as $h)<th @if($h['group'] === null) rowspan="2" @else colspan="{{ $h['span'] }}" @endif>{{ $h['group'] ?? $h['label'] }}</th>@endforeach</tr>
                <tr>@foreach($table['columns'] as $c)@if($c[0] !== null)<th>{{ $c[1] }}</th>@endif @endforeach</tr>
                <tr>@foreach($table['columns'] as $i => $c)<th>({{ $bn($i + 1) }})</th>@endforeach</tr>
            </thead>
            <tbody>
            @forelse($table['rows'] as $i => $row)
                <tr>
                    <td class="n">{{ $bn($i + 1) }}</td>
                    @foreach($row as $cell)
                        @if(is_array($cell))
                            @if(isset($cell['d']))<td>{{ \Carbon\Carbon::parse($cell['d'])->format('d/m/Y') }}</td>
                            @elseif(isset($cell['m']))<td class="n">{{ $money($cell['m']) }}</td>
                            @else<td class="n">{{ $qty($cell['q'] ?? 0) }} {{ $cell['unit'] ?? '' }}</td>@endif
                        @else<td class="{{ $cell === null || $cell === '' ? '' : 't' }}">{{ $cell }}</td>@endif
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($table['columns']) }}" style="text-align:center;padding:16px;">@lang('vat.no_rows')</td></tr>
            @endforelse
            </tbody>
            @if($total_rows)
            <tfoot style="display:table-row-group;">
                <tr>
                    @foreach($table['columns'] as $i => $c)
                        <td class="n"><strong>{{ $i === 1 ? 'সর্বমোট' : (isset($table['totals'][$i]) ? $money($table['totals'][$i]) : '') }}</strong></td>
                    @endforeach
                </tr>
            </tfoot>
            @endif
        </table>
        </div>
        <p style="font-size:11px;margin-top:8px;">বিশেষ দ্রষ্টব্য: অনিবন্ধিত ব্যক্তির সাথে ক্রয় বা বিক্রয়ের ক্ষেত্রে উক্ত ব্যক্তির পূর্ণাঙ্গ নাম, ঠিকানা ও জাতীয় পরিচয়পত্র নম্বর আবশ্যিকভাবে উল্লেখ করতে হবে।</p>
    </div>
    @endcomponent
    <ul class="text-muted no-print" style="padding-left:18px;">
        <li>@lang('vat.note_cost')</li>
        @if($form === '6.1')<li>@lang('vat.note_used')</li>@endif
        @if($form === '6.2')<li>@lang('vat.note_made')</li>@endif
        <li>@lang('vat.note_discount')</li>
        <li>@lang('vat.note_returns')</li>
    </ul>
</section>
@endsection
