<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\LoginLog;
use App\Providers\RouteServiceProvider;
use App\Utils\BusinessUtil;
use App\User;
use App\Utils\ModuleUtil;
use App\Utils\TwoFactor;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Rules\ReCaptcha;


class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * All Utils instance.
     */
    protected $businessUtil;

    protected $moduleUtil;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(BusinessUtil $businessUtil, ModuleUtil $moduleUtil)
    {
        $this->middleware('guest')->except('logout');
        $this->businessUtil = $businessUtil;
        $this->moduleUtil = $moduleUtil;
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Same steps as the framework's login, plus the login log and, for people who use it, the
     * code from their authenticator app.
     */
    public function login(Request $request)
    {
        $this->validateLogin($request);
        $username = $request->input($this->username());

        if ($this->hasTooManyLoginAttempts($request)) {
            LoginLog::add('locked', null, $username);
            $this->fireLockoutEvent($request);

            return $this->sendLockoutResponse($request);
        }

        $user = User::where('username', $username)->first();
        if ($user && TwoFactor::isOn($user) && Hash::check($request->input('password'), $user->password)) {
            $this->clearLoginAttempts($request);
            $request->session()->regenerate();
            $request->session()->put('two_factor_login', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => time(), 'tries' => 0, 'pass' => sha1($user->password)]);

            return redirect()->route('login.code');
        }

        if ($this->attemptLogin($request)) {
            return $this->sendLoginResponse($request);
        }

        $this->incrementLoginAttempts($request);
        LoginLog::add('wrong_password', $user, $username);

        return $this->sendFailedLoginResponse($request);
    }

    /** The person who gave the right password a moment ago and still owes the code. */
    private function waitingForCode(Request $request)
    {
        $wait = $request->session()->get('two_factor_login');
        $user = $wait && time() - $wait['at'] < 600 ? User::find($wait['id']) : null;
        if (! $user || ! TwoFactor::isOn($user) || sha1($user->password) !== $wait['pass']) {
            $request->session()->forget('two_factor_login');

            return null;
        }

        return $user;
    }

    public function showCodeForm(Request $request)
    {
        return $this->waitingForCode($request) ? view('auth.login_code') : redirect()->route('login');
    }

    public function checkCode(Request $request)
    {
        $user = $this->waitingForCode($request);
        if (! $user) {
            return redirect()->route('login');
        }
        // counted per user, so starting again from the password does not give fresh tries
        $key = 'two-factor|'.$user->id;
        if ($this->limiter()->tooManyAttempts($key, 5)) {
            LoginLog::add('locked', $user, $user->username);
            throw ValidationException::withMessages(['code' => __('auth.throttle', ['seconds' => $this->limiter()->availableIn($key), 'minutes' => ceil($this->limiter()->availableIn($key) / 60)])]);
        }
        if (! TwoFactor::accepts($user, $request->input('code'))) {
            $this->limiter()->hit($key, 300);
            LoginLog::add('wrong_code', $user, $user->username);
            throw ValidationException::withMessages(['code' => __('user.two_factor_wrong_code')]);
        }
        $this->limiter()->clear($key);
        $remember = $request->session()->pull('two_factor_login')['remember'];
        $this->guard()->login($user, $remember);

        return $this->sendLoginResponse($request);
    }

    /**
     * Change authentication from email to username
     *
     * @return void
     */
    public function username()
    {
        return 'username';
    }

    public function logout()
    {
        $this->businessUtil->activityLog(auth()->user(), 'logout');

        \Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * The user has been authenticated.
     * Check if the business is active or not.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $user
     * @return mixed
     */
    protected function authenticated(Request $request, $user)
    {
        $this->businessUtil->activityLog($user, 'login', null, [], false, $user->business_id);
        LoginLog::add('ok', $user, $user->username);

        if (! $user->business->is_active) {
            \Auth::logout();

            return redirect('/login')
              ->with(
                  'status',
                  ['success' => 0, 'msg' => __('lang_v1.business_inactive')]
              );
        } elseif ($user->status != 'active') {
            \Auth::logout();

            return redirect('/login')
              ->with(
                  'status',
                  ['success' => 0, 'msg' => __('lang_v1.user_inactive')]
              );
        } elseif (! $user->allow_login) {
            \Auth::logout();

            return redirect('/login')
                ->with(
                    'status',
                    ['success' => 0, 'msg' => __('lang_v1.login_not_allowed')]
                );
        } elseif (($user->user_type == 'user_customer') && ! $this->moduleUtil->hasThePermissionInSubscription($user->business_id, 'crm_module')) {
            \Auth::logout();

            return redirect('/login')
                ->with(
                    'status',
                    ['success' => 0, 'msg' => __('lang_v1.business_dont_have_crm_subscription')]
                );
        }
    }

    protected function redirectTo()
    {
        $user = \Auth::user();
        if (! $user->can('dashboard.data') && $user->can('sell.create')) {
            return '/pos/create';
        }

        if ($user->user_type == 'user_customer') {
            return 'contact/contact-dashboard';
        }

        return '/home';
    }

    public function validateLogin(Request $request)
    {
        if(config('constants.enable_recaptcha')){
            $this->validate($request, [
                $this->username() => 'required|string',
                'password' => 'required|string',
                'g-recaptcha-response' => ['required', new ReCaptcha]
            ]);
        }else{
            $this->validate($request, [
                $this->username() => 'required|string',
                'password' => 'required|string',
            ]);
        }
       
    }

}
