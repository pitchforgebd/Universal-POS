<div class="modal-dialog" role="document">
    <form method="post" action="{{ url('superadmin/notices/' . $notice->id) }}" class="modal-content sc-once">
        @csrf @method('put')
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="@lang('messages.close')"><span aria-hidden="true">&times;</span></button><h4 class="modal-title">@lang('superadmin::saas.edit_notice')</h4></div>
        <div class="modal-body">@include('superadmin::notices.fields')</div>
        <div class="modal-footer"><button type="button" class="sc-btn" data-dismiss="modal">@lang('superadmin::saas.cancel')</button> <button class="sc-btn sc-btn--primary">@lang('superadmin::saas.save_changes')</button></div>
    </form>
</div>
