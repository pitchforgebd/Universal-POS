@php use Modules\Superadmin\Utils\FeeUtil; $renewUrl = action([\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController::class, 'create'], ['business_id' => $row->id]); @endphp
<div class="modal-dialog" role="document">
    <form method="post" action="{{ url('superadmin/fees/' . $row->id . '/receive') }}" class="modal-content sc-once">
        @csrf
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="@lang('messages.close')"><span aria-hidden="true">&times;</span></button><h4 class="modal-title">@lang('superadmin::saas.receive_title', ['shop' => $row->name])</h4></div>
        @if ($open->isEmpty())
            <div class="modal-body"><p>@lang('superadmin::saas.no_fee_open', ['shop' => $row->name])</p></div>
            <div class="modal-footer"><button type="button" class="sc-btn" data-dismiss="modal">@lang('superadmin::saas.cancel')</button> <button type="button" class="sc-btn sc-btn--primary btn-modal" data-href="{{ $renewUrl }}" data-container=".view_modal">{{ $row->end_date ? __('superadmin::saas.renew') : __('superadmin::saas.give_plan') }}</button></div>
        @else
            <div class="modal-body">
                <div class="sc-fields">
                    <div class="sc-field sc-field--full"><label>@lang('superadmin::saas.for_plan')</label>
                        <select name="subscription_id" class="form-control js-open-plan">
                            @foreach ($open as $s)<option value="{{ $s->id }}" data-due="{{ $s->due }}" data-ask="{{ $s->ask }}" data-parts="{{ $s->parts }}">{{ $s->package_details['name'] ?? '' }}, {{ FeeUtil::date($s->start_date) }} - {{ FeeUtil::date($s->end_date) }}: {{ FeeUtil::money($s->due) }}</option>@endforeach
                        </select>
                    </div>
                    <div class="sc-field"><label>@lang('superadmin::saas.amount_received')</label><input type="number" name="amount" class="form-control js-amount" value="{{ $open->first()->ask }}" max="{{ $open->first()->due }}" min="0.01" step="0.01" required inputmode="decimal"><p class="sc-help js-parts-help" @if (! $open->first()->parts) hidden @endif>@lang('superadmin::saas.parts_help')</p></div>
                    <div class="sc-field"><label>@lang('superadmin::saas.date_received')</label><input type="date" name="paid_on" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></div>
                    <div class="sc-field"><label>@lang('superadmin::saas.method')</label>{!! Form::select('method', $methods, 'cash', ['class' => 'form-control']) !!}</div>
                    <div class="sc-field"><label>@lang('superadmin::saas.reference') <em>(@lang('superadmin::saas.optional'))</em></label><input name="reference" class="form-control" maxlength="191" autocomplete="off"></div>
                    <div class="sc-field js-next-due" hidden><label>@lang('superadmin::saas.next_due_date')</label><input type="date" name="payment_due_date" class="form-control"></div>
                    <div class="sc-field sc-field--full"><label>@lang('superadmin::saas.note') <em>(@lang('superadmin::saas.optional'))</em></label><input name="note" class="form-control" maxlength="1000" autocomplete="off"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="sc-btn" data-dismiss="modal">@lang('superadmin::saas.cancel')</button> <button type="submit" class="sc-btn sc-btn--primary">@lang('superadmin::saas.save_payment')</button></div>
            <script>
            (function () {
                var due = function () { return parseFloat($('.js-open-plan option:selected').data('due')); };
                var parts = function () { return parseInt($('.js-open-plan option:selected').data('parts'), 10); };
                var part = function () { $('.js-next-due').attr('hidden', !!parts() || !((parseFloat($('.js-amount').val()) || 0) < due())); $('.js-parts-help').attr('hidden', !parts()); };
                $('.js-open-plan').on('change', function () { $('.js-amount').attr('max', due()).val($('.js-open-plan option:selected').data('ask')); part(); });
                $('.js-amount').on('input', part);
            })();
            </script>
        @endif
    </form>
</div>
