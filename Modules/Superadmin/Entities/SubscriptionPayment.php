<?php

namespace Modules\Superadmin\Entities;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPayment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['paid_on' => 'date', 'amount' => 'float'];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class)->withTrashed();
    }

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function receiver()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}
