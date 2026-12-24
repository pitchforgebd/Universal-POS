<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * One password rule for every form that sets a password, whichever controller it posts to.
 * The rule itself is Password::defaults() in AuthServiceProvider.
 */
class PasswordRules
{
    /** Forms that set a password. Add new ones here. */
    const FORMS = [
        'users', 'users/*', 'user/update-password', 'business/register', 'password/reset',
        'crm/contact-login', 'crm/contact-login/*', 'contact/contact-password-update',
        'superadmin/update-password', 'superadmin/business', 'superadmin/staff', 'superadmin/staff/*',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (! $request->isMethodSafe() && $request->is(...self::FORMS)) {
            foreach (['password', 'new_password'] as $field) {
                $value = $request->input($field);
                if ($value === null || $value === '') {
                    continue; // "leave blank to keep": the form's own rules decide if it is required
                }
                if (Validator::make([$field => $value], [$field => ['string', 'max:100', Password::defaults()]])->fails()) {
                    return $this->refuse($request, $field);
                }
            }
        }

        return $next($request);
    }

    protected function refuse(Request $request, $field)
    {
        $msg = __('user.password_rule');
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => 0, 'msg' => $msg]);
        }

        return redirect()->back()->withInput($request->except('password', 'password_confirmation', 'confirm_password', 'current_password', 'new_password'))
            ->withErrors([$field => $msg])
            ->with('status', ['success' => 0, 'msg' => $msg]);
    }
}
