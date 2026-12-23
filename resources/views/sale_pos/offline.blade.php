{{-- Offline POS. The browser keeps a copy of this page: no session data, tokens or names in here. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@lang('offline.title')</title>
    <link rel="preload" as="font" type="font/woff2" crossorigin href="/fonts/ui/figtree-latin.woff2">
    <link rel="stylesheet" href="/css/pos-offline.css?v={{ filemtime(public_path('css/pos-offline.css')) }}">
</head>
<body>
    <header>
        <div class="who"><h1>@lang('offline.title') · @lang('offline.cash_only')</h1><small id="shop"></small></div>
        <span class="chip" id="net" role="status">…</span>
        <button type="button" class="chip" id="queue">…</button>
        <a class="chip" id="back" href="/pos/create" hidden>@lang('offline.back_to_pos')</a>
    </header>
    <main>
        <section>
            <div class="head"><h2>@lang('offline.cart')</h2><button type="button" id="clear">@lang('offline.clear')</button></div>
            <div id="lines"></div>
            <div class="pay">
                <div id="sums"></div>
                <div class="grand"><span>@lang('offline.total')</span><span id="total"></span></div>
                <div><label for="cash">@lang('offline.cash_received')</label><input id="cash" type="number" inputmode="decimal" min="0" step="any"></div>
                <div id="quick"></div>
                <div><span>@lang('offline.change')</span><strong id="change"></strong></div>
                <div class="actions"><button type="button" id="save">@lang('offline.save')</button><button type="button" class="primary" id="save_print">@lang('offline.save_print')</button></div>
            </div>
        </section>
        <section class="find">
            <div class="head"><input id="search" type="search" autocomplete="off" placeholder="@lang('offline.search')" aria-label="@lang('offline.search')"></div>
            <div id="products"></div>
            <small id="fresh" style="padding:8px 12px;"></small>
        </section>
    </main>
    <dialog id="panel" aria-label="@lang('offline.sales_on_device')">
        <div class="head"><h2>@lang('offline.sales_on_device')</h2><button type="button" class="primary" id="send" hidden>@lang('offline.send_now')</button><button type="button" id="panel_close">@lang('offline.close')</button></div>
        <p id="note"></p>
        <p style="margin:0;padding:0 12px;"><a id="login" href="/login" hidden>@lang('offline.sign_in')</a></p>
        <div id="sales"></div>
    </dialog>
    <div id="toast" role="status"></div>
    <div id="receipt"></div>
    <script>window.POS_OFFLINE_TEXT = @json(trans('offline'));</script>
    <script src="/js/pos-offline-store.js?v={{ filemtime(public_path('js/pos-offline-store.js')) }}"></script>
    <script src="/js/pos-offline.js?v={{ filemtime(public_path('js/pos-offline.js')) }}"></script>
</body>
</html>
