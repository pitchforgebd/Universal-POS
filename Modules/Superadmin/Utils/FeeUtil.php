<?php

namespace Modules\Superadmin\Utils;

use App\System;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Superadmin\Entities\Subscription;
use Modules\Superadmin\Entities\SubscriptionInstallment;
use Modules\Superadmin\Entities\SubscriptionPayment;
use Modules\Superadmin\Notifications\FeeReminder;

/**
 * Everything about the fees subscribers owe the platform owner: who is active, expiring
 * or expired, what is still due, receiving money, and the reminders that go out.
 */
class FeeUtil
{
    /** Ways the owner's team receives a fee by hand. */
    const METHODS = ['cash', 'bkash', 'nagad', 'rocket', 'bank', 'card', 'other'];

    /**
     * Businesses of the platform owner (ADMINISTRATOR_USERNAMES). They run the
     * service, they are not subscribers.
     */
    public function platformOwnerBusinessIds()
    {
        $usernames = array_filter(array_map('trim', explode(',', strtolower((string) config('constants.administrator_usernames')))));
        if (empty($usernames)) {
            return [];
        }

        return User::whereIn(DB::raw('LOWER(username)'), $usernames)
            ->pluck('business_id')->filter()->unique()->values()->toArray();
    }

    /** How many days before the end date the alerts start. */
    public function alertDays()
    {
        $days = (int) System::getProperty('package_expiry_alert_days');

        return $days > 0 ? $days : 7;
    }

    /** Of what is owed, the part to pay now: all of it, or with instalments only those that have come up (or the next one). */
    const DUE_NOW = 'GREATEST(0, COALESCE(inst.reached, s.package_price) - COALESCE(pay.paid, 0))';

    /** What is owed on each approved subscription. */
    protected function duesQuery()
    {
        $today = Carbon::today()->toDateString();
        $inst = DB::table('subscription_installments as i')->join('subscriptions as si', 'si.id', '=', 'i.subscription_id')
            ->select('i.subscription_id', DB::raw("SUM(IF(i.due_date <= GREATEST('$today', COALESCE(si.payment_due_date, '$today')), i.amount, 0)) as reached"))
            ->groupBy('i.subscription_id');
        $paid = DB::table('subscription_payments')
            ->select('subscription_id', DB::raw('SUM(amount) as paid'))
            ->groupBy('subscription_id');

        return DB::table('subscriptions as s')
            ->leftJoinSub($paid, 'pay', 'pay.subscription_id', '=', 's.id')
            ->leftJoinSub($inst, 'inst', 'inst.subscription_id', '=', 's.id')
            ->whereNull('s.deleted_at')
            ->where('s.status', 'approved')
            ->whereRaw('s.package_price - COALESCE(pay.paid, 0) > 0.004');
    }

