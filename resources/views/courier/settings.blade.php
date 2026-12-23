@extends('layouts.app')
@section('title', __('courier.courier_settings'))

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('courier.courier_settings')</h1>
    <p class="text-muted" style="margin:4px 0 0;">@lang('courier.settings_help')</p>
</section>

<section class="content">
{!! Form::open(['url' => action([\App\Http\Controllers\CourierController::class, 'updateSettings']), 'method' => 'post', 'id' => 'courier_settings_form']) !!}

@php
    $secretPlaceholder = function ($value) {
        return ! empty($value) ? __('courier.saved_keep') : '';
    };
@endphp

{{-- Steadfast --}}
@component('components.widget', ['title' => 'Steadfast'])
    @php $s = $settings['steadfast']; @endphp
    <div class="row">
        <div class="col-sm-12">
            <div class="checkbox"><label>
                {!! Form::checkbox('courier[steadfast][enabled]', 1, ! empty($s['enabled']), ['class' => 'input-icheck']) !!} @lang('courier.enable_courier', ['courier' => 'Steadfast'])
            </label></div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                {!! Form::label('steadfast_api_key', 'API key:') !!}
                {!! Form::text('courier[steadfast][api_key]', $s['api_key'] ?? '', ['class' => 'form-control', 'id' => 'steadfast_api_key', 'autocomplete' => 'off']) !!}
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                {!! Form::label('steadfast_secret_key', 'Secret key:') !!}
                {!! Form::password('courier[steadfast][secret_key]', ['class' => 'form-control', 'id' => 'steadfast_secret_key', 'autocomplete' => 'new-password', 'placeholder' => $secretPlaceholder($s['secret_key'] ?? '')]) !!}
            </div>
        </div>
        <div class="col-sm-12">
            <p class="help-block">@lang('courier.steadfast_help')</p>
            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm courier-test" data-courier="steadfast">@lang('courier.test_connection')</button>
            <span class="courier-test-result" data-courier="steadfast" style="margin-left:8px;"></span>
        </div>
    </div>
@endcomponent

{{-- Pathao --}}
@component('components.widget', ['title' => 'Pathao'])
    @php $s = $settings['pathao']; @endphp
    <div class="row">
        <div class="col-sm-6">
            <div class="checkbox"><label>
                {!! Form::checkbox('courier[pathao][enabled]', 1, ! empty($s['enabled']), ['class' => 'input-icheck']) !!} @lang('courier.enable_courier', ['courier' => 'Pathao'])
            </label></div>
        </div>
        <div class="col-sm-6">
            <div class="checkbox"><label>
                {!! Form::checkbox('courier[pathao][sandbox]', 1, ! empty($s['sandbox']), ['class' => 'input-icheck']) !!} @lang('courier.sandbox_mode')
            </label></div>
        </div>
        <div class="col-sm-3">
            <div class="form-group">
                {!! Form::label('pathao_client_id', 'Client ID:') !!}
                {!! Form::text('courier[pathao][client_id]', $s['client_id'] ?? '', ['class' => 'form-control', 'id' => 'pathao_client_id', 'autocomplete' => 'off']) !!}
            </div>
        </div>
        <div class="col-sm-3">
            <div class="form-group">
                {!! Form::label('pathao_client_secret', 'Client secret:') !!}
                {!! Form::password('courier[pathao][client_secret]', ['class' => 'form-control', 'id' => 'pathao_client_secret', 'autocomplete' => 'new-password', 'placeholder' => $secretPlaceholder($s['client_secret'] ?? '')]) !!}
            </div>
        </div>
        <div class="col-sm-3">
            <div class="form-group">
                {!! Form::label('pathao_username', __('courier.merchant_email') . ':') !!}
                {!! Form::text('courier[pathao][username]', $s['username'] ?? '', ['class' => 'form-control', 'id' => 'pathao_username', 'autocomplete' => 'off']) !!}
            </div>
        </div>
        <div class="col-sm-3">
            <div class="form-group">
                {!! Form::label('pathao_password', __('courier.merchant_password') . ':') !!}
                {!! Form::password('courier[pathao][password]', ['class' => 'form-control', 'id' => 'pathao_password', 'autocomplete' => 'new-password', 'placeholder' => $secretPlaceholder($s['password'] ?? '')]) !!}
            </div>
        </div>
        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('pathao_store_id', __('courier.pickup_store') . ':') !!}
                <select name="courier[pathao][store_id]" id="pathao_store_id" class="form-control">
                    @if(! empty($s['store_id']))
                        <option value="{{ $s['store_id'] }}" selected>#{{ $s['store_id'] }}</option>
                    @else
                        <option value="">@lang('courier.load_stores_first')</option>
                    @endif
                </select>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('pathao_delivery_type', __('courier.delivery_type') . ':') !!}
                {!! Form::select('courier[pathao][delivery_type]', ['48' => __('courier.normal_delivery'), '12' => __('courier.on_demand_delivery')], $s['delivery_type'] ?? '48', ['class' => 'form-control', 'id' => 'pathao_delivery_type']) !!}
            </div>
        </div>
        <div class="col-sm-4">
            <div class="form-group">
                {!! Form::label('pathao_default_weight', __('courier.default_weight') . ':') !!}
                {!! Form::number('courier[pathao][default_weight]', $s['default_weight'] ?? '0.5', ['class' => 'form-control', 'id' => 'pathao_default_weight', 'step' => '0.1', 'min' => '0.5', 'max' => '10']) !!}
            </div>
        </div>
        <div class="col-sm-12">
            <p class="help-block">@lang('courier.pathao_help')</p>
            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm courier-test" data-courier="pathao">@lang('courier.test_and_load_stores')</button>
            <span class="courier-test-result" data-courier="pathao" style="margin-left:8px;"></span>
        </div>
    </div>
