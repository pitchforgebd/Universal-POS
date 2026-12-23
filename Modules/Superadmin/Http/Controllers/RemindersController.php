<?php

namespace Modules\Superadmin\Http\Controllers;

use App\System;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Superadmin\Entities\SaasActivity;
use Modules\Superadmin\Entities\SaasSmsLog;
use Modules\Superadmin\Entities\Subscription;
use Modules\Superadmin\Utils\FeeUtil;
use Modules\Superadmin\Utils\SmsUtil;

/** When shops are reminded, how long they may sell after the plan ends, and the SMS gateway. */
class RemindersController extends Controller
{
    protected $sms;

    public function __construct(SmsUtil $sms)
    {
        $this->sms = $sms;
        $this->middleware(function ($request, $next) {
            abort_unless(auth()->user()->can('saas.owner'), 403);

            return $next($request);
        });
    }

    public function edit(FeeUtil $fees)
    {
        return view('superadmin::reminders.edit')->with([
            'sms' => $this->sms->settings(),
            'ready' => $this->sms->isReady(),
            'presets' => SmsUtil::PRESETS,
            'alert_days' => $fees->alertDays(),
            'grace_days' => Subscription::grace_days(),
            'log' => SaasSmsLog::with('business')->orderByDesc('id')->limit(20)->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'alert_days' => 'required|integer|min:1|max:60',
            'grace_days' => 'required|integer|min:0|max:60',
            'url' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:500'],
            'method' => 'required|in:get,post',
            'to_param' => 'nullable|required_with:url|string|max:50',
            'msg_param' => 'nullable|required_with:url|string|max:50',
            'params' => 'nullable|string|max:3000',
        ]);
        $params = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) ($data['params'] ?? '')) as $line) {
            [$k, $v] = array_map('trim', explode('=', $line, 2)) + [1 => ''];
            if ($k !== '') {
                $params[$k] = $v;
            }
        }
        System::updateOrCreate(['key' => 'package_expiry_alert_days'], ['value' => $data['alert_days']]);
        System::updateOrCreate(['key' => 'grace_days'], ['value' => $data['grace_days']]);
        $this->sms->save([
            'url' => (string) ($data['url'] ?? ''), 'method' => $data['method'],
            'to_param' => (string) ($data['to_param'] ?? ''), 'msg_param' => (string) ($data['msg_param'] ?? ''),
            'params' => $params, 'auto' => $request->boolean('auto') ? 1 : 0,
        ]);
        SaasActivity::add('settings_saved');

        return redirect('superadmin/reminders')->with('status', ['success' => 1, 'msg' => __('superadmin::saas.settings_saved')]);
    }

    public function test(Request $request)
    {
        $request->validate(['mobile' => 'required|string|max:20']);
        $log = $this->sms->send($request->mobile, __('superadmin::saas.sms_test_text', ['app' => config('app.name')]));

        return redirect('superadmin/reminders')->with('status', [
            'success' => $log->ok ? 1 : 0,
            'msg' => $log->ok ? __('superadmin::saas.sms_sent_to', ['mobile' => $log->mobile]) : __('superadmin::saas.sms_failed', ['answer' => e($log->answer)]),
        ]);
    }
}
