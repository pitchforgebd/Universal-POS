@php
    $owner = optional(optional($business)->owner);
    $loc = optional(optional($business)->locations)->first();
    $val = function ($k, $d = null) { return old($k, $d); };
    $err = function ($k) use ($errors) { return $errors->has($k) ? 'has-error' : ''; };
@endphp
<section class="sc-panel">
    <div class="sc-panel-head"><div><h2>@lang('superadmin::saas.step_shop')</h2><p>@lang('superadmin::saas.step_shop_help')</p></div></div>
    <div class="sc-panel-body sc-fields">
        <div class="sc-field {{ $err('name') }}">
            <label for="name">@lang('superadmin::saas.shop_name')</label>
            <input class="form-control" id="name" name="name" value="{{ $val('name', optional($business)->name) }}" maxlength="191" required autocomplete="off">
            @error('name')<p class="sc-error">{{ $message }}</p>@enderror
        </div>
        <div class="sc-field {{ $err('mobile') }}">
            <label for="mobile">@lang('superadmin::saas.mobile')</label>
            <input class="form-control" id="mobile" name="mobile" type="tel" value="{{ $val('mobile', $owner->contact_number ?: optional($loc)->mobile) }}" placeholder="01XXXXXXXXX" maxlength="20" required autocomplete="off">
            <p class="sc-help">@lang('superadmin::saas.mobile_help')</p>
            @error('mobile')<p class="sc-error">{{ $message }}</p>@enderror
        </div>
        <div class="sc-field sc-field--full {{ $err('address') }}">
            <label for="address">@lang('superadmin::saas.address') <em>(@lang('superadmin::saas.optional'))</em></label>
            <input class="form-control" id="address" name="address" value="{{ $val('address', optional($loc)->landmark) }}" placeholder="@lang('superadmin::saas.address_ph')" autocomplete="off">
        </div>
        <div class="sc-field">
            <label for="city">@lang('superadmin::saas.city') <em>(@lang('superadmin::saas.optional'))</em></label>
            <input class="form-control" id="city" name="city" value="{{ $val('city', optional($loc)->city) }}" autocomplete="off">
        </div>
        <div class="sc-field">
            <label for="state">@lang('superadmin::saas.district') <em>(@lang('superadmin::saas.optional'))</em></label>
            <input class="form-control" id="state" name="state" list="districts" value="{{ $val('state', optional($loc)->state) }}" autocomplete="off">
            <datalist id="districts">@foreach ($districts as $d)<option value="{{ $d }}">@endforeach</datalist>
        </div>
        <div class="sc-field {{ $err('zip_code') }}">
            <label for="zip_code">@lang('superadmin::saas.post_code') <em>(@lang('superadmin::saas.optional'))</em></label>
            <input class="form-control" id="zip_code" name="zip_code" value="{{ $val('zip_code', optional($loc)->zip_code) }}" maxlength="7" autocomplete="off">
            @error('zip_code')<p class="sc-error">{{ $message }}</p>@enderror
        </div>
        <div class="sc-field">
            <label for="bin">@lang('superadmin::saas.bin') <em>(@lang('superadmin::saas.optional'))</em></label>
            <input class="form-control" id="bin" name="bin" value="{{ $val('bin', optional($business)->tax_number_1) }}" autocomplete="off">
        </div>
    </div>
</section>
<section class="sc-panel">
    <div class="sc-panel-head"><div><h2>@lang('superadmin::saas.step_login')</h2><p>@lang('superadmin::saas.step_login_help')</p></div></div>
    <div class="sc-panel-body sc-fields">
        <div class="sc-field {{ $err('owner_name') }}">
            <label for="owner_name">@lang('superadmin::saas.owner_name')</label>
            <input class="form-control" id="owner_name" name="owner_name" value="{{ $val('owner_name', trim($owner->first_name . ' ' . $owner->last_name)) }}" required autocomplete="off">
            @error('owner_name')<p class="sc-error">{{ $message }}</p>@enderror
        </div>
        <div class="sc-field {{ $err('email') }}">
            <label for="email">@lang('superadmin::saas.email') <em>(@lang('superadmin::saas.optional'))</em></label>
            <input class="form-control" id="email" name="email" type="email" value="{{ $val('email', $owner->email) }}" autocomplete="off">
            @error('email')<p class="sc-error">{{ $message }}</p>@enderror
        </div>
        <div class="sc-field {{ $err('username') }}">
            <label for="username">@lang('superadmin::saas.username')</label>
            <input class="form-control" id="username" name="username" value="{{ $val('username', $owner->username) }}" minlength="4" maxlength="50" pattern="[A-Za-z0-9._@\-]+" required autocomplete="off" autocapitalize="none" spellcheck="false">
            <p class="sc-help js-username-help">@lang('superadmin::saas.username_help')</p>
            @error('username')<p class="sc-error">{{ $message }}</p>@enderror
        </div>
        @if (empty($business))
            <div class="sc-field {{ $err('password') }}">
                <label for="password">@lang('superadmin::saas.password')</label>
                <div class="sc-with-btn">
                    <input class="form-control" id="password" name="password" type="text" minlength="6" required autocomplete="new-password" autocapitalize="none" spellcheck="false">
                    <button type="button" class="sc-btn js-generate">@lang('superadmin::saas.generate')</button>
                </div>
                <p class="sc-help">@lang('superadmin::saas.password_help')</p>
                @error('password')<p class="sc-error">{{ $message }}</p>@enderror
            </div>
        @endif
        <div class="sc-field">
            <label for="language">@lang('superadmin::saas.language')</label>
            {!! Form::select('language', $languages, $val('language', $owner->language ?: config('app.locale')), ['id' => 'language', 'class' => 'form-control']) !!}
        </div>
    </div>
</section>
@php $scOn = $errors->any() ? (array) old('features', []) : $features_on; @endphp
<section class="sc-panel">
    <div class="sc-panel-head"><div><h2>@lang('superadmin::saas.features')</h2><p>@lang('superadmin::saas.features_help')</p></div></div>
    <div class="sc-panel-body sc-features">
        @foreach ($features as $f)
            <label><input type="checkbox" name="features[]" value="{{ $f }}" @if (in_array($f, $scOn)) checked @endif><span>@lang('superadmin::saas.feat_' . $f)<small>@lang('superadmin::saas.feat_' . $f . '_h')</small></span></label>
        @endforeach
    </div>
</section>
