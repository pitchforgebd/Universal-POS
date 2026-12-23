{{-- Offline POS: shown on the normal POS when the internet drops or offline sales are waiting --}}
<style>
    #pos_offline_bar, #pos_offline_waiting { display: none; position: fixed; z-index: 1060; background: #fff; border: 1px solid rgba(15,23,42,.15); border-radius: 12px; box-shadow: 0 8px 24px rgba(15,23,42,.18); }
    #pos_offline_bar { top: 12px; left: 50%; transform: translateX(-50%); width: min(560px, calc(100vw - 24px)); padding: 14px 16px; }
    #pos_offline_bar .row-flex { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
    #pos_offline_waiting { bottom: 72px; left: 12px; padding: 10px 14px; color: #93510a; background: #fef6e7; }
</style>
<div id="pos_offline_bar" class="no-print" role="alert" data-waiting="{{ __('offline.waiting') }}">
    <div class="row-flex">
        <strong>@lang('offline.offline_banner')</strong>
        <button type="button" id="pos_offline_go" class="tw-dw-btn tw-dw-btn-primary tw-text-white">@lang('offline.continue_offline')</button>
    </div>
    <p class="unsure text-muted" style="display:none;margin:8px 0 0;">@lang('offline.unsure_banner')</p>
</div>
<a id="pos_offline_waiting" class="no-print" href="/pos/offline"><span></span></a>
<script src="/js/pos-offline-store.js?v={{ filemtime(public_path('js/pos-offline-store.js')) }}"></script>
<script src="/js/pos-offline-hook.js?v={{ filemtime(public_path('js/pos-offline-hook.js')) }}"></script>
