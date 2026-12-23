@php $print = action([\App\Http\Controllers\ChallanController::class, 'print'], [$row->id]); @endphp
<div class="btn-group">
    <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info tw-w-max dropdown-toggle" data-toggle="dropdown" aria-expanded="false">@lang('messages.actions') <span class="caret"></span></button>
    <ul class="dropdown-menu dropdown-menu-left" role="menu">
        <li><a href="#" class="print-invoice" data-href="{{ $print }}"><i class="fas fa-print" aria-hidden="true"></i> @lang('challan.print')</a></li>
        <li><a href="#" class="print-invoice" data-href="{{ $print }}?copies=2"><i class="fas fa-copy" aria-hidden="true"></i> @lang('challan.print_two')</a></li>
        <li><a href="#" class="btn-modal" data-container=".view_modal" data-href="{{ action([\App\Http\Controllers\ChallanController::class, 'form'], [$row->transaction_id]) }}"><i class="fas fa-edit" aria-hidden="true"></i> @lang('messages.edit')</a></li>
        <li><a href="#" class="challan-delivered" data-href="{{ action([\App\Http\Controllers\ChallanController::class, 'toggleDelivered'], [$row->id]) }}"><i class="fas fa-truck" aria-hidden="true"></i> {{ __($row->delivered_at ? 'challan.mark_pending' : 'challan.mark_delivered') }}</a></li>
        @if($can_delete)
            <li><a href="#" class="challan-delete" data-href="{{ action([\App\Http\Controllers\ChallanController::class, 'destroy'], [$row->id]) }}"><i class="fas fa-trash" aria-hidden="true"></i> @lang('messages.delete')</a></li>
        @endif
    </ul>
</div>
