<?php

namespace Modules\Superadmin\Entities;

use Illuminate\Database\Eloquent\Model;

class SaasNotice extends Model
{
    protected $table = 'saas_notices';

    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function author()
    {
        return $this->belongsTo(\App\User::class, 'created_by')->withTrashed();
    }

    public function scopeShowing($query)
    {
        return $query->where('starts_at', '<=', now())->where(function ($q) {
            $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
        });
    }
}
