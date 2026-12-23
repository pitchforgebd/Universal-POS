{{-- $business, $notes --}}
@php use Modules\Superadmin\Utils\FeeUtil; @endphp
<section class="sc-panel" id="notes">
    <div class="sc-panel-head"><h2>@lang('superadmin::saas.notes')</h2></div>
    <form method="post" action="{{ url('superadmin/notes') }}" class="sc-panel-body sc-once">
        @csrf
        <input type="hidden" name="business_id" value="{{ $business->id }}">
        <div class="sc-field"><label for="note_text">@lang('superadmin::saas.new_note')</label><textarea id="note_text" name="note" class="form-control" rows="2" maxlength="2000" required placeholder="@lang('superadmin::saas.note_example')"></textarea></div>
        <div class="sc-note-foot">
            <div class="sc-field"><label for="note_day">@lang('superadmin::saas.call_back_on') <em>(@lang('superadmin::saas.optional'))</em></label><input id="note_day" type="date" name="follow_up_on" class="form-control" min="{{ today()->toDateString() }}"></div>
            <button class="sc-btn">@lang('superadmin::saas.save_note')</button>
        </div>
    </form>
    @if ($notes->isNotEmpty())
        <ul class="sc-list sc-notes">
            @foreach ($notes as $n)
                <li class="{{ $n->done_at ? 'is-done' : '' }}">
                    <div>
                        <span class="sc-note-text">{{ $n->note }}</span>
                        <span class="sc-sub">{{ optional($n->author)->first_name }}, {{ FeeUtil::date($n->created_at) }}</span>
                        @if ($n->follow_up_on)<span class="sc-sub {{ ! $n->done_at && $n->follow_up_on->lte(today()) ? 'sc-neg' : '' }}">{{ $n->done_at ? __('superadmin::saas.called_back') : __('superadmin::saas.call_on', ['date' => FeeUtil::date($n->follow_up_on)]) }}</span>@endif
                    </div>
                    <div class="sc-row-actions">
                        @if ($n->follow_up_on && ! $n->done_at)<form method="post" action="{{ url('superadmin/notes/' . $n->id . '/done') }}" class="sc-inline">@csrf<button class="sc-btn sc-btn--sm">@lang('superadmin::saas.mark_done')</button></form>@endif
                        @if ($n->created_by == auth()->id() || auth()->user()->can('saas.owner'))<form method="post" action="{{ url('superadmin/notes/' . $n->id) }}" class="sc-inline" data-confirm="@lang('superadmin::saas.remove_note_confirm')">@csrf @method('delete')<button class="sc-btn sc-btn--sm" title="@lang('superadmin::saas.remove')" aria-label="@lang('superadmin::saas.remove')">@include('superadmin::layouts.partials.icon', ['name' => 'trash'])</button></form>@endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
