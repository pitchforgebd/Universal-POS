<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * One COD payout received from a courier.
 */
class CourierSettlement extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'expense_ids' => 'array',
        'settled_on' => 'datetime',
    ];

    public function bookings()
    {
        return $this->hasMany(\App\CourierBooking::class, 'settlement_id');
    }
}