    /**
     * One row per subscriber with end date, days left, due amount and status
     * (active, expiring, expired, none, inactive).
     */
    public function subscribersQuery()
    {
        $today = Carbon::today()->toDateString();
        $soon = Carbon::today()->addDays($this->alertDays())->toDateString();

        $ends = DB::table('subscriptions')
            ->whereNull('deleted_at')->where('status', 'approved')
            ->select('business_id', DB::raw('MAX(end_date) as end_date'), DB::raw("SUBSTRING_INDEX(GROUP_CONCAT(is_trial ORDER BY end_date DESC, id DESC), ',', 1) + 0 as ends_in_trial"))
            ->groupBy('business_id');

        // the plan in force, else the last one
        $last = DB::table('subscriptions')
            ->whereNull('deleted_at')->where('status', 'approved')
            ->select('business_id', DB::raw("SUBSTRING_INDEX(GROUP_CONCAT(id ORDER BY (start_date <= '$today' AND end_date >= '$today') DESC, end_date DESC, id DESC), ',', 1) as subscription_id"))
            ->groupBy('business_id');

        $dues = $this->duesQuery()
            ->select('s.business_id',
                DB::raw('SUM(s.package_price - COALESCE(pay.paid, 0)) as due'),
                DB::raw('SUM('.self::DUE_NOW.') as due_now'),
                DB::raw('MIN(COALESCE(s.payment_due_date, s.start_date)) as due_date'))
            ->groupBy('s.business_id');

        $waiting = DB::table('subscriptions')
            ->whereNull('deleted_at')->where('status', 'waiting')
            ->select('business_id', DB::raw('COUNT(*) as waiting_count'))
            ->groupBy('business_id');

        $mobiles = DB::table('business_locations')->whereNull('deleted_at')
            ->select('business_id', DB::raw("MAX(NULLIF(mobile, '')) as mobile"), DB::raw("MAX(NULLIF(city, '')) as city"))
            ->groupBy('business_id');

        $status = "CASE WHEN b.is_active = 0 THEN 'inactive'
            WHEN e.end_date IS NULL THEN 'none'
            WHEN e.end_date < '$today' THEN 'expired'
            WHEN e.end_date <= '$soon' THEN 'expiring'
            ELSE 'active' END";

        return DB::table('business as b')
            ->leftJoinSub($ends, 'e', 'e.business_id', '=', 'b.id')
            ->leftJoinSub($last, 'l', 'l.business_id', '=', 'b.id')
            ->leftJoin('subscriptions as cs', 'cs.id', '=', 'l.subscription_id')
            ->leftJoin('packages as p', 'p.id', '=', 'cs.package_id')
            ->leftJoinSub($dues, 'd', 'd.business_id', '=', 'b.id')
            ->leftJoinSub($waiting, 'w', 'w.business_id', '=', 'b.id')
            ->leftJoinSub($mobiles, 'm', 'm.business_id', '=', 'b.id')
            ->leftJoin('users as u', 'u.id', '=', 'b.owner_id')
            ->whereNotIn('b.id', $this->platformOwnerBusinessIds())
            ->select(
                'b.id', 'b.name', 'b.is_active', 'b.created_at', 'b.owner_id',
                DB::raw("TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) as owner_name"),
                'u.username', 'u.email as owner_email', 'u.language as owner_language',
                DB::raw("COALESCE(NULLIF(u.contact_number, ''), m.mobile) as mobile"),
                'm.city',
                'p.name as package_name', 'cs.package_id', 'cs.package_price',
                'l.subscription_id',
                'e.end_date',
                DB::raw("DATEDIFF(e.end_date, '$today') as days_left"),
                DB::raw('COALESCE(d.due, 0) as due'),
                DB::raw('COALESCE(d.due_now, 0) as due_now'),
                DB::raw('COALESCE(cs.is_trial, 0) as on_trial'),
                DB::raw('COALESCE(e.ends_in_trial, 0) as ends_in_trial'),
                'd.due_date',
                DB::raw('COALESCE(w.waiting_count, 0) as waiting_count'),
                DB::raw("$status as status")
            );
    }

    /** The same rows as subscribersQuery(), but wrapped so every column can be filtered. */
    public function subscribers()
    {
        return DB::query()->fromSub($this->subscribersQuery(), 'subs');
    }

    public function subscriber($business_id)
    {
        return $this->subscribers()->where('id', $business_id)->first();
    }

