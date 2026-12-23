<?php

namespace Modules\Superadmin\Entities;

use Illuminate\Database\Eloquent\Model;

class SaasActivity extends Model
{
    protected $table = 'saas_activities';

    protected $guarded = ['id'];

    protected $casts = ['details' => 'array', 'created_at' => 'datetime'];

    public $timestamps = false;

    /** Writes one line in the activity history. A logging problem never breaks the action itself. */
    public static function add($action, $business = null, array $details = [], $user = null)
    {
        try {
            if ($business !== null && ! is_object($business)) {
                $business = \App\Business::find($business, ['id', 'name']);
            }
            $user = $user ?: auth()->user();
            static::create([
                'user_id' => optional($user)->id,
                'user_name' => $user ? trim($user->first_name.' '.$user->last_name) : null,
                'action' => $action,
                'business_id' => optional($business)->id,
                'business_name' => optional($business)->name,
                'details' => $details ?: null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            \Log::error('Activity not saved: '.$e->getMessage());
        }
    }

    const ACTIONS = ['shop_added', 'shop_edited', 'shop_deleted', 'login_stopped', 'login_opened', 'plan_given', 'trial_given', 'plan_status', 'plan_dates',
        'fee_received', 'payment_removed', 'installments_set', 'reminded', 'sms_sent', 'password_changed', 'logged_in_as', 'package_saved', 'package_deleted',
        'ticket_answered', 'ticket_closed', 'notice_saved', 'notice_deleted', 'message_sent', 'staff_added', 'staff_changed', 'staff_removed', 'settings_saved', ];

    /** The line in words, in the reader's language. */
    public function text()
    {
        $d = $this->details ?: [];
        if (isset($d['amount'])) {
            $d['amount'] = \Modules\Superadmin\Utils\FeeUtil::money($d['amount']);
        }
        if (! empty($d['method'])) {
            $d['method'] = \Modules\Superadmin\Utils\FeeUtil::methodLabel($d['method']);
        }
        if (! empty($d['status'])) {
            $d['status'] = __('superadmin::lang.'.$d['status']);
        }
        foreach (['until', 'from'] as $k) {
            if (! empty($d[$k])) {
                $d[$k] = \Modules\Superadmin\Utils\FeeUtil::date($d[$k]);
            }
        }

        return __('superadmin::saas.act_'.$this->action, array_map('strval', $d));
    }
}
