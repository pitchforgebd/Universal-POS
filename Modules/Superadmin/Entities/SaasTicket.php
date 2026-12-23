<?php

namespace Modules\Superadmin\Entities;

use Illuminate\Database\Eloquent\Model;

class SaasTicket extends Model
{
    protected $table = 'saas_tickets';

    protected $guarded = ['id'];

    protected $casts = ['last_message_at' => 'datetime'];

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\User::class)->withTrashed();
    }

    public function messages()
    {
        return $this->hasMany(SaasTicketMessage::class, 'ticket_id')->orderBy('id');
    }
}
