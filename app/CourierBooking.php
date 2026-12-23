<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CourierBooking extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'request' => 'array',
        'response' => 'array',
        'is_final' => 'boolean',
        'status_checked_at' => 'datetime',
    ];

    public function transaction()
    {
        return $this->belongsTo(\App\Transaction::class);
    }

    /**
     * Latest booking of a sale.
     */
    public static function latestFor($transaction_id)
    {
        return static::where('transaction_id', $transaction_id)->latest('id')->first();
    }

}
