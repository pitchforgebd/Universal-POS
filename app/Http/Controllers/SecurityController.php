<?php

namespace App\Http\Controllers;

use App\LoginLog;
use App\User;
use App\Utils\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** A user's own login security: two-step login, other devices, recent logins. */
class SecurityController extends Controller
{
    public function __construct()
    {
        // support looking at a shop through "Sign in as user" must not touch that person's login
        $this->middleware(function ($request, $next) {
            abort_if(! empty(session('previous_user_id')), 403, 'Unauthorized action.');

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $on = TwoFactor::isOn($user);
        $secret = null;
        if (! $on) {
            $secret = session('two_factor_new') ?: TwoFactor::newSecret();
            session(['two_factor_new' => $secret]);
        }

        return view('user.security')->with([
            'on' => $on,
            'required' => TwoFactor::isRequired($user),
            'secret' => $secret,
            'qr' => $secret ? (new \Milon\Barcode\DNS2D)->getBarcodeSVG(TwoFactor::url($user, $secret), 'QRCODE', 5, 5) : null,
            'codes' => session('two_factor_codes'),
            'left' => $on ? TwoFactor::recoveryLeft($user) : 0,
            'tokens' => $this->liveTokens($user)->count(),
            'logs' => LoginLog::where('user_id', $user->id)->latest('id')->limit(15)->get(),
        ]);
    }

    public function turnOn(Request $request)
    {
        $user = $request->user();
        $secret = session('two_factor_new');
        if (TwoFactor::isOn($user) || ! $secret) {
            return redirect('user/security');
        }
        if (! TwoFactor::secretAccepts($secret, $request->input('code'))) {
            return $this->back(0, __('user.two_factor_wrong_code'));
        }
        $codes = TwoFactor::turnOn($user, $secret);
        session()->forget('two_factor_new');

        return $this->back(1, __('user.two_factor_is_on'))->with('two_factor_codes', $codes);
    }

    public function turnOff(Request $request)
    {
        $user = $request->user();
        if (TwoFactor::isRequired($user)) {
            return $this->back(0, __('user.two_factor_required'));
        }
        if (! Hash::check((string) $request->input('password'), $user->password)) {
            return $this->back(0, __('lang_v1.u_have_entered_wrong_password'));
        }
        TwoFactor::turnOff($user);

        return $this->back(1, __('user.two_factor_is_off'));
    }

    /** Ends every other session, remembered login and API token of this user. */
    public function logoutOthers(Request $request)
    {
        $user = User::findOrFail($request->user()->id);
        if (! Hash::check((string) $request->input('password'), $user->password)) {
            return $this->back(0, __('lang_v1.u_have_entered_wrong_password'));
        }
        // a new hash of the same password: AuthenticateSession drops every session that holds the old one
        $user->password = Hash::make($request->input('password'));
        $user->save();
        Auth::setUser($user);

        return $this->back(1, __('user.others_logged_out'));
    }

    private function liveTokens($user)
    {
        return DB::table('oauth_access_tokens')->where('user_id', $user->id)->where('revoked', 0)->where(function ($q) {
            // an expired token may still have a refresh token that works
            $q->where('expires_at', '>', now())->orWhereExists(function ($r) {
                $r->selectRaw('1')->from('oauth_refresh_tokens')->whereColumn('access_token_id', 'oauth_access_tokens.id')->where('revoked', 0)->where('expires_at', '>', now());
            });
        });
    }

    /** Cuts off every app that uses this person's account, without touching the password. */
    public function revokeTokens(Request $request)
    {
        $request->user()->revokeApiTokens();

        return $this->back(1, __('user.tokens_revoked'));
    }

    protected function back($success, $msg)
    {
        return redirect('user/security')->with('status', ['success' => $success, 'msg' => $msg]);
    }
}
