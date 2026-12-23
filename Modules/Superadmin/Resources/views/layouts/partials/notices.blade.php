{{-- Messages from the platform to every shop. Closing one hides it in this browser until it is changed. --}}
@php $scNotices = \Modules\Superadmin\Entities\SaasNotice::showing()->orderByDesc('id')->limit(3)->get(); @endphp
@foreach ($scNotices as $n)
    <div class="sc-alert sc-alert--{{ $n->tone == 'warning' ? 'expiring' : 'info' }} no-print" role="status" data-notice="{{ $n->id }}-{{ $n->updated_at->timestamp }}">
        @include('superadmin::layouts.partials.icon', ['name' => $n->tone == 'warning' ? 'alert' : 'bell'])
        <p>{{ $n->message }}</p>
        <button type="button" class="sc-btn sc-btn--sm" data-notice-close>@lang('superadmin::saas.hide')</button>
    </div>
@endforeach
@if ($scNotices->isNotEmpty())
    <script>
    document.querySelectorAll('[data-notice]').forEach(function (el) {
        var key = 'sc-notice-' + el.dataset.notice;
        try { if (localStorage.getItem(key)) { el.remove(); return; } } catch (e) {}
        el.querySelector('[data-notice-close]').addEventListener('click', function () { try { localStorage.setItem(key, 1); } catch (e) {} el.remove(); });
    });
    </script>
@endif