    /** Numbers for the dashboard and the filter tabs. */
    public function summary()
    {
        $row = $this->subscribers()->selectRaw("
            COUNT(*) as total,
            SUM(status IN ('active','expiring')) as running,
            SUM(status = 'active') as active,
            SUM(status = 'expiring') as expiring,
            SUM(status = 'expired') as expired,
            SUM(status = 'none') as none,
            SUM(status = 'inactive') as inactive,
            SUM(on_trial = 1 AND status IN ('active','expiring')) as trial,
            SUM(due > 0) as due_count,
            SUM(waiting_count > 0) as waiting,
            SUM(due) as due")->first();

        return array_map(function ($v) {
            return $v + 0;
        }, (array) $row);
    }

    public function collected($from, $to)
    {
        return (float) SubscriptionPayment::whereBetween('paid_on', [$from, $to])->sum('amount');
    }

    /** Fees received per month, oldest first, months without money included. */
    public function monthlyCollection($months = 12)
    {
        $from = Carbon::today()->startOfMonth()->subMonths($months - 1);
        $rows = SubscriptionPayment::where('paid_on', '>=', $from->toDateString())
            ->selectRaw("DATE_FORMAT(paid_on, '%Y-%m') as ym, SUM(amount) as total")
            ->groupBy('ym')->pluck('total', 'ym');

        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $m = $from->copy()->addMonths($i);
            $out[] = ['label' => $m->locale(app()->getLocale())->translatedFormat('M y'), 'total' => (float) ($rows[$m->format('Y-m')] ?? 0)];
        }

        return $out;
    }

    public function paidOn($subscription_id)
    {
        return (float) SubscriptionPayment::where('subscription_id', $subscription_id)->sum('amount');
    }

    public function dueOn(Subscription $subscription)
    {
        if ($subscription->status != 'approved') {
            return 0;
        }

        return max(0, round((float) $subscription->package_price - $this->paidOn($subscription->id), 2));
    }

    /**
     * Subscriptions of a business that still have money owed, oldest first.
     */
    public function openSubscriptions($business_id)
    {
        return Subscription::where('business_id', $business_id)->approved()->orderBy('start_date')->orderBy('id')->get()
            ->filter(function ($s) {
                return $this->dueOn($s) > 0;
            })->values();
    }

