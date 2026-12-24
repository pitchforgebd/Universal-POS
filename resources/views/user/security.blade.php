@extends('layouts.app')
@section('title', __('user.security'))

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('user.security')</h1>
</section>

<section class="content">
    @component('components.widget', ['title' => __('user.two_factor')])
        <p>@lang('user.two_factor_help')</p>
        @if (! empty($codes))
            <div class="alert alert-warning">
                <strong>@lang('user.two_factor_codes')</strong>
                <p>@lang('user.two_factor_codes_help')</p>
                <pre style="font-size:16px">{{ implode("\n", $codes) }}</pre>
            </div>
        @endif
        @if ($on)
            <p><strong>@lang('user.two_factor_is_on')</strong> @lang('user.two_factor_left', ['count' => $left])</p>
            @if (! $required)
                <form method="post" action="{{ url('user/security/off') }}" class="form-inline">
                    @csrf
                    <input type="password" name="password" class="form-control" required autocomplete="current-password" placeholder="@lang('user.current_password')" aria-label="@lang('user.current_password')">
                    <button class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-error tw-dw-btn-sm">@lang('user.two_factor_turn_off')</button>
                </form>
            @endif
        @else
            @if ($required)
                <div class="alert alert-warning">@lang('user.two_factor_required')</div>
            @endif
            <ol style="padding-left:20px;line-height:1.9;list-style:decimal">
                <li>@lang('user.two_factor_step_1')</li>
                <li>@lang('user.two_factor_step_2')
                    <div style="display:table;padding:12px;margin:8px 0;background:#fff;border:1px solid var(--bk-line)">{!! $qr !!}</div>
                    <div><code style="font-size:15px;word-break:break-all">{{ trim(chunk_split($secret, 4, ' ')) }}</code></div>
                </li>
                <li>@lang('user.two_factor_step_3')
                    <form method="post" action="{{ url('user/security/on') }}" class="form-inline" style="margin-top:8px">
                        @csrf
                        <input type="text" name="code" class="form-control" required inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="000000" aria-label="@lang('user.two_factor_code')">
                        <button class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-sm">@lang('user.two_factor_turn_on')</button>
                    </form>
                </li>
            </ol>
        @endif
    @endcomponent

    @component('components.widget', ['title' => __('user.other_devices')])
        <p>@lang('user.other_devices_help')</p>
        <form method="post" action="{{ url('user/security/logout-others') }}" class="form-inline">
            @csrf
            <input type="password" name="password" class="form-control" required autocomplete="current-password" placeholder="@lang('user.current_password')" aria-label="@lang('user.current_password')">
            <button class="tw-dw-btn tw-dw-btn-primary tw-text-white tw-dw-btn-sm">@lang('user.log_out_others')</button>
        </form>
    @endcomponent

    @component('components.widget', ['title' => __('user.api_tokens')])
        <p>@lang('user.api_tokens_help', ['count' => $tokens])</p>
        @if ($tokens)
            <form method="post" action="{{ url('user/security/revoke-tokens') }}">
                @csrf
                <button class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-error tw-dw-btn-sm">@lang('user.revoke_tokens')</button>
            </form>
        @endif
    @endcomponent

    @component('components.widget', ['title' => __('user.recent_logins')])
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>@lang('user.login_time')</th><th>@lang('user.login_result')</th><th>IP</th><th>@lang('user.login_device')</th></tr></thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>{{ @format_datetime($log->created_at) }}</td>
                            <td>@lang('user.login_' . $log->result)</td>
                            <td>{{ $log->ip }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($log->agent, 70) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endcomponent
</section>
@endsection
