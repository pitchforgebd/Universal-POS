<div class="pos-tab-content">
    <div class="row">
    	<div class="col-xs-4">
            <div class="form-group">
            	{!! Form::label('APP_NAME', __('superadmin::lang.app_name') . ':') !!}
            	{!! Form::text('APP_NAME', $default_values['APP_NAME'], ['class' => 'form-control','placeholder' => __('superadmin::lang.app_name')]); !!}
            </div>
        </div>
        <div class="col-xs-4">
            <div class="form-group">
            	{!! Form::label('APP_TITLE', __('superadmin::lang.app_title') . ':') !!}
            	{!! Form::text('APP_TITLE', $default_values['APP_TITLE'], ['class' => 'form-control','placeholder' => __('superadmin::lang.app_title')]); !!}
            </div>
        </div>
        <div class="col-xs-4">
            <div class="form-group">
            	{!! Form::label('APP_LOCALE', __('superadmin::lang.app_default_language') . ':') !!}
            	{!! Form::select('APP_LOCALE', $languages, $default_values['APP_LOCALE'], ['class' => 'form-control']); !!}
            </div>
        </div>
    </div>
    <div class="row">
        {{-- Public sign-up is closed for good: subscribers are added from the console. The terms kept
             for the sign-up form stay stored, only their fields are gone. --}}
        <div class="col-xs-12"><p class="help-block">@lang('superadmin::saas.registration_closed')</p></div>
        <div class="col-xs-4">
            <div class="form-group">
                {!! Form::label('GOOGLE_MAP_API_KEY', __('superadmin::lang.google_map_api_key') . ':') !!}
                {!! Form::text('GOOGLE_MAP_API_KEY', $default_values['GOOGLE_MAP_API_KEY'], ['class' => 'form-control','placeholder' => __('superadmin::lang.google_map_api_key')]); !!}
            </div>
        </div>
        <div class="clearfix"></div>
        <div class="col-xs-4">
            <div class="form-group">
                {!! Form::label('ENABLE_RECAPTCHA', __('superadmin::lang.google_recaptcha') . ':') !!}
                <br>
                <label>
                    {!! Form::checkbox('ENABLE_RECAPTCHA', 1, !empty($default_values['ENABLE_RECAPTCHA']), ['class' => 'input-icheck']) !!}
                    @lang('superadmin::lang.enable_google_recaptcha')
                </label>
                <br>
                <small class="form-text text-muted">
                    @lang('superadmin::lang.google_recaptcha_version_2')
                </small>            
            </div>
        </div>
        <div class="col-xs-4">
            <div class="form-group">
                {!! Form::label('GOOGLE_RECAPTCHA_KEY', __('superadmin::lang.google_recaptcha_key') . ':') !!}
                {!! Form::text('GOOGLE_RECAPTCHA_KEY', $default_values['GOOGLE_RECAPTCHA_KEY'], ['class' => 'form-control','placeholder' => __('superadmin::lang.google_recaptcha_key')]) !!}
            </div>
        </div>
        <div class="col-xs-4">
            <div class="form-group">
                {!! Form::label('GOOGLE_RECAPTCHA_SECRET', __('superadmin::lang.google_recaptcha_secret') . ':') !!}
                {!! Form::text('GOOGLE_RECAPTCHA_SECRET', $default_values['GOOGLE_RECAPTCHA_SECRET'], ['class' => 'form-control','placeholder' => __('superadmin::lang.google_recaptcha_secret')]) !!}
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-xs-12">
            <h4>@lang('superadmin::lang.image_compression_settings')</h4>
        </div>
        <div class="col-xs-12">
            <div class="form-group">
                <label>
                    {!! Form::checkbox('enable_image_compression', 1, !empty($settings['enable_image_compression']), ['class' => 'input-icheck']) !!}
                    @lang('superadmin::lang.enable_image_compression')
                </label>
                <p class="help-block">@lang('superadmin::lang.enable_image_compression_help')</p>
            </div>
        </div>
    </div>
</div>
