@php use Modules\Superadmin\Utils\FeeUtil; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@lang('superadmin::saas.test_receipt')</title>
    <style>
        body { margin: 0; padding: 24px 12px; background: #eef1f5; color: #000; font: 13px/1.5 'Segoe UI', 'Nirmala UI', 'Noto Sans Bengali', sans-serif; }
        main { width: 72mm; margin: auto; padding: 5mm 4mm; background: #fff; }
        h1 { margin: 0; font-size: 17px; text-align: center; } p { margin: 2px 0; text-align: center; }
        table { width: 100%; margin: 8px 0; border-collapse: collapse; border-top: 1px dashed #000; } td { padding: 3px 0; } td + td { text-align: right; } tr:last-child td { border-top: 1px dashed #000; font-weight: 700; font-size: 15px; padding-top: 6px; }
        .rule { display: flex; justify-content: space-between; border-top: 2px solid #000; font-size: 10px; margin-top: 8px; }
        aside { max-width: 440px; margin: 20px auto 0; font: 15px/1.6 'Segoe UI', 'Nirmala UI', 'Noto Sans Bengali', sans-serif; }
        button { display: block; margin: 16px auto; padding: 11px 26px; border: 0; border-radius: 8px; background: #2447c5; color: #fff; font: inherit; cursor: pointer; }
        @page { margin: 0; } @media print { body { padding: 0; background: #fff; } main { margin: 0; } aside { display: none; } }
    </style>
</head>
<body>
    <main>
        <h1>{{ $shop->name }}</h1>
        <p>{{ implode(', ', array_filter([optional($location)->landmark, optional($location)->city])) }}</p>
        <p>{{ optional($location)->mobile }}</p>
        <p><b>@lang('superadmin::saas.test_receipt')</b></p>
        <table>
            <tr><td>@lang('superadmin::saas.slip_1')</td><td>{{ FeeUtil::money(120) }}</td></tr>
            <tr><td>@lang('superadmin::saas.slip_2')</td><td>{{ FeeUtil::money(150) }}</td></tr>
            <tr><td>@lang('superadmin::saas.slip_total')</td><td>{{ FeeUtil::money(270) }}</td></tr>
        </table>
        <p>@lang('superadmin::saas.test_not_sale')</p>
        <div class="rule"><span>|</span><span>|</span><span>|</span><span>|</span><span>|</span></div>
    </main>
    <aside>
        <button type="button" onclick="window.print()">@lang('superadmin::saas.print')</button>
        @lang('superadmin::saas.test_receipt_help')
    </aside>
</body>
</html>