@endcomponent

{{-- RedX --}}
@component('components.widget', ['title' => 'RedX'])
    @php $s = $settings['redx']; @endphp
    <div class="row">
        <div class="col-sm-6">
            <div class="checkbox"><label>
                {!! Form::checkbox('courier[redx][enabled]', 1, ! empty($s['enabled']), ['class' => 'input-icheck']) !!} @lang('courier.enable_courier', ['courier' => 'RedX'])
            </label></div>
        </div>
        <div class="col-sm-6">
            <div class="checkbox"><label>
                {!! Form::checkbox('courier[redx][sandbox]', 1, ! empty($s['sandbox']), ['class' => 'input-icheck']) !!} @lang('courier.sandbox_mode')
            </label></div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                {!! Form::label('redx_access_token', __('courier.access_token') . ':') !!}
                {!! Form::password('courier[redx][access_token]', ['class' => 'form-control', 'id' => 'redx_access_token', 'autocomplete' => 'new-password', 'placeholder' => $secretPlaceholder($s['access_token'] ?? '')]) !!}
            </div>
        </div>
        <div class="col-sm-3">
            <div class="form-group">
                {!! Form::label('redx_pickup_store_id', __('courier.pickup_store_id') . ':') !!}
                {!! Form::number('courier[redx][pickup_store_id]', $s['pickup_store_id'] ?? '', ['class' => 'form-control', 'id' => 'redx_pickup_store_id', 'placeholder' => __('courier.optional')]) !!}
            </div>
        </div>
        <div class="col-sm-3">
            <div class="form-group">
                {!! Form::label('redx_default_weight', __('courier.default_weight') . ':') !!}
                {!! Form::number('courier[redx][default_weight]', $s['default_weight'] ?? '0.5', ['class' => 'form-control', 'id' => 'redx_default_weight', 'step' => '0.1', 'min' => '0.1']) !!}
            </div>
        </div>
        <div class="col-sm-12">
            <p class="help-block">@lang('courier.redx_help')</p>
            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm courier-test" data-courier="redx">@lang('courier.test_connection')</button>
            <span class="courier-test-result" data-courier="redx" style="margin-left:8px;"></span>
        </div>
    </div>
@endcomponent

<div class="row">
    <div class="col-sm-12 text-right">
        <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-lg">@lang('messages.save')</button>
    </div>
</div>
{!! Form::close() !!}
</section>
@endsection

@section('javascript')
<script type="text/javascript">
$(document).on('click', '.courier-test', function () {
    var btn = $(this), courier = btn.data('courier');
    var out = $('.courier-test-result[data-courier="' + courier + '"]');
    btn.prop('disabled', true);
    out.removeClass('text-success text-danger').addClass('text-muted').text(@json(__('courier.checking')));
    $.ajax({
        method: 'POST',
        url: '/courier/test/' + courier,
        data: $('#courier_settings_form').serialize(),
        dataType: 'json',
        success: function (r) {
            out.removeClass('text-muted').addClass(r.success ? 'text-success' : 'text-danger').text(r.msg);
            if (r.success && r.stores) {
                var sel = $('#pathao_store_id'), cur = sel.val();
                sel.empty();
                $.each(r.stores, function (id, name) {
                    sel.append($('<option>').val(id).text(name + ' (#' + id + ')'));
                });
                if (cur && sel.find('option[value="' + cur + '"]').length) { sel.val(cur); }
            }
        },
        error: function () {
            out.removeClass('text-muted').addClass('text-danger').text(@json(__('messages.something_went_wrong')));
        },
        complete: function () { btn.prop('disabled', false); }
    });
});
</script>
@endsection
