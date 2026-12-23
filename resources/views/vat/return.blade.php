@extends('layouts.app')
@section('title', __('vat.form_9_1'))

@php
    $n = $data['notes'];
    $w = $data['warnings'];
    $money = fn ($v) => \App\Utils\Util::sessionNumber(round((float) $v, 2) + 0);
    // [note, label, value key, SD key, VAT key]; a key in $typed is typed in by hand
    $typed = array_flip(\App\Utils\VatRegisterUtil::ENTRY_KEYS);
    $l = fn ($k) => __('vat.n'.$k);
    $sales = [['1', '1a', null, null], ['2', '2a', null, null], ['3', '3a', null, null], ['4', '4a', '4b', '4c'], ['5', '5a', '5b', '5c'], ['6', '6a', '6b', '6c'], ['7', '7a', '7b', '7c'], ['8', '8a', '8b', '8c']];
    $purchases = [['10', '10a', null], ['11', '11a', null], ['12', '12a', null], ['13', '13a', null], ['14', '14a', '14b'], ['15', '15a', '15b'], ['16', '16a', '16b'], ['17', '17a', '17b'], ['18', '18a', '18b'], ['19', '19a', null], ['20', '20a', null], ['21', '21a', null], ['22', '22a', null]];
    $parts = [
        'part5' => ['24', '25', '26', '27', '28'],
        'part6' => ['29', '30', '31', '32', '33'],
        'part7' => ['34', '35', '36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '46', '47', '48', '49', '50', '51', '52', '53'],
        'part8' => ['54', '55', '56', '57'],
        'part9' => ['58', '59', '60', '61', '62', '63', '64'],
        'part10' => ['65', '66', '67', '68'],
    ];
    $strong = ['28', '33', '34', '35', '36', '37', '50', '51', '65', '66'];
    $cell = function ($k) use ($n, $typed, $filed, $money, $l) {
        if ($k === null) { return '<td class="n v-off">—</td>'; }
        if (isset($typed[$k]) && ! $filed) {
            $v = (float) ($n[$k] ?? 0);
            return '<td class="n"><input type="text" inputmode="decimal" class="form-control input-sm input_number" name="n['.$k.']" aria-label="'.e(__('vat.note').' '.$k).'" value="'.($v ? e($money($v)) : '').'" placeholder="0"></td>';
        }
        return '<td class="n" data-note="'.$k.'">'.e($money($n[$k] ?? 0)).'</td>';
    };
@endphp

@section('css')
<style>
    .vat91 table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
    .vat91 th, .vat91 td { border: 1px solid #d5d9e0; padding: 6px 8px; vertical-align: middle; }
    .vat91 th { background: #f3f4f6; font-weight: 600; text-align: left; }
    .vat91 .n { text-align: right; width: 160px; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .vat91 .v-no { width: 56px; text-align: center; }
    .vat91 .v-off { color: #8a919c; }
    .vat91 .v-strong td { font-weight: 600; background: #f8f9fb; }
    .vat91 input.input-sm { text-align: right; }
    .vat91 h3 { font-size: 15px; font-weight: 600; margin: 0 0 8px; }
    .vat91 .v-scroll { overflow-x: auto; }
    .vat91 .v-text { text-align: left !important; margin-top: 4px; }
    @media print {
        @page { size: A4; margin: 10mm; }
        .vat91 { font-size: 11px; }
        .vat91 th, .vat91 td { padding: 3px 5px; border-color: #777; }
        .vat91 input { border: 0 !important; padding: 0 !important; height: auto !important; box-shadow: none !important; }
        .vat91 input::placeholder { color: #000; }
        .vat91 tr { page-break-inside: avoid; }
    }
</style>
@endsection

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('vat.form_9_1')</h1>
    <p class="text-muted" style="margin:4px 0 0;">{{ $business->name }} · @lang('vat.bin'): {{ $business->tax_number_1 ?: '—' }} · {{ $month->translatedFormat('F Y') }}
        @if($filed) · <strong>@lang('vat.filed')</strong> {{ @format_datetime($return->filed_at) }}{{ $return->reference ? ' · '.$return->reference : '' }} @endif</p>
</section>

<section class="content">
    <div class="no-print" style="margin-bottom:12px;display:flex;flex-wrap:wrap;gap:8px;">
        <form method="GET"><input type="month" name="month" aria-label="@lang('vat.month')" class="form-control" style="width:auto;" value="{{ $month->format('Y-m') }}" min="2015-01" onchange="this.form.submit()"></form>
        <a class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" href="{{ action([\App\Http\Controllers\VatController::class, 'index']) }}?month={{ $month->format('Y-m') }}">@lang('vat.all_forms')</a>
        <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" onclick="window.print()">@lang('messages.print')</button>
    </div>

    <div class="alert alert-info no-print" id="vat_help">
        @lang('vat.return_help')<br>@lang('vat.due', ['date' => \Carbon\Carbon::parse($month)->addMonth()->day(15)->format('d/m/Y')])
    </div>
    @php
        $checks = array_filter([
            empty($business->tax_number_1) ? __('vat.no_bin') : null,
            ! empty($month_open) && ! $filed ? __('vat.month_open') : null,
            $w['untaxed_sales'] > 0.004 ? __('vat.warn_untaxed', ['amount' => $money($w['untaxed_sales'])]) : null,
            $w['no_bin_vat'] > 0.004 ? __('vat.warn_no_bin', ['count' => $w['no_bin_count'], 'amount' => $money($w['no_bin_vat'])]) : null,
            $w['cash_over_count'] ? __('vat.warn_cash', ['count' => $w['cash_over_count'], 'amount' => $money($w['cash_over_limit'])]) : null,
            $w['discount'] > 0.004 ? __('vat.warn_discount', ['amount' => $money($w['discount'])]) : null,
            ($n['65'] < -0.004 || $n['66'] < -0.004) ? __('vat.warn_deposit', ['amount' => $money(max(0, -$n['65']) + max(0, -$n['66']))]) : null,
        ]);
    @endphp
    @if($checks)
        <div class="alert alert-warning no-print" id="vat_checks"><strong>@lang('vat.check_first')</strong>
            <ul style="margin:6px 0 0;padding-left:18px;">@foreach($checks as $c)<li>{{ $c }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" id="vat_return_form" action="{{ action([\App\Http\Controllers\VatController::class, 'save']) }}">
        @csrf
        <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
        @component('components.widget')
        <div class="vat91">
            <div style="margin-bottom:16px;">
                <label style="display:block;font-weight:400;"><input type="checkbox" name="trade" value="1" @if(! empty($entries['trade'])) checked @endif @if($filed) disabled @endif> @lang('vat.opt_trade')</label>
                <label style="display:block;font-weight:400;"><input type="checkbox" name="credit" value="1" @if(! empty($entries['credit'])) checked @endif @if($filed) disabled @endif> @lang('vat.opt_credit')</label>
            </div>

            <h3>@lang('vat.part3')</h3>
            <div class="v-scroll"><table>
                <thead><tr><th>@lang('vat.item')</th><th class="v-no">@lang('vat.note')</th><th class="n">@lang('vat.value')</th><th class="n">@lang('vat.sd')</th><th class="n">@lang('vat.vat')</th></tr></thead>
                <tbody>
                @foreach($sales as $s)
                    <tr><td>{{ $l($s[0]) }}</td><td class="v-no">{{ $s[0] }}</td>{!! $cell($s[1]) !!}{!! $cell($s[2]) !!}{!! $cell($s[3]) !!}</tr>
                @endforeach
                    <tr><td>@lang('vat.n15s')</td><td class="v-no">15</td>{!! $cell(null) !!}{!! $cell(null) !!}{!! $cell('15s') !!}</tr>
                    <tr class="v-strong"><td>@lang('vat.n9')</td><td class="v-no">9</td>{!! $cell('9a') !!}{!! $cell('9b') !!}{!! $cell('9c') !!}</tr>
                </tbody>
            </table></div>

            <h3>@lang('vat.part4')</h3>
            <div class="v-scroll"><table>
                <thead><tr><th>@lang('vat.item')</th><th class="v-no">@lang('vat.note')</th><th class="n">@lang('vat.value')</th><th class="n">@lang('vat.vat')</th></tr></thead>
                <tbody>
                @foreach($purchases as $p)
                    <tr><td>{{ $l($p[0]) }}</td><td class="v-no">{{ $p[0] }}</td>{!! $cell($p[1]) !!}{!! $cell($p[2]) !!}</tr>
                @endforeach
                    <tr class="v-strong"><td>@lang('vat.n23')</td><td class="v-no">23</td>{!! $cell('23a') !!}{!! $cell('23b') !!}</tr>
                </tbody>
            </table></div>

            @foreach($parts as $title => $notes)
                <h3>@lang('vat.'.$title)</h3>
                <div class="v-scroll"><table>
                    <thead><tr><th>@lang('vat.item')</th><th class="v-no">@lang('vat.note')</th><th class="n">@lang('sale.amount')</th></tr></thead>
                    <tbody>
                    @foreach($notes as $k)
                        <tr @if(in_array($k, $strong)) class="v-strong" @endif>
                            <td>{{ $l($k) }}
                                @if(in_array($k, ['27', '32']))
                                    @if($filed) {{ ! empty($entries[$k.'_text']) ? '— '.$entries[$k.'_text'] : '' }}
                                    @else<input type="text" class="form-control input-sm v-text" name="{{ $k }}_text" maxlength="255" placeholder="@lang('vat.reason')" aria-label="@lang('vat.reason')" value="{{ $entries[$k.'_text'] ?? '' }}">@endif
                                @endif
                            </td>
                            <td class="v-no">{{ $k }}</td>{!! $cell($k) !!}
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endforeach
        </div>
        @endcomponent

        @if(! $filed)
            <div class="no-print" style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin-bottom:24px;">
                <div><label for="vat_reference">@lang('vat.reference')</label>
                    <input type="text" id="vat_reference" name="reference" maxlength="100" class="form-control" value="{{ $return->reference ?? '' }}"></div>
                <button type="submit" name="action" value="save" class="tw-dw-btn tw-dw-btn-primary tw-text-white">@lang('vat.save')</button>
                <button type="button" id="vat_file" class="tw-dw-btn tw-dw-btn-outline" @if($month_open) disabled title="@lang('vat.month_not_over')" @endif>@lang('vat.mark_filed')</button>
            </div>
        @endif
    </form>
    @if($filed)
        <form method="POST" class="no-print" id="vat_reopen_form" action="{{ action([\App\Http\Controllers\VatController::class, 'reopen']) }}">
            @csrf
            <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
            <button type="button" id="vat_reopen" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm">@lang('vat.reopen')</button>
        </form>
    @endif
</section>
@endsection

@section('javascript')
<script type="text/javascript">
$(function () {
    function ask(text, done) {
        swal({ title: LANG.sure, text: text, icon: 'warning', buttons: true }).then(function (ok) { if (ok) { done(); } });
    }
    $('#vat_file').on('click', function () {
        ask(@json(__('vat.file_confirm')), function () {
            $('#vat_return_form').append('<input type="hidden" name="action" value="file">').trigger('submit');
        });
    });
    $('#vat_reopen').on('click', function () {
        ask(@json(__('vat.reopen_confirm')), function () { $('#vat_reopen_form').trigger('submit'); });
    });
});
</script>
@endsection
