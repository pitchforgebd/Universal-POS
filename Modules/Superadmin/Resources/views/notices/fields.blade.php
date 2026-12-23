{{-- $notice or null --}}
<div class="sc-fields">
    <div class="sc-field sc-field--full"><label>@lang('superadmin::saas.message')</label><textarea name="message" class="form-control" rows="2" maxlength="500" required placeholder="@lang('superadmin::saas.notice_example')">{{ optional($notice)->message }}</textarea></div>
    <div class="sc-field"><label>@lang('superadmin::saas.show_from')</label><input type="date" name="from" class="form-control" value="{{ $notice ? $notice->starts_at->toDateString() : today()->toDateString() }}" required></div>
    <div class="sc-field"><label>@lang('superadmin::saas.show_until')</label><input type="date" name="until" class="form-control" value="{{ $notice && $notice->ends_at ? $notice->ends_at->toDateString() : today()->addDay()->toDateString() }}" required></div>
    <div class="sc-field sc-field--full"><span class="sc-label">@lang('superadmin::saas.kind')</span>
        <div class="sc-choice sc-choice--2">@foreach (['info', 'warning'] as $t)<label><input type="radio" name="tone" value="{{ $t }}" @if (($notice->tone ?? 'info') == $t) checked @endif><span>@lang('superadmin::saas.tone_' . $t)</span></label>@endforeach</div>
    </div>
</div>
