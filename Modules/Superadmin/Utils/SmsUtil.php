<?php

namespace Modules\Superadmin\Utils;

use App\System;
use Illuminate\Support\Facades\Http;
use Modules\Superadmin\Entities\SaasSmsLog;

/**
 * SMS from the platform to shop owners, through any gateway that takes an HTTP request.
 * This is the platform's own account, separate from the SMS settings inside each shop.
 */
class SmsUtil
{
    const KEY = 'platform_sms';

    /** Gateways that can be filled in with one click. */
    const PRESETS = [
        'bulksmsbd' => ['label' => 'BulkSMSBD', 'url' => 'https://bulksmsbd.net/api/smsapi', 'method' => 'post', 'to_param' => 'number', 'msg_param' => 'message', 'params' => ['api_key' => '', 'senderid' => '', 'type' => 'text']],
        'smsnetbd' => ['label' => 'sms.net.bd', 'url' => 'https://api.sms.net.bd/sendsms', 'method' => 'post', 'to_param' => 'to', 'msg_param' => 'msg', 'params' => ['api_key' => '', 'sender_id' => '']],
    ];

    public function settings()
    {
        return (json_decode((string) System::getProperty(self::KEY), true) ?: [])
            + ['url' => '', 'method' => 'post', 'to_param' => '', 'msg_param' => '', 'params' => [], 'auto' => 0];
    }

    public function save(array $settings)
    {
        System::updateOrCreate(['key' => self::KEY], ['value' => json_encode($settings)]);
    }

    public function isReady()
    {
        $s = $this->settings();

        return $s['url'] !== '' && $s['to_param'] !== '' && $s['msg_param'] !== '';
    }

    public function isAutomatic()
    {
        return $this->isReady() && ! empty($this->settings()['auto']);
    }

    /** @return SaasSmsLog what was sent and what the gateway answered */
    public function send($mobile, $text, $business_id = null)
    {
        $s = $this->settings();
        $number = FeeUtil::whatsappNumber($mobile);
        $ok = false;
        if (! $this->isReady()) {
            $answer = __('superadmin::saas.sms_not_ready');
        } elseif (! preg_match('/^8801[3-9]\d{8}$/', (string) $number)) {
            $answer = __('superadmin::saas.sms_bad_number');
        } else {
            try {
                $data = [$s['to_param'] => $number, $s['msg_param'] => $text] + $s['params'];
                $http = Http::timeout(12)->connectTimeout(6);
                $res = $s['method'] == 'get' ? $http->get($s['url'], $data) : $http->asForm()->post($s['url'], $data);
                $answer = trim(strip_tags($res->body())) ?: 'HTTP '.$res->status();
                $ok = $res->successful() && $this->accepted($res->json());
            } catch (\Throwable $e) {
                $answer = $e->getMessage();
            }
            // an API key must never end up in the log
            foreach ($s['params'] as $k => $v) {
                if (mb_strlen((string) $v) >= 6) {
                    $answer = str_replace([$v, rawurlencode($v), urlencode($v)], '***', $answer);
                }
            }
        }

        return SaasSmsLog::create([
            'business_id' => $business_id,
            'mobile' => $number ?: mb_substr((string) $mobile, 0, 30),
            'message' => $text,
            'ok' => $ok,
            'answer' => mb_substr($answer, 0, 480),
            'created_at' => now(),
        ]);
    }

    /** Many gateways answer HTTP 200 with an error inside: BulkSMSBD uses response_code 202 for success, sms.net.bd uses error 0. */
    protected function accepted($json)
    {
        if (is_array($json) && isset($json['response_code'])) {
            return in_array((int) $json['response_code'], [200, 202], true);
        }
        if (is_array($json) && array_key_exists('error', $json)) {
            return empty($json['error']);
        }

        return true;
    }
}
