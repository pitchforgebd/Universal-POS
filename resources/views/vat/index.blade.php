@extends('layouts.app')
@section('title', __('vat.title'))

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('vat.title')</h1>
    <p class="text-muted" style="margin:4px 0 0;">@lang('vat.intro')</p>
</section>

<section class="content">
    @if(empty($business->tax_number_1))
        <div class="alert alert-warning">@lang('vat.no_bin')
            @can('business_settings.access')<a href="{{ action([\App\Http\Controllers\BusinessController::class, 'getBusinessSettings']) }}">@lang('vat.open_settings')</a>@endcan
        </div>
    @endif

    @component('components.widget')
        <form method="GET" id="vat_month_form" class="form-inline" style="margin-bottom:16px;">
            <label for="vat_month">@lang('vat.month')</label>
            <input type="month" id="vat_month" name="month" class="form-control" value="{{ $month->format('Y-m') }}" min="2015-01" onchange="this.form.submit()">
        </form>
        <div class="table-responsive">
            <table class="table" id="vat_forms">
                <tbody>
                @foreach(['6.2.1' => 'trader', '6.1' => 'maker_buy', '6.2' => 'maker_sell'] as $form => $who)
                    <tr>
                        <td><strong>@lang('vat.form_'.str_replace('.', '_', $form))</strong><br><span class="text-muted">@lang('vat.for_'.$who)</span></td>
                        <td class="text-right" style="white-space:nowrap;vertical-align:middle;">
                            <a class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-sm" href="{{ action([\App\Http\Controllers\VatController::class, 'register'], [$form]) }}?month={{ $month->format('Y-m') }}">@lang('messages.view')</a>
                        </td>
                    </tr>
                @endforeach
                @if($can_return)
                    <tr>
                        <td><strong>@lang('vat.form_9_1')</strong><br><span class="text-muted">@lang('vat.for_return')</span></td>
                        <td class="text-right" style="white-space:nowrap;vertical-align:middle;">
                            <a class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-sm" href="{{ action([\App\Http\Controllers\VatController::class, 'show']) }}?month={{ $month->format('Y-m') }}">@lang('vat.prepare')</a>
                        </td>
                    </tr>
                @endif
                </tbody>
            </table>
        </div>
    @endcomponent

    @if($returns->isNotEmpty())
        @component('components.widget', ['title' => __('vat.past_returns')])
            <div class="table-responsive">
                <table class="table" id="vat_returns">
                    <thead><tr><th>@lang('vat.month')</th><th>@lang('sale.status')</th><th>@lang('vat.reference')</th><th class="text-right">@lang('vat.payable')</th><th></th></tr></thead>
                    <tbody>
                    @foreach($returns as $r)
                        <tr>
                            <td>{{ $r->period->translatedFormat('F Y') }}</td>
                            <td>{{ $r->filed_at ? __('vat.filed') : __('vat.draft') }}</td>
                            <td>{{ $r->reference }}</td>
                            <td class="text-right">@if($r->filed_at) @format_currency(max(0, $r->figures['notes']['50'])) @else — @endif</td>
                            <td class="text-right"><a class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" href="{{ action([\App\Http\Controllers\VatController::class, 'show']) }}?month={{ $r->period->format('Y-m') }}">@lang('messages.view')</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endcomponent
    @endif
    <p class="text-muted">@lang('vat.rules_note')</p>
</section>
@endsection
