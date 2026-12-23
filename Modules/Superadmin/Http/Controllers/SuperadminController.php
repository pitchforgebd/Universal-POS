<?php

namespace Modules\Superadmin\Http\Controllers;

use App\Business;
use App\System;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Superadmin\Entities\Package;
use Modules\Superadmin\Entities\SaasNote;
use Modules\Superadmin\Entities\SaasTicket;
use Modules\Superadmin\Entities\Subscription;
use Modules\Superadmin\Entities\SubscriptionPayment;
use Modules\Superadmin\Utils\FeeUtil;

class SuperadminController extends Controller
{
    protected $feeUtil;

    public function __construct(FeeUtil $feeUtil)
    {
        $this->feeUtil = $feeUtil;
    }

    /**
     * Dashboard: how many subscribers, what money came in, who needs a call.
     */
    public function index()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $this->remindWithoutCron();

        $today = Carbon::today();
        $summary = $this->feeUtil->summary();
        $collected_month = $this->feeUtil->collected($today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString());
        $last_month = $today->copy()->startOfMonth()->subMonth();
        $collected_last_month = $this->feeUtil->collected($last_month->toDateString(), $last_month->copy()->endOfMonth()->toDateString());
        $monthly = $this->feeUtil->monthlyCollection();

        // overdue money and ended plans first, then plans ending within 30 days
        $attention = $this->feeUtil->subscribers()
            ->where('is_active', 1)
            ->where(function ($q) {
                $q->where(function ($w) {
                    $w->where('due_now', '>', 0)->where('due_date', '<=', today()->addDays(7)->toDateString());
                })->orWhereNull('end_date')->orWhere('days_left', '<=', 30);
            })
            ->orderByRaw('COALESCE(days_left, -9999) ASC')->limit(8)->get();

        $renewals = $this->feeUtil->subscribers()->where('is_active', 1)->whereBetween('days_left', [0, 30]);
        $renewal_count = (clone $renewals)->count();
        $renewal_value = (float) $renewals->sum('package_price');

        $waiting = Subscription::waiting()->with(['business', 'package'])->latest()->limit(5)->get();
        $payments = SubscriptionPayment::with('business')->orderByDesc('paid_on')->orderByDesc('id')->limit(6)->get();
        $newest = $this->feeUtil->subscribers()->orderByDesc('created_at')->limit(5)->get();
        $setup = auth()->user()->can('saas.owner') ? $this->setupChecks() : [];
        $follow_ups = SaasNote::with('business')->whereNull('done_at')->whereNotNull('follow_up_on')
            ->where('follow_up_on', '<=', $today->toDateString())->orderBy('follow_up_on')->limit(20)->get();
        $tickets = auth()->user()->can('saas.support') ? SaasTicket::with('business')->where('status', 'open')->orderBy('last_message_at')->limit(5)->get() : collect();

        return view('superadmin::superadmin.index')->with(compact(
            'summary', 'collected_month', 'collected_last_month', 'monthly', 'attention',
            'renewal_count', 'renewal_value', 'waiting', 'payments', 'newest', 'setup', 'follow_ups', 'tickets'
        ));
    }

    /**
     * Things that still have to be set before subscribers can be served properly.
     * Only what is missing is listed.
     */
    protected function setupChecks()
    {
        $settings = url('superadmin/settings');
        $checks = [];
        if (Package::active()->where('price', '>', 0)->doesntExist()) {
            $checks[] = ['text' => __('superadmin::saas.setup_price'), 'url' => url('superadmin/packages'), 'action' => __('superadmin::saas.setup_price_action')];
        }
        if (empty(System::getProperty('support_phone'))) {
            $checks[] = ['text' => __('superadmin::saas.setup_phone'), 'url' => $settings, 'action' => __('superadmin::saas.setup_open_settings')];
        }
        if (trim(strip_tags((string) System::getProperty('offline_payment_details'))) === '') {
            $checks[] = ['text' => __('superadmin::saas.setup_payment_details'), 'url' => $settings.'#payment', 'action' => __('superadmin::saas.setup_open_settings')];
        }
        if (! app(\App\Utils\ModuleUtil::class)->IsMailConfigured() || str_contains((string) config('mail.mailers.smtp.host'), 'mailtrap')) {
            $checks[] = ['text' => __('superadmin::saas.setup_mail'), 'url' => $settings.'#email', 'action' => __('superadmin::saas.setup_open_settings')];
        }
        $last_run = Cache::get('scheduler_last_run');
        if (empty($last_run) || Carbon::parse($last_run)->lt(now()->subHours(24))) {
            $checks[] = ['text' => __('superadmin::saas.setup_cron'), 'url' => $settings.'#cron', 'action' => __('superadmin::saas.setup_see_how')];
        }

        return $checks;
    }

    /**
     * Until the server's cron is set up, opening the console once a day sends the reminders,
     * after the page has been delivered. With cron running this does nothing.
     */
    protected function remindWithoutCron()
    {
        $last_run = Cache::get('scheduler_last_run');
        if ($last_run && Carbon::parse($last_run)->gt(now()->subHours(24))) {
            return;
        }
        app()->terminating(function () {
            $this->remindOnce();
        });
    }

    protected function remindOnce()
    {
        try {
            if (Cache::add('fee-reminders-run:'.Carbon::today()->toDateString(), 1, now()->addDays(2))) {
                $this->feeUtil->sendDailyReminders();
            }
        } catch (\Throwable $e) {
            \Log::error('Daily fee reminders failed: '.$e->getMessage());
        }
    }

    /**
     * Money received and shops added between two dates.
     */
    public function stats(Request $request)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }
        $request->validate(['start' => 'required|date', 'end' => 'required|date']);

        return [
            'new_subscriptions' => $this->feeUtil->collected($request->start, $request->end),
            'new_registrations' => Business::whereBetween(DB::raw('DATE(created_at)'), [$request->start, $request->end])
                ->whereNotIn('id', $this->feeUtil->platformOwnerBusinessIds())->count(),
        ];
    }
}
