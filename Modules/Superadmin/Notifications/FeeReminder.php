<?php

namespace Modules\Superadmin\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Superadmin\Utils\FeeUtil;

/**
 * Tells a subscriber that their plan is ending, has ended, or that a fee is due.
 */
class FeeReminder extends Notification
{
    use Queueable;

    protected $alert;

    protected $business_name;

    public function __construct(array $alert, $business_name)
    {
        $this->alert = $alert;
        $this->business_name = $business_name;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toMail($notifiable)
    {
        $support = \App\System::getProperty('support_phone');
        $pay = trim(strip_tags((string) \App\System::getProperty('offline_payment_details')));

        $mail = (new MailMessage)
            ->subject(__('superadmin::saas.mail_subject', ['app' => config('app.name'), 'shop' => $this->business_name]))
            ->greeting(__('superadmin::saas.wa_greeting', ['name' => $notifiable->first_name]))
            ->line(FeeUtil::alertText($this->alert));
        if ($pay !== '') {
            $mail->line(__('superadmin::saas.wa_pay_to').' '.$pay);
        }
        $mail->action(__('superadmin::saas.see_subscription'), url('subscription'));
        if (! empty($support)) {
            $mail->line(__('superadmin::saas.wa_help', ['phone' => $support]));
        }

        return $mail;
    }

    public function toDatabase($notifiable)
    {
        return ['alert' => $this->alert];
    }
}
