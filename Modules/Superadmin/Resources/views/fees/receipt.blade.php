@php use Modules\Superadmin\Utils\FeeUtil; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@lang('superadmin::saas.money_receipt') {{ sprintf('%05d', $payment->id) }}</title>
    <style>
        body { margin: 0; padding: 32px 16px; background: #eef1f5; color: #0f172a; font: 15px/1.6 'Segoe UI', 'Nirmala UI', 'Noto Sans Bengali', sans-serif; }
        main { max-width: 560px; margin: auto; padding: 32px; background: #fff; border-radius: 8px; }
        header { display: flex; justify-content: space-between; gap: 16px; padding-bottom: 16px; border-bottom: 1px dashed #94a3b8; }
        h1 { margin: 0; font-size: 19px; } h2 { margin: 0; font-size: 16px; font-weight: 600; text-align: right; }
        small { color: #5f6b7e; font-size: 13px; }
        dl { margin: 16px 0; } dl div { display: flex; justify-content: space-between; gap: 16px; padding: 6px 0; } dt { color: #5f6b7e; } dd { margin: 0; text-align: right; }
        .total { margin-top: 8px; padding-top: 12px; border-top: 1px dashed #94a3b8; font-size: 19px; font-weight: 600; } .total dt { color: inherit; }
        button { display: block; margin: 20px auto 0; padding: 10px 22px; border: 0; border-radius: 8px; background: #0f766e; color: #fff; font: inherit; cursor: pointer; }
        @media print { body { padding: 0; background: #fff; } button { display: none; } }
    </style>
</head>
<body>
    <main>
        <header>
            <div><h1>{{ $issuer['invoice_business_name'] ?? config('app.name') }}</h1><small>{{ $issuer['support_phone'] ?? '' }}</small></div>
            <div><h2>@lang('superadmin::saas.money_receipt')</h2><small>@lang('superadmin::saas.receipt_no') {{ sprintf('%05d', $payment->id) }}</small></div>
        </header>
        <dl>
            <div><dt>@lang('superadmin::saas.date')</dt><dd>{{ FeeUtil::date($payment->paid_on) }}</dd></div>
            <div><dt>@lang('superadmin::saas.received_from')</dt><dd>{{ optional($payment->business)->name }}</dd></div>
            <div><dt>@lang('superadmin::saas.in_payment_of')</dt><dd>{{ config('app.name') }}, {{ $payment->subscription->package_details['name'] ?? '' }}<br><small>{{ FeeUtil::date($payment->subscription->start_date) }} - {{ FeeUtil::date($payment->subscription->end_date) }}</small></dd></div>
            <div><dt>@lang('superadmin::saas.method')</dt><dd>{{ FeeUtil::methodLabel($payment->method) }}{{ $payment->reference ? ' (' . $payment->reference . ')' : '' }}</dd></div>
            <div class="total"><dt>@lang('superadmin::saas.amount')</dt><dd>{{ FeeUtil::money($payment->amount) }}</dd></div>
            <div><dt>@lang('superadmin::saas.still_due')</dt><dd>{{ FeeUtil::money($due) }}</dd></div>
            <div><dt>@lang('superadmin::saas.received_by')</dt><dd>{{ optional($payment->receiver)->first_name }}</dd></div>
        </dl>
    </main>
    <button type="button" onclick="window.print()">@lang('superadmin::saas.print')</button>
</body>
</html>
