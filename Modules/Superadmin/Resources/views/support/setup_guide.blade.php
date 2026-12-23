{{-- First steps, on the home page of a new shop. --}}
@php
    $scSteps = auth()->user()->hasRole('Admin#' . auth()->user()->business_id) ? \Modules\Superadmin\Utils\SetupGuide::forHome(auth()->user()->business_id) : null;
@endphp
@if ($scSteps)
    @php $scDone = count(array_filter(array_column($scSteps, 'done'))); $scNext = collect($scSteps)->firstWhere('done', false)['key']; @endphp
    <section class="sc-panel sc-guide">
        <div class="sc-panel-head">
            <div><h2>@lang('superadmin::saas.guide_title')</h2><p>@lang('superadmin::saas.guide_done', ['done' => $scDone, 'total' => count($scSteps)])</p></div>
            <form method="post" action="{{ url('setup-guide/hide') }}">@csrf<button class="sc-btn sc-btn--sm">@lang('superadmin::saas.guide_hide')</button></form>
        </div>
        <ol>
            @foreach ($scSteps as $s)
                <li class="{{ $s['done'] ? 'is-done' : ($s['key'] == $scNext ? 'is-next' : '') }}">
                    <a href="{{ $s['url'] }}" @if (! empty($s['blank'])) target="_blank" rel="noopener" @endif>
                        <i aria-hidden="true">@if ($s['done'])<svg viewBox="0 0 24 24"><path d="M5 12l5 5l10 -10"/></svg>@else{{ $loop->iteration }}@endif</i>
                        <span>@lang('superadmin::saas.guide_' . $s['key'])<small>{{ $s['done'] ? __('superadmin::saas.guide_is_done') : __('superadmin::saas.guide_' . $s['key'] . '_h') }}</small></span>
                    </a>
                </li>
            @endforeach
        </ol>
    </section>
@endif
