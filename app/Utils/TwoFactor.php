<?php

namespace App\Utils;

use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** Two-step login with an authenticator app (Google Authenticator, Microsoft Authenticator ...). */
class TwoFactor
{
    public static function isOn(User $user)
    {
        return ! empty($user->two_factor_confirmed_at) && ! empty($user->two_factor_secret);
    }

    /** People who can open the SaaS console must use it. */
    public static function isRequired($user)
    {
        return (bool) config('constants.require_two_factor_for_console') && SaasAccess::can($user, '');
    }

    public static function newSecret()
    {
        return (new Google2FA)->generateSecretKey(32);
    }

    public static function url(User $user, $secret)
    {
        return (new Google2FA)->getQRCodeUrl(config('app.name'), $user->username, $secret);
    }

    public static function secretAccepts($secret, $code)
    {
        return (bool) (new Google2FA)->verifyKey($secret, preg_replace('/\D/', '', (string) $code), 1);
    }

    /** Turns it on and returns the recovery codes, which are shown only once. */
    public static function turnOn(User $user, $secret)
    {
        $codes = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery' => json_encode(array_map([self::class, 'hash'], $codes)),
            'two_factor_confirmed_at' => now(),
            'two_factor_last' => null,
        ])->save();

        return $codes;
    }

    public static function turnOff(User $user)
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null, 'two_factor_last' => null])->save();
    }

    /** Checks a code from the app, or a recovery code. Either works only once. */
    public static function accepts(User $user, $code)
    {
        return DB::transaction(function () use ($user, $code) {
            $row = User::whereKey($user->id)->lockForUpdate()->first();
            if (! $row || ! self::isOn($row)) {
                return false;
            }
            $digits = preg_replace('/\s/', '', (string) $code);
            if (preg_match('/^\d{6}$/', $digits)) {
                $step = (new Google2FA)->verifyKeyNewer(decrypt($row->two_factor_secret), $digits, (int) $row->two_factor_last, 1);
                if ($step === false) {
                    return false;
                }
                $row->forceFill(['two_factor_last' => $step])->save();

                return true;
            }
            $left = (array) json_decode((string) $row->two_factor_recovery, true);
            $at = array_search(self::hash(Str::lower($digits)), $left, true);
            if ($at === false) {
                return false;
            }
            unset($left[$at]);
            $row->forceFill(['two_factor_recovery' => json_encode(array_values($left))])->save();

            return true;
        });
    }

    public static function recoveryLeft(User $user)
    {
        return count((array) json_decode((string) $user->two_factor_recovery, true));
    }

    protected static function hash($code)
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
