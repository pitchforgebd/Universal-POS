<?php

namespace Modules\Superadmin\Entities;

use Illuminate\Database\Eloquent\Model;

class SaasTicketMessage extends Model
{
    protected $table = 'saas_ticket_messages';

    protected $guarded = ['id'];

    protected $casts = ['from_team' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(\App\User::class)->withTrashed();
    }

    public function ticket()
    {
        return $this->belongsTo(SaasTicket::class, 'ticket_id');
    }
}
