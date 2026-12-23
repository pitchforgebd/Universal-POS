<div class="modal-dialog" role="document">
    <form method="post" action="{{ action([\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController::class, 'store']) }}" class="modal-content sc-once" id="renew_form">
        @csrf
        <input type="hidden" name="business_id" value="{{ $business_id }}">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="@lang('messages.close')"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('superadmin::saas.renew_title', ['shop' => $row->name])</h4>
        </div>
        <div class="modal-body">
            @if ($packages->isEmpty())
                <p>@lang('superadmin::saas.no_packages_yet')</p>
            @else
                @if ($row->end_date && $row->days_left >= 0)<p class="sc-help" style="margin:0 0 14px">@lang('superadmin::saas.renew_help')</p>@endif
                @include('superadmin::business.partials.plan_fields', ['start' => $next_start, 'package_id' => $row->package_id])
            @endif
        </div>
        <div class="modal-footer">
            <button type="button" class="sc-btn" data-dismiss="modal">@lang('superadmin::saas.cancel')</button>
            @if ($packages->isNotEmpty())<button type="submit" class="sc-btn sc-btn--primary">{{ $row->end_date ? __('superadmin::saas.renew') : __('superadmin::saas.give_plan') }}</button>@endif
        </div>
    </form>
</div>
<script>scPlanForm('#renew_form .js-plan');</script>
