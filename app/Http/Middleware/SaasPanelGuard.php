<?php

namespace App\Http\Middleware;

use App\Utils\ModuleUtil;
use App\Utils\SaasAccess;
use Closure;
use Illuminate\Http\Request;

/**
 * Keeps the SaaS panel and the subscriber panel apart.
 *
 * Runs in the global "web" middleware group, so it covers the core routes and every
 * module's routes (HRM, Essentials, CRM, Accounting ...).
 *
 * A superadmin (a username listed in ADMINISTRATOR_USERNAMES) works in the SaaS panel:
 * business pages are not reachable for them, only the SaaS tools listed below.
 *
 * "Sign in as user" switches the logged in user to a business user, who is not a
 * superadmin, so the subscriber panel opens normally.
 */
class SaasPanelGuard
{
    /**
     * Paths a superadmin may open.
     *
     * @var array
     */
    protected $allowed = [
        // SaaS console (Superadmin module)
        'superadmin',
        'superadmin/*',
        // system tools
        'manage-modules',
        'manage-modules/*',
        'upload-module',
        'regenerate',
        'backup',
        'backup/*',
        'log-viewer',
        'log-viewer/*',
        // module installers / updaters
        '*/install',
        '*/install/*',
        // account
        'user/profile',
        'user/update',
        'user/update-password',
        'user/security',
        'user/security/*',
        'sign-in-as-user/*',
        'show-notification/*',
        'support/image/*',
        'load-more-notifications',
        'get-total-unread',
        // auth and public pages
        'login',
        'logout',
        'password/*',
        'business/register',
        'business/register/*',
        'pricing',
        'package-duration-update',
        'page/*',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (empty($user)) {
            return $next($request);
        }

        if (! SaasAccess::isOwner($user)) {
            $staff = SaasAccess::staffRow($user);
            if ($staff && ! $staff->is_active) {
                // switched off while still logged in
                auth()->logout();
                $request->session()->invalidate();

                return $request->ajax() ? abort(403) : redirect('login');
            }
            if ($staff && ! SaasAccess::staffMayOpen($user, $request)) {
                if ($request->ajax() || $request->wantsJson()) {
                    abort(403, 'Unauthorized action.');
                }

                return $this->toConsole($request, in_array($request->path(), $this->landing) ? null : __('superadmin::saas.no_access'));
            }
            if (! $staff) {
                return $this->isLockedSale($request, $user) ? ModuleUtil::expiredResponse() : $next($request);
            }
        }

        // console logins need the second step; nothing else opens until it is set up
        if (\App\Utils\TwoFactor::isRequired($user) && ! \App\Utils\TwoFactor::isOn($user) && ! $request->is('user/security', 'user/security/*', 'logout')) {
            return $request->ajax() || $request->wantsJson() ? abort(403, __('user.two_factor_required')) : redirect('user/security');
        }

        // background calls (widgets, notifications, datatables) are left alone
        if ($request->ajax() || $request->wantsJson()) {
            return $next($request);
        }

        if ($request->is(...$this->allowed)) {
            return $next($request);
        }

        return $this->toConsole($request, in_array($request->path(), $this->landing) ? null : 'This page belongs to the subscriber panel. Use "Sign in as user" from Businesses to open a business.');
    }

    /** Where a login may land before it knows which panel it belongs to. */
    protected $landing = ['home', '/', 'pos/create'];

    /**
     * Ways to make a sale that do not ask for a running plan themselves. The normal ones
     * (POS, add sale, purchases, expenses ...) check it in their controllers.
     */
    protected function isLockedSale(Request $request, $user)
    {
        $path = $request->is('sells/convert-to-draft/*', 'sells/convert-to-proforma/*', 'sells/copy-quotation/*')
            || ($request->isMethod('post') && $request->is('import-sales'));

        return $path && ! app(ModuleUtil::class)->isSubscribed($user->business_id);
    }

    protected function toConsole(Request $request, $message)
    {
        // Superadmin routes do not load the session data the layout needs (currency,
        // business ...), and this guard runs before SetSessionData, so load it here
        // before sending the user to the console.
        if (! $request->session()->has('user')) {
            (new SetSessionData)->handle($request, function () {
                return null;
            });
        }

        return $message === null ? redirect('superadmin') : redirect('superadmin')->with('status', ['success' => 0, 'msg' => $message]);
    }
}
