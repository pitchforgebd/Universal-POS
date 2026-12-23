<?php

namespace Modules\Superadmin\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * An SSLCommerz checkout attempt for a subscription package.
 */
class SslcommerzPayment extends Model
{
    protected $table = 'sslcommerz_payments';

    protected $guarded = ['id'];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }
}
