<?php

namespace Modules\Superadmin\Entities;

use Illuminate\Database\Eloquent\Model;

class SubscriptionInstallment extends Model
{
    protected $table = 'subscription_installments';

    protected $guarded = ['id'];

    protected $casts = ['due_date' => 'date', 'amount' => 'float'];
}
