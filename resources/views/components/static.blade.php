{{--
    Stat card used by module dashboards (CRM, Superadmin ...).
    Callers pass a color class in $svg_bg; it is read as a meaning instead of painted as is:
    red = needs attention, yellow/orange/amber = pending, green/emerald = good, anything else = accent.
--}}
@php
    $__bg = $svg_bg ?? '';
    if (preg_match('/red|rose|pink/', $__bg)) {
        $__tone = 'neg';
    } elseif (preg_match('/yellow|orange|amber/', $__bg)) {
        $__tone = 'warn';
    } elseif (preg_match('/green|emerald|lime|teal/', $__bg)) {
        $__tone = 'pos';
    } else {
        $__tone = 'accent';
    }
@endphp
<div class="bk-static tw-mb-4 tw-bg-white tw-rounded-xl tw-ring-1 tw-ring-gray-200">
    <div class="bk-static-body">
        @if (!empty($svg))
            <div class="bk-chip bk-chip--{{ $__tone }}" aria-hidden="true">
                {!! $svg !!}
            </div>
        @endif

        <div class="tw-flex-1 tw-min-w-0">
            {{ $slot }}
        </div>
    </div>
</div>
