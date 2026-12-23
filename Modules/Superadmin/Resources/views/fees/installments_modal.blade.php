@php use Modules\Superadmin\Utils\FeeUtil; @endphp
<div class="modal-dialog" role="document">
    <form method="post" action="{{ url('superadmin/fees/' . $subscription->business_id . '/installments/' . $subscription->id) }}" class="modal-content sc-once" id="split_form" data-rest="{{ $due }}">
        @csrf
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="@lang('messages.close')"><span aria-hidden="true">&times;</span></button><h4 class="modal-title">@lang('superadmin::saas.split_title')</h4></div>
        <div class="modal-body">
            @if ($due > 0)
                <p style="margin:0 0 16px">@lang('superadmin::saas.split_help', ['amount' => FeeUtil::money($due)])</p>
                <div class="sc-fields">
                    <div class="sc-field"><label for="split_n">@lang('superadmin::saas.parts')</label><input id="split_n" type="number" name="installments" class="form-control" value="3" min="1" max="24" required inputmode="numeric"></div>
                    <div class="sc-field"><label for="split_d">@lang('superadmin::saas.first_part_on')</label><input id="split_d" type="date" name="first_installment" class="form-control" value="{{ today()->addMonthNoOverflow()->toDateString() }}" required></div>
                </div>
                <p class="sc-help js-inst-preview" aria-live="polite"></p>
            @else
                <p>@lang('superadmin::saas.nothing_to_split')</p>
            @endif
        </div>
        <div class="modal-footer"><button type="button" class="sc-btn" data-dismiss="modal">@lang('superadmin::saas.cancel')</button> @if ($due > 0)<button type="submit" class="sc-btn sc-btn--primary">@lang('superadmin::saas.save_changes')</button>@endif</div>
    </form>
</div>
<script>
(function () {
    var f = $('#split_form'), show = function () { f.find('.js-inst-preview').text(scParts(f.data('rest'), $('#split_n').val(), $('#split_d').val())); };
    f.on('input change', 'input', show);
    show();
})();
</script>
