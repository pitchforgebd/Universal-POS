<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Every login that worked and every one that did not. */
class LoginLog extends Model
{
    const UPDATED_AT = null;

    const KEEP_DAYS = 180;

    protected $guarded = ['id'];

    /** $result: ok, wrong_password, locked, wrong_code */
    public static function add($result, $user, $username)
    {
        try {
            static::create([
                'user_id' => $user->id ?? null, 'username' => mb_substr((string) $username, 0, 191), 'result' => $result,
                'ip' => request()->ip(), 'agent' => mb_substr((string) request()->userAgent(), 0, 255),
            ]);
        } catch (\Throwable $e) { // a log problem must not stop a login
            \Log::warning('Login not logged: '.$e->getMessage());
        }
    }
}
