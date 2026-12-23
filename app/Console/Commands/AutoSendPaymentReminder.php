<?php

namespace App\Console\Commands;

use App\Business;
use App\Notifications\CustomerNotification;
use App\NotificationTemplate;
use App\Transaction;
use App\Utils\NotificationUtil;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Notification;
use Spatie\Activitylog\Models\Activity;

class AutoSendPaymentReminder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pos:autoSendPaymentReminder';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sends payment (baki) reminders by email/SMS for overdue and long unpaid sales when auto send is on in the payment reminder template';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(NotificationUtil $notificationUtil)
    {
        parent::__construct();

        $this->notificationUtil = $notificationUtil;
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        try {
            ini_set('max_execution_time', 0);
            ini_set('memory_limit', '512M');

            $templates = NotificationTemplate::where('template_for', 'payment_reminder')
                                        ->where(function ($q) {
                                            $q->where('auto_send', 1)
                                            ->orWhere('auto_send_sms', 1)
                                            ->orWhere('auto_send_wa_notif', 1);
                                        })
                                        ->get();

            foreach ($templates as $template) {
                $business = Business::with(['currency'])->where('id', $template->business_id)->first();

                $data = [
                    'subject' => $template->subject ?? '',
                    'sms_body' => $template->sms_body ?? '',
                    'whatsapp_text' => $template->whatsapp_text ?? '',
                    'email_body' => $template->email_body ?? '',
                    'template_for' => 'payment_reminder',
                    'cc' => $template->cc ?? '',
                    'bcc' => $template->bcc ?? '',
                    'auto_send' => ! empty($template->auto_send) ? 1 : 0,
                    'auto_send_sms' => ! empty($template->auto_send_sms) ? 1 : 0,
                    'auto_send_wa_notif' => ! empty($template->auto_send_wa_notif)
                     ? 1 : 0,
                ];

                $orig_data = [
                    'email_body' => $data['email_body'],
                    'sms_body' => $data['sms_body'],
                    'subject' => $data['subject'],
                    'whatsapp_text' => $data['whatsapp_text'],
                ];

                if (! empty($data['auto_send']) || ! empty($data['auto_send_sms'])) {
                    // Due (baki) reminder settings: Business Settings > SMS Settings
                    $common_settings = $business->common_settings ?? [];
                    $after_days = (isset($common_settings['baki_reminder_after_days']) && $common_settings['baki_reminder_after_days'] !== '')
                        ? (int) $common_settings['baki_reminder_after_days'] : null;
                    $repeat_days = ! empty($common_settings['baki_reminder_repeat_days'])
                        ? (int) $common_settings['baki_reminder_repeat_days'] : 0;

                    $overdue_sells = Transaction::where('transactions.business_id', $business->id)
                                    ->where('transactions.type', 'sell')
                                    ->where('transactions.status', 'final')
                                    ->where(function ($q) use ($after_days) {
                                        // sales past their pay term
                                        $q->overDue();

                                        // baki: unpaid sales without a pay term, older than N days
                                        if (! is_null($after_days)) {
                                            $q->orWhere(function ($baki) use ($after_days) {
                                                $baki->whereIn('transactions.payment_status', ['due', 'partial'])
                                                    ->where(function ($no_term) {
                                                        $no_term->whereNull('transactions.pay_term_number')
                                                            ->orWhereNull('transactions.pay_term_type');
                                                    })
                                                    ->whereDate('transactions.transaction_date', '<=', Carbon::now()->subDays($after_days)->toDateString());
                                            });
                                        }
                                    })
                                    ->with(['contact', 'payment_lines'])
                                    ->select('transactions.*')
                                    ->get();

                    // last reminder per sale: send once, or again after the repeat interval
                    $last_reminders = Activity::where('subject_type', Transaction::class)
                                    ->where('description', 'payment_reminder')
                                    ->whereIn('subject_id', $overdue_sells->pluck('id'))
                                    ->groupBy('subject_id')
                                    ->selectRaw('subject_id, MAX(created_at) as last_sent')
                                    ->pluck('last_sent', 'subject_id');

                    foreach ($overdue_sells as $sell) {
                        $last_sent = $last_reminders[$sell->id] ?? null;
                        if (! empty($last_sent) && ($repeat_days <= 0 || Carbon::parse($last_sent)->gt(Carbon::now()->subDays($repeat_days)))) {
                            continue;
                        }

                        $tag_replaced_data = $this->notificationUtil->replaceTags($business, $orig_data, $sell);

                        $data['email_body'] = $tag_replaced_data['email_body'];
                        $data['sms_body'] = $tag_replaced_data['sms_body'];
                        $data['subject'] = $tag_replaced_data['subject'];
                        $data['whatsapp_text'] = $tag_replaced_data['whatsapp_text'];

                        $data['email_settings'] = $business->email_settings ?? [];
                        $data['sms_settings'] = $business->sms_settings ?? [];

                        //send email notification
                        if (! empty($data['auto_send']) && ! empty($sell->contact->email)) {
                            try {
                                Notification::route('mail', [$sell->contact->email])
                                    ->notify(new CustomerNotification($data));

                                $this->notificationUtil->activityLog($sell, 'payment_reminder', null, ['email' => $sell->contact->email, 'is_automatic' => true], false);
                            } catch (\Exception $e) {
                                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
                            }
                        }

                        //send sms notification
                        if (! empty($data['auto_send_sms']) && ! empty($sell->contact->mobile)) {
                            try {
                                // the SMS needs the customer's number (it was never set before)
                                $data['mobile_number'] = $sell->contact->mobile;
                                $this->notificationUtil->sendSms($data);

                                $this->notificationUtil->activityLog($sell, 'payment_reminder', null, ['mobile' => $sell->contact->mobile, 'is_automatic' => true], false);
                            } catch (\Exception $e) {
                                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
                            }
                        }

                        //TODO:: whatsapp notification to be implemented
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            exit($e->getMessage());
        }
    }
}
