<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * One month's Mushak-9.1 worksheet.
 */
class VatReturn extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'entries' => 'array',
        'figures' => 'array',
        'filed_at' => 'datetime',
        'period' => 'date:Y-m-d',
    ];
}
