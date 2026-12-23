<?php

namespace Modules\Superadmin\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Modules\Superadmin\Entities\SaasTicket;

/** Bell message for the person who reported the problem. */
class TicketAnswered extends Notification
{
    use Queueable;

    protected $ticket;

    public function __construct(SaasTicket $ticket)
    {
        $this->ticket = $ticket;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return ['ticket_id' => $this->ticket->id, 'subject' => $this->ticket->subject];
    }
}
