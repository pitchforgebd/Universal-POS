@extends('layouts.app')
@section('title', $business->name)
@php
    use Modules\Superadmin\Utils\FeeUtil;
    $owner = $business->owner;
    $mobile = $row->mobile ?? ($owner->contact_number ?: optional($business->locations->first())->mobile);
    $loc = $business->locations->first();
    $renewUrl = action([\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController::class, 'create'], ['business_id' => $business->id]);
    $login = session('new_login');
@endphp
@section('content')
<div class="sc-page">
    <header class="sc-head">
        <div>
            <h1>{{ $business->name }} @if ($row) @include('superadmin::business.partials.status_chip', ['status' => $row->status, 'trial' => $row->on_trial && $row->days_left >= 0]) @endif</h1>
            <p>{{ trim($owner->first_name . ' ' . $owner->last_name) }}{{ $mobile ? ' · ' . $mobile : '' }} · @lang('superadmin::saas.added_on') {{ FeeUtil::date($business->created_at) }}</p>
        </div>
        @if ($row && auth()->user()->can('saas.fees'))
            <div class="sc-actions">
                @if ($wa)
                    <a class="sc-btn sc-btn--wa" href="{{ $wa }}" target="_blank" rel="noopener">@include('superadmin::layouts.partials.icon', ['name' => 'whatsapp']) @lang('superadmin::saas.remind_whatsapp')</a>
                @endif
                <button type="button" class="sc-btn btn-modal" data-href="{{ $renewUrl }}" data-container=".view_modal">@include('superadmin::layouts.partials.icon', ['name' => 'refresh']) {{ $row->end_date ? __('superadmin::saas.renew') : __('superadmin::saas.give_plan') }}</button>
                <button type="button" class="sc-btn sc-btn--primary btn-modal" data-href="{{ url('superadmin/fees/' . $business->id . '/receive') }}" data-container=".view_modal">@include('superadmin::layouts.partials.icon', ['name' => 'cash']) @lang('superadmin::saas.receive_fee')</button>
            </div>
        @endif
    </header>

    @if ($login)
        @php
            $msg = __('superadmin::saas.login_message', ['app' => config('app.name'), 'shop' => $business->name]) . "\n\n"
                . __('superadmin::saas.login_page') . ': ' . url('login') . "\n"
                . __('superadmin::saas.username') . ': ' . $login['username'] . "\n"
                . __('superadmin::saas.password') . ': ' . $login['password'] . "\n\n"
                . __('superadmin::saas.login_message_change');
            $waLogin = FeeUtil::whatsappLink($mobile, $msg);
        @endphp
        <section class="sc-panel sc-created">
            <div class="sc-panel-head"><div><h2>@lang('superadmin::saas.created_title', ['shop' => $business->name])</h2><p>@lang('superadmin::saas.created_sub')</p></div></div>
            <div class="sc-panel-body">
                <dl class="sc-cred">
                    <div><dt>@lang('superadmin::saas.login_page')</dt><dd>{{ url('login') }}</dd></div>
                    <div><dt>@lang('superadmin::saas.username')</dt><dd>{{ $login['username'] }}</dd></div>
                    <div><dt>@lang('superadmin::saas.password')</dt><dd>{{ $login['password'] }}</dd></div>
                </dl>
                <pre id="login_text" hidden>{{ $msg }}</pre>
                <div class="sc-actions">
                    <button type="button" class="sc-btn" data-copy="#login_text" data-done="@lang('superadmin::saas.copied')">@include('superadmin::layouts.partials.icon', ['name' => 'copy']) <span>@lang('superadmin::saas.copy_details')</span></button>
                    @if ($waLogin)<a class="sc-btn sc-btn--wa" href="{{ $waLogin }}" target="_blank" rel="noopener">@include('superadmin::layouts.partials.icon', ['name' => 'whatsapp']) @lang('superadmin::saas.send_whatsapp')</a>@endif
                </div>
            </div>
        </section>
    @endif

    @if (empty($row))
        <section class="sc-panel"><p class="sc-empty">@lang('superadmin::saas.own_business')</p></section>
    @endif

    <div class="sc-cols">
        <div class="sc-stack">
            @if ($row)
                <section class="sc-panel">
                    <div class="sc-panel-head"><h2>@lang('superadmin::saas.current_plan')</h2>@if ($current)<span class="sc-chip">{{ optional($current->package)->name }}</span>@endif</div>
                    @if ($current)
                        @php
                            $total = max(1, $current->start_date->diffInDays($current->end_date));
                            $used = min(100, max(0, round($current->start_date->diffInDays(today(), false) / $total * 100)));
                        @endphp
                        <div class="sc-panel-body">
                            <dl class="sc-slip">
                                <div><dt>@lang('superadmin::saas.period')</dt><dd>{{ FeeUtil::date($current->start_date) }} - {{ FeeUtil::date($current->end_date) }}</dd></div>
                            </dl>
                            <div class="sc-meter {{ $row->days_left <= 30 ? 'is-warn' : '' }}"><i style="width: {{ $used }}%"></i></div>
                            <span class="sc-sub">@include('superadmin::business.partials.days', ['days' => $row->days_left])</span>
                            <dl class="sc-slip" style="margin-top:8px">
                                <div class="sc-total"><dt>@lang('superadmin::saas.fee')</dt><dd class="sc-num">{{ FeeUtil::money($current->package_price) }}</dd></div>
                                <div><dt>@lang('superadmin::saas.paid')</dt><dd class="sc-num">{{ FeeUtil::money($current->paid) }}</dd></div>
                                <div><dt>@lang('superadmin::saas.due')</dt><dd class="sc-num {{ $current->due > 0 ? 'sc-neg' : '' }}">{{ FeeUtil::money($current->due) }}</dd></div>
                            </dl>
                            @if ($current->due > 0 && auth()->user()->can('saas.fees'))
                                <button type="button" class="sc-btn sc-btn--sm btn-modal" style="margin-top:10px" data-href="{{ url('superadmin/fees/' . $business->id . '/installments/' . $current->id) }}" data-container=".view_modal">{{ $installments->isEmpty() ? __('superadmin::saas.split_due') : __('superadmin::saas.split_again') }}</button>
                            @endif
                            @if ($current->note)<p class="sc-help">@lang('superadmin::saas.note'): {{ $current->note }}</p>@endif
                        </div>
                        @if ($installments->isNotEmpty())<div class="sc-panel-body--table sc-parts">@include('superadmin::fees.installments_table')</div>@endif
                    @else
                        <p class="sc-empty">@lang('superadmin::saas.no_plan_yet')</p>
                    @endif
                </section>
            @endif

            <section class="sc-panel" style="overflow:hidden">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.usage')</h2></div>
                <div class="sc-usage">
                    @foreach (['locations', 'users', 'products'] as $k)
                        <div><dl><dt>@lang('superadmin::saas.' . $k)</dt><dd>{{ $usage[$k] }}</dd></dl></div>
                    @endforeach
                    <div><dl><dt>@lang('superadmin::saas.invoices_30')</dt><dd>{{ $usage['invoices'] }}</dd></dl></div>
                    <div><dl><dt>@lang('superadmin::saas.last_sale')</dt><dd>{{ $usage['last_sale'] ? FeeUtil::date($usage['last_sale']) : __('superadmin::saas.never') }}</dd></dl></div>
                </div>
            </section>

            @if ($row)
                <section class="sc-panel">
                    <div class="sc-panel-head"><h2>@lang('superadmin::saas.payments')</h2></div>
                    @if ($payments->isEmpty())
                        <p class="sc-empty">@lang('superadmin::saas.no_payments_yet')</p>
                    @else
                        <div class="sc-panel-body--table"><table class="sc-table">
                            <thead><tr><th>@lang('superadmin::saas.date')</th><th>@lang('superadmin::saas.method')</th><th class="sc-r">@lang('superadmin::saas.amount')</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($payments as $p)
                                    <tr>
                                        <td>{{ FeeUtil::date($p->paid_on) }}<span class="sc-sub">{{ optional($p->receiver)->first_name }}</span></td>
                                        <td>{{ FeeUtil::methodLabel($p->method) }}<span class="sc-sub">{{ $p->reference }}</span></td>
                                        <td class="sc-r sc-num">{{ FeeUtil::money($p->amount) }}</td>
                                        <td>@can('saas.fees') @include('superadmin::fees.payment_actions') @endcan</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    @endif
                </section>

                <section class="sc-panel">
                    <div class="sc-panel-head"><h2>@lang('superadmin::saas.subscription_history')</h2></div>
                    @if ($subscriptions->isEmpty())
                        <p class="sc-empty">@lang('superadmin::saas.no_plan_yet')</p>
                    @else
                        <div class="sc-panel-body--table"><table class="sc-table">
                            <thead><tr><th>@lang('superadmin::saas.package')</th><th>@lang('superadmin::saas.period')</th><th>@lang('superadmin::saas.status')</th><th class="sc-r">@lang('superadmin::saas.fee')</th><th class="sc-r">@lang('superadmin::saas.due')</th></tr></thead>
                            <tbody>
                                @foreach ($subscriptions as $s)
                                    <tr>
                                        <td>{{ $s->package_details['name'] ?? optional($s->package)->name }}<span class="sc-sub">@lang('superadmin::saas.added_by') {{ optional($s->created_user)->first_name }}</span></td>
                                        <td>{{ $s->start_date ? FeeUtil::date($s->start_date) . ' - ' . FeeUtil::date($s->end_date) : '' }}</td>
                                        <td><span class="sc-chip {{ $s->status == 'approved' ? 'sc-chip--active' : ($s->status == 'waiting' ? 'sc-chip--expiring' : 'sc-chip--expired') }}">@lang('superadmin::lang.' . $s->status)</span></td>
                                        <td class="sc-r sc-num">{{ FeeUtil::money($s->package_price) }}</td>
                                        <td class="sc-r sc-num {{ $s->due > 0 ? 'sc-neg' : '' }}">{{ FeeUtil::money($s->due) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    @endif
                </section>
            @endif

            <section class="sc-panel">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.users')</h2></div>
                <div class="sc-panel-body"><div class="table-responsive">
                    <table class="table" id="users_table" style="width:100%">
                        <thead><tr><th>@lang('superadmin::saas.username')</th><th>@lang('user.name')</th><th>@lang('user.role')</th><th>@lang('superadmin::saas.email')</th><th>@lang('superadmin::saas.actions')</th></tr></thead>
                    </table>
                </div></div>
            </section>
        </div>

        <div class="sc-stack">
            @if ($row) @include('superadmin::business.partials.notes') @endif
            <section class="sc-panel">
                <div class="sc-panel-head"><h2>@lang('superadmin::saas.owner_contact')</h2>@if ($row && auth()->user()->can('saas.add_shops'))<a class="sc-link" href="{{ url('superadmin/business/' . $business->id . '/edit') }}">@lang('superadmin::saas.edit')</a>@endif</div>
                <div class="sc-panel-body">
                    <dl class="sc-slip">
                        <div><dt>@lang('superadmin::saas.owner_name')</dt><dd>{{ trim($owner->first_name . ' ' . $owner->last_name) }}</dd></div>
                        <div><dt>@lang('superadmin::saas.username')</dt><dd>{{ $owner->username }}</dd></div>
                        <div><dt>@lang('superadmin::saas.mobile')</dt><dd>{{ $mobile }}</dd></div>
                        <div><dt>@lang('superadmin::saas.email')</dt><dd>{{ $owner->email }}</dd></div>
                        <div><dt>@lang('superadmin::saas.address')</dt><dd>{{ implode(', ', array_unique(array_filter([optional($loc)->landmark, optional($loc)->city, optional($loc)->state, optional($loc)->zip_code]))) }}</dd></div>
                        <div><dt>@lang('superadmin::saas.bin')</dt><dd>{{ $business->tax_number_1 }}</dd></div>
                        @if ($created_by)<div><dt>@lang('superadmin::saas.added_by')</dt><dd>{{ $created_by->first_name }} {{ $created_by->last_name }}</dd></div>@endif
                    </dl>
                </div>
            </section>
            @if ($business->locations->count() > 1)
                <section class="sc-panel">
                    <div class="sc-panel-head"><h2>@lang('superadmin::saas.locations')</h2></div>
                    <ul class="sc-list">@foreach ($business->locations as $l)<li><div>{{ $l->name }}<span class="sc-sub">{{ implode(', ', array_filter([$l->landmark, $l->city])) }}</span></div></li>@endforeach</ul>
                </section>
            @endif
            @if ($tickets->isNotEmpty())
                <section class="sc-panel">
                    <div class="sc-panel-head"><h2>@lang('superadmin::saas.tickets')</h2></div>
                    <ul class="sc-list">@foreach ($tickets as $t)<li><div><a class="sc-shop" href="{{ url('superadmin/tickets/' . $t->id) }}">{{ $t->subject }}</a><span class="sc-sub">{{ FeeUtil::date($t->last_message_at) }}</span></div><span class="sc-chip sc-chip--{{ ['open' => 'expiring', 'answered' => 'active', 'closed' => 'plain'][$t->status] }}">@lang('superadmin::saas.ticket_' . $t->status)</span></li>@endforeach</ul>
                </section>
            @endif
            @if ($guide)
                <section class="sc-panel">
                    <div class="sc-panel-head"><div><h2>@lang('superadmin::saas.guide_progress')</h2><p>@lang('superadmin::saas.guide_done', ['done' => count(array_filter(array_column($guide, 'done'))), 'total' => count($guide)])</p></div></div>
                    <ul class="sc-list">@foreach ($guide as $g)<li><div>@lang('superadmin::saas.guide_' . $g['key'])</div><span class="sc-chip {{ $g['done'] ? 'sc-chip--active' : '' }}">{{ $g['done'] ? __('superadmin::saas.guide_is_done') : __('superadmin::saas.guide_not_yet') }}</span></li>@endforeach</ul>
                </section>
            @endif
            @if ($row)
                <section class="sc-panel">
                    <div class="sc-panel-head"><h2>@lang('superadmin::saas.actions')</h2>@can('saas.owner')<a class="sc-link" href="{{ url('superadmin/activity?business_id=' . $business->id) }}">@lang('superadmin::saas.activity')</a>@endcan</div>
                    <div class="sc-panel-body sc-stack" style="gap:8px">
                        @can('saas.fees')
                        @if ($sms_ready)<form method="post" action="{{ url('superadmin/fees/' . $business->id . '/sms') }}" class="sc-inline sc-once">@csrf<button class="sc-btn sc-btn--block">@include('superadmin::layouts.partials.icon', ['name' => 'phone']) @lang('superadmin::saas.remind_sms')</button></form>@endif
                        <form method="post" action="{{ url('superadmin/fees/' . $business->id . '/remind') }}" class="sc-inline">@csrf<button class="sc-btn sc-btn--block">@include('superadmin::layouts.partials.icon', ['name' => 'bell']) @lang('superadmin::saas.remind_in_app')</button></form>
                        @endcan
                        @can('saas.login_as')<a class="sc-btn" href="{{ route('sign-in-as-user', $owner->id) }}?save_current=true">@include('superadmin::layouts.partials.icon', ['name' => 'login']) @lang('superadmin::saas.login_as_owner')</a>@endcan
                        @can('saas.add_shops')<form method="post" action="{{ url('superadmin/' . $business->id . '/toggle-active/' . ($business->is_active ? 0 : 1)) }}" class="sc-inline" @if ($business->is_active) data-confirm="@lang('superadmin::saas.stop_login_confirm')" @endif>@csrf<button class="sc-btn sc-btn--block">@include('superadmin::layouts.partials.icon', ['name' => 'lock']) {{ $business->is_active ? __('superadmin::saas.stop_login') : __('superadmin::saas.open_login') }}</button></form>@endcan
                        @can('saas.owner')<button type="button" class="sc-btn sc-btn--danger" data-toggle="modal" data-target="#delete_modal">@include('superadmin::layouts.partials.icon', ['name' => 'trash']) @lang('superadmin::saas.delete_subscriber')</button>@endcan
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>
@include('superadmin::business.update_password_modal')
@if ($row && auth()->user()->can('saas.owner'))
    <div class="modal fade" id="delete_modal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document"><form method="post" action="{{ url('superadmin/business/' . $business->id) }}" class="modal-content sc-once">
            @csrf @method('delete')
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="@lang('messages.close')"><span aria-hidden="true">&times;</span></button><h4 class="modal-title">@lang('superadmin::saas.delete_subscriber')</h4></div>
            <div class="modal-body">
                <p>@lang('superadmin::saas.delete_warning')</p>
                <div class="sc-field"><label for="confirm_name">@lang('superadmin::saas.delete_type_name', ['name' => $business->name])</label><input class="form-control" id="confirm_name" name="confirm_name" required autocomplete="off"></div>
            </div>
            <div class="modal-footer"><button type="button" class="sc-btn" data-dismiss="modal">@lang('superadmin::saas.cancel')</button> <button type="submit" class="sc-btn sc-btn--danger">@lang('superadmin::saas.delete_forever')</button></div>
        </form></div>
    </div>
@endif
@endsection
@section('javascript')
<script>
$(function () {
    $('#users_table').DataTable({
        processing: true, serverSide: true, fixedHeader: false, buttons: [],
        ajax: @json(url('superadmin/users/' . $business->id)),
        columnDefs: [{ targets: [2, 4], orderable: false, searchable: false }],
        columns: [{ data: 'username' }, { data: 'full_name' }, { data: 'role' }, { data: 'email' }, { data: 'action' }]
    });
    $(document).on('click', '.update_user_password', function (e) {
        e.preventDefault();
        $('#user_id').val($(this).data('user_id'));
        $('span#user_name').text($(this).data('user_name'));
        $('#update_password_modal').modal('show');
    });
    var validator = $('form#password_update_form').validate();
    $('#update_password_modal').on('hidden.bs.modal', function () {
        validator.resetForm();
        $('form#password_update_form')[0].reset();
    });
    $(document).on('submit', 'form#password_update_form', function (e) {
        e.preventDefault();
        var btn = $(this).find('button[type="submit"]').attr('disabled', true);
        $.ajax({ method: 'post', url: $(this).attr('action'), dataType: 'json', data: $(this).serialize(),
            success: function (r) {
                if (r.success == true) { $('#update_password_modal').modal('hide'); toastr.success(r.msg); } else { toastr.error(r.msg); }
            },
            complete: function () { btn.attr('disabled', false); } });
    });
});
</script>
@endsection
