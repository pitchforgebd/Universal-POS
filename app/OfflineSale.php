<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * A sale made without internet and sent later.
 */
class OfflineSale extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['sold_at' => 'datetime'];
}
