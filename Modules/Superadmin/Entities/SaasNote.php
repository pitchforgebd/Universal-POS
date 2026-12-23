<?php

namespace Modules\Superadmin\Entities;

use Illuminate\Database\Eloquent\Model;

class SaasNote extends Model
{
    protected $table = 'saas_notes';

    protected $guarded = ['id'];

    protected $casts = ['follow_up_on' => 'date', 'done_at' => 'datetime'];

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function author()
    {
        return $this->belongsTo(\App\User::class, 'created_by')->withTrashed();
    }
}