    /**
     * Records money received against one subscription.
     */
    public function recordPayment(Subscription $subscription, $amount, $method = null, $reference = null, $paid_on = null, $note = null, $user_id = null)
    {
        $amount = round((float) $amount, 2);
        if ($amount <= 0) {
            return null;
        }

        $payment = SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'business_id' => $subscription->business_id,
            'amount' => $amount,
            'method' => $method,
            'reference' => $reference,
            'paid_on' => $paid_on ?: Carbon::today()->toDateString(),
            'note' => $note,
            'created_by' => $user_id,
        ]);
        $this->syncDueDate($subscription);

        return $payment;
    }

    /**
     * Splits what is still owed on a plan into equal monthly parts. What was already paid
     * becomes the first part, so the parts always add up to the whole fee.
     */
    public function setInstallments(Subscription $subscription, $parts, $first_date)
    {
        $paid = $this->paidOn($subscription->id);
        $rest = $this->dueOn($subscription);
        $parts = (int) $parts;
        if ($rest <= 0 || $parts < 1) {
            return;
        }
        SubscriptionInstallment::where('subscription_id', $subscription->id)->delete();
        if ($paid > 0) {
            SubscriptionInstallment::create(['subscription_id' => $subscription->id, 'amount' => $paid, 'due_date' => min($first_date, Carbon::today()->toDateString())]);
        }
        $each = floor($rest / $parts); // whole taka, the last part takes the remainder
        $first = Carbon::parse($first_date);
        for ($i = 0; $i < $parts; $i++) {
            SubscriptionInstallment::create([
                'subscription_id' => $subscription->id,
                'amount' => $i == $parts - 1 ? round($rest - $each * ($parts - 1), 2) : $each,
                'due_date' => $first->copy()->addMonthsNoOverflow($i)->toDateString(),
            ]);
        }
        $this->syncDueDate($subscription);
    }

    /** With instalments, the due date is that of the oldest part not fully paid. */
    public function syncDueDate(Subscription $subscription)
    {
        $parts = $this->installments($subscription);
        if ($parts->isEmpty()) {
            return;
        }
        $next = $parts->first(function ($p) {
            return $p->left > 0;
        });
        $subscription->update(['payment_due_date' => $next ? $next->due_date->toDateString() : null]);
    }

    /** The parts of a fee with what is paid and left on each. */
    public function installments(Subscription $subscription)
    {
        $paid = $this->paidOn($subscription->id);

        return SubscriptionInstallment::where('subscription_id', $subscription->id)->orderBy('due_date')->orderBy('id')->get()
            ->map(function ($p) use (&$paid) {
                $p->paid = max(0, min($p->amount, round($paid, 2)));
                $p->left = round($p->amount - $p->paid, 2);
                $paid -= $p->paid;
                $p->state = $p->left <= 0 ? 'paid' : ($p->due_date->lt(Carbon::today()) ? 'late' : 'open');

                return $p;
            });
    }

    /** Marks a subscription as fully paid: an online gateway took the money, or an offline payment was approved. */
    public function settle(Subscription $subscription, $user_id = null)
    {
        $due = $this->dueOn($subscription);

        return $due > 0
            ? $this->recordPayment($subscription, $due, $subscription->paid_via, $subscription->payment_transaction_id, null, null, $user_id)
            : null;
    }

    public static function methodLabel($method)
    {
        if (empty($method)) {
            return '';
        }
        $key = 'superadmin::saas.method_'.$method;
        $label = __($key);

        return $label === $key ? ucfirst($method) : $label;
    }

    public static function methods()
    {
        $out = [];
        foreach (self::METHODS as $m) {
            $out[$m] = self::methodLabel($m);
        }

        return $out;
    }

    /** ৳ 1,25,000: lakh grouping, decimals only when there are any. Works without a session (cron). */
    public static function money($amount)
    {
        static $currency = null;
        if ($currency === null) {
            $currency = System::getCurrency();
        }
        $amount = round((float) $amount, 2);
        $parts = explode('.', number_format(abs($amount), 2, '.', ''));
        $int = $parts[0];
        if (optional($currency)->code == 'BDT' && strlen($int) > 3) {
            $int = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($int, 0, -3)).','.substr($int, -3);
        } elseif (strlen($int) > 3) {
            $int = number_format((int) $int);
        }

        return ($amount < 0 ? '-' : '').(optional($currency)->symbol ?: '৳').' '.$int.($parts[1] != '00' ? '.'.$parts[1] : '');
    }

    public static function date($date, $lang = null)
    {
        return empty($date) ? '' : Carbon::parse($date)->locale($lang ?: app()->getLocale())->translatedFormat('d M Y');
    }

    /** Bangladeshi mobile as WhatsApp wants it: 8801XXXXXXXXX. Null when it is not a usable number. */
    public static function whatsappNumber($mobile)
    {
        $n = preg_replace('/\D+/', '', strtr((string) $mobile, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9))));
        $n = preg_replace('/^00/', '', $n);
        if (preg_match('/^01\d{9}$/', $n)) {
            return '88'.$n;
        }

        return strlen($n) >= 10 && $n[0] != '0' ? $n : null;
    }

    public static function whatsappLink($mobile, $text)
    {
        $n = self::whatsappNumber($mobile);

        return $n ? 'https://wa.me/'.$n.'?text='.rawurlencode($text) : null;
    }

    /**
     * What a subscriber should be told right now, or null.
     *
     * @return array|null kind (expired, overdue, expiring, due), days_left, due, due_date
     */
    public function alertFromRow($row)
    {
        if (empty($row)) {
            return null;
        }
        $base = [
            'days_left' => $row->days_left === null ? null : (int) $row->days_left,
            'end_date' => $row->end_date,
            'due' => (float) $row->due_now,
            'due_date' => $row->due_date,
            'trial' => (int) $row->ends_in_trial,
        ];
        if ($row->end_date === null || $base['days_left'] < 0) {
            $until = $this->sellsUntil($row);

            return $until ? ['kind' => 'grace', 'until' => $until] + $base : ['kind' => 'expired'] + $base;
        }
        if ($base['due'] > 0 && Carbon::parse($row->due_date)->lt(Carbon::today())) {
            return ['kind' => 'overdue'] + $base;
        }
        if ($base['days_left'] <= $this->alertDays()) {
            return ['kind' => 'expiring'] + $base;
        }
        // a payment that is far away is not worth a banner yet
        if ($base['due'] > 0 && Carbon::parse($row->due_date)->lte(Carbon::today()->addDays($this->alertDays()))) {
            return ['kind' => 'due'] + $base;
        }

        return null;
    }

    /** Last day of the grace period of a plan that has ended, or null when sales are already stopped. */
    public function sellsUntil($row)
    {
        $days = Subscription::grace_days();
        if ($row->end_date === null || $row->ends_in_trial || $row->days_left >= 0 || -$row->days_left > $days) {
            return null;
        }

        return Carbon::parse($row->end_date)->addDays($days)->toDateString();
    }

    /** End date and money owed of one business. Light, because it runs on every page a shop opens. */
    public function accountState($business_id)
    {
        $last = DB::table('subscriptions')->where('business_id', $business_id)
            ->whereNull('deleted_at')->where('status', 'approved')->whereNotNull('end_date')
            ->orderByDesc('end_date')->orderByDesc('id')->first(['end_date', 'is_trial']);
        $end = optional($last)->end_date;
        $due = $this->duesQuery()->where('s.business_id', $business_id)
            ->selectRaw('SUM(s.package_price - COALESCE(pay.paid, 0)) as due, SUM('.self::DUE_NOW.') as due_now, MIN(COALESCE(s.payment_due_date, s.start_date)) as due_date')
            ->first();

        return [
            'end_date' => $end,
            'days_left' => $end ? Carbon::today()->diffInDays(Carbon::parse($end), false) : null,
            'ends_in_trial' => (int) optional($last)->is_trial,
            'due' => (float) $due->due,
            'due_now' => (float) $due->due_now,
            'due_date' => $due->due_date,
        ];
    }

    public function alertFor($business_id)
    {
        return $this->alertFromRow((object) $this->accountState($business_id));
    }

    /** The alert in words, in the given language. */
    public static function alertText(array $alert, $lang = null)
    {
        $kind = $alert['kind'];
        $days = $alert['days_left'] ?? null;
        $key = 'alert_'.$kind;
        if ($kind == 'expiring' && $days === 0) {
            $key = 'alert_expiring_today';
        } elseif ($kind == 'expiring' && $days === 1) {
            $key = 'alert_expiring_tomorrow';
        } elseif ($kind == 'expired' && empty($alert['end_date'])) {
            $key = 'alert_no_plan';
        } elseif (! empty($alert['trial']) && in_array($kind, ['expiring', 'expired'])) {
            $key = 'alert_trial_'.$kind;
        }
        if ($kind == 'expiring' && ! empty($alert['trial']) && $days <= 1) {
            $key = $days ? 'alert_trial_tomorrow' : 'alert_trial_today';
        }
        $text = __('superadmin::saas.'.$key, [
            'days' => $days,
            'date' => self::date($alert['end_date'] ?? null, $lang),
            'until' => self::date($alert['until'] ?? null, $lang),
            'due' => self::money($alert['due'] ?? 0),
            'due_date' => self::date($alert['due_date'] ?? null, $lang),
        ], $lang);

        if (in_array($kind, ['expiring', 'expired', 'grace']) && ($alert['due'] ?? 0) > 0) {
            $text .= ' '.__('superadmin::saas.alert_also_due', ['due' => self::money($alert['due'])], $lang);
        }

        return $text;
    }

    /** Ready-to-send message for WhatsApp or SMS. */
    public function reminderText($row)
    {
        $lang = in_array($row->owner_language, ['bn', 'en']) ? $row->owner_language : 'bn';
        $alert = $this->alertFromRow($row) ?: [
            'kind' => 'expiring', 'days_left' => (int) $row->days_left, 'end_date' => $row->end_date, 'due' => 0, 'due_date' => null, 'trial' => (int) $row->ends_in_trial,
        ];
        $lines = [
            __('superadmin::saas.wa_greeting', ['name' => $row->owner_name ?: $row->name], $lang),
            $row->name.': '.self::alertText($alert, $lang),
        ];
        $pay = trim(strip_tags((string) System::getProperty('offline_payment_details')));
        if ($pay !== '') {
            $lines[] = __('superadmin::saas.wa_pay_to', [], $lang)."\n".$pay;
        }
        $phone = System::getProperty('support_phone');
        if (! empty($phone)) {
            $lines[] = __('superadmin::saas.wa_help', ['phone' => $phone], $lang);
        }
        $lines[] = config('app.name');

        return implode("\n\n", $lines);
    }

    /** One short SMS. The taka sign would turn an English SMS into a costlier Unicode one. */
    public function smsText($row, array $alert)
    {
        $lang = in_array($row->owner_language, ['bn', 'en']) ? $row->owner_language : 'bn';
        $text = config('app.name').': '.self::alertText($alert, $lang);
        if ($phone = System::getProperty('support_phone')) {
            $text .= ' '.__('superadmin::saas.wa_help', ['phone' => $phone], $lang);
        }

        return $lang == 'en' ? str_replace('৳', 'Tk', $text) : $text;
    }

    /** @return \Modules\Superadmin\Entities\SaasSmsLog|null null when there is nothing to remind about */
    public function remindBySms($row)
    {
        $alert = $this->alertFromRow($row);

        return $alert ? app(SmsUtil::class)->send($row->mobile, $this->smsText($row, $alert), $row->id) : null;
    }

    /**
     * Puts a reminder in the subscriber's notification bell, and emails it when mail is set up.
     */
    public function remind($row, $with_mail = true)
    {
        $alert = $this->alertFromRow($row);
        $owner = User::find($row->owner_id);
        if (empty($alert) || empty($owner)) {
            return false;
        }

        $owner->notifyNow(new FeeReminder($alert, $row->name), ['database']);

        if ($with_mail && ! empty($owner->email) && app(\App\Utils\ModuleUtil::class)->IsMailConfigured()) {
            try {
                $owner->notifyNow((new FeeReminder($alert, $row->name))->locale($owner->language), ['mail']);
            } catch (\Throwable $e) {
                \Log::warning('Fee reminder email not sent to business '.$row->id.': '.$e->getMessage());
            }
        }

        return true;
    }

    /** Days on which an automatic reminder goes out, so nobody is messaged every single day. */
    protected function isReminderDay(array $alert)
    {
        if (in_array($alert['kind'], ['expiring', 'expired', 'grace']) && $alert['days_left'] !== null) {
            $d = $alert['days_left'];
            // before the end, right after it, on the last day of grace, and once more a week later
            if (in_array($d, [$this->alertDays(), 3, 1, 0, -1, -7, -Subscription::grace_days()], true)) {
                return true;
            }
        }
        if ($alert['due'] > 0 && $alert['due_date']) {
            $late = Carbon::parse($alert['due_date'])->diffInDays(Carbon::today(), false);

            return in_array($late, [-3, 0], true) || ($late > 0 && $late <= 60 && $late % 7 == 0);
        }

        return false;
    }

    /**
     * The daily run. Safe to call many times a day: each subscriber is reminded once a day at most.
     *
     * @return int reminders sent
     */
    public function sendDailyReminders($with_mail = true)
    {
        $sent = 0;
        $sms = app(SmsUtil::class)->isAutomatic();
        foreach ($this->subscribers()->where('is_active', 1)->get() as $row) {
            $alert = $this->alertFromRow($row);
            if (empty($alert) || ! $this->isReminderDay($alert)) {
                continue;
            }
            if (! Cache::add('fee-reminder:'.$row->id.':'.Carbon::today()->toDateString(), 1, now()->addDays(2))) {
                continue;
            }
            try {
                $sent += $this->remind($row, $with_mail) ? 1 : 0;
                if ($sms) {
                    $this->remindBySms($row);
                }
            } catch (\Throwable $e) {
                \Log::error('Fee reminder failed for business '.$row->id.': '.$e->getMessage());
            }
        }

        return $sent;
    }
}
