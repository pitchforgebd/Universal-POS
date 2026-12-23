{{-- $packages, $methods, $start (Y-m-d), $package_id (chosen one) --}}
@php $chosen = old('package_id', $package_id ?? optional($packages->first())->id); $how = old('paid_how', 'full'); @endphp
<div class="sc-fields js-plan">
    <div class="sc-field sc-field--full">
        <label>@lang('superadmin::saas.package')</label>
        <select name="package_id" class="form-control" required>
            @foreach ($packages as $p)
                <option value="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ (float) $p->price }}" data-interval="{{ $p->interval }}" data-count="{{ $p->interval_count }}" @if ($chosen == $p->id) selected @endif>{{ $p->name }} ({{ $p->price > 0 ? \Modules\Superadmin\Utils\FeeUtil::money($p->price) : __('superadmin::saas.no_price') }} / {{ $p->interval_count }} {{ __('lang_v1.' . $p->interval) }})</option>
            @endforeach
        </select>
    </div>
    <div class="sc-field">
        <label>@lang('superadmin::saas.start_date')</label>
        <input type="date" name="start_date" class="form-control" value="{{ old('start_date', $start) }}" required>
    </div>
    <div class="sc-field {{ $errors->has('end_date') ? 'has-error' : '' }}">
        <label>@lang('superadmin::saas.end_date')</label>
        <input type="date" name="end_date" class="form-control" value="{{ old('end_date') }}" required>
        <p class="sc-help">@lang('superadmin::saas.end_date_help')</p>
        @error('end_date')<p class="sc-error">{{ $message }}</p>@enderror
    </div>
    <div class="sc-field sc-field--full js-fee">
        <label>@lang('superadmin::saas.fee')</label>
        <input type="number" name="fee" class="form-control" value="{{ old('fee', (float) optional($packages->firstWhere('id', $chosen))->price) }}" min="0" step="0.01" required inputmode="decimal">
    </div>
    <div class="sc-field sc-field--full">
        <span class="sc-label">@lang('superadmin::saas.payment')</span>
        <div class="sc-choice">
            @foreach (['full' => 'paid_full', 'part' => 'paid_part', 'none' => 'paid_none', 'inst' => 'paid_inst', 'trial' => 'free_trial'] as $k => $l)
                <label><input type="radio" name="paid_how" value="{{ $k }}" @if ($how == $k) checked @endif><span>@lang('superadmin::saas.' . $l)</span></label>
            @endforeach
        </div>
    </div>
    <div class="sc-field sc-field--full js-trial" hidden>
        <span class="sc-label">@lang('superadmin::saas.trial_length')</span>
        <div class="sc-choice">
            @foreach ([7, 14, 30] as $d)<label><input type="radio" name="trial_days" value="{{ $d }}" @if (old('trial_days', 14) == $d) checked @endif><span>@lang('superadmin::saas.n_days', ['days' => $d])</span></label>@endforeach
        </div>
        <p class="sc-help">@lang('superadmin::saas.trial_help')</p>
    </div>
    <div class="sc-field js-inst" hidden>
        <label>@lang('superadmin::saas.parts')</label>
        <input type="number" name="installments" class="form-control" value="{{ old('installments', 3) }}" min="1" max="24" inputmode="numeric">
    </div>
    <div class="sc-field js-inst" hidden>
        <label>@lang('superadmin::saas.first_part_on')</label>
        <input type="date" name="first_installment" class="form-control" value="{{ old('first_installment', today()->addMonthNoOverflow()->toDateString()) }}">
    </div>
    <p class="sc-help sc-field--full js-inst js-inst-preview" style="margin:0" aria-live="polite" hidden></p>
    <div class="sc-field js-received {{ $errors->has('received') ? 'has-error' : '' }}">
        <label><span class="js-got-label">@lang('superadmin::saas.amount_received')</span><span class="js-now-label" hidden>@lang('superadmin::saas.received_now') <em>(@lang('superadmin::saas.optional'))</em></span></label>
        <input type="number" name="received" class="form-control" value="{{ old('received') }}" min="0" step="0.01" inputmode="decimal">
        @error('received')<p class="sc-error">{{ $message }}</p>@enderror
    </div>
    <div class="sc-field js-paid">
        <label>@lang('superadmin::saas.method')</label>
        {!! Form::select('method', $methods, old('method', 'cash'), ['class' => 'form-control']) !!}
    </div>
    <div class="sc-field js-paid">
        <label>@lang('superadmin::saas.reference') <em>(@lang('superadmin::saas.optional'))</em></label>
        <input name="reference" class="form-control" value="{{ old('reference') }}" maxlength="191" autocomplete="off">
    </div>
    <div class="sc-field js-due">
        <label>@lang('superadmin::saas.due_by')</label>
        <input type="date" name="payment_due_date" class="form-control" value="{{ old('payment_due_date', today()->addDays(7)->toDateString()) }}">
    </div>
    <div class="sc-field sc-field--full">
        <label>@lang('superadmin::saas.note') <em>(@lang('superadmin::saas.optional'))</em></label>
        <input name="note" class="form-control" value="{{ old('note') }}" placeholder="@lang('superadmin::saas.note_ph')" maxlength="1000" autocomplete="off">
    </div>
</div>
