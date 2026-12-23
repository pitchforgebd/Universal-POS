<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Delivery challan of a sale.
 */
class Challan extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'challan_date' => 'date',
        'delivered_at' => 'datetime',
    ];

    public function transaction()
    {
        return $this->belongsTo(\App\Transaction::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}
