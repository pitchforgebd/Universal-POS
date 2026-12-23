<?php

namespace Modules\Superadmin\Entities;

use Illuminate\Database\Eloquent\Model;

class SaasStaff extends Model
{
    protected $table = 'saas_staff';

    protected $guarded = ['id'];

    protected $casts = ['permissions' => 'array', 'is_active' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(\App\User::class);
    }
}
