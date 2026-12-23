<?php

namespace Modules\Superadmin\Entities;

use Illuminate\Database\Eloquent\Model;

class SaasSmsLog extends Model
{
    protected $table = 'saas_sms_logs';

    protected $guarded = ['id'];

    protected $casts = ['ok' => 'boolean', 'created_at' => 'datetime'];

    public $timestamps = false;

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }
}
