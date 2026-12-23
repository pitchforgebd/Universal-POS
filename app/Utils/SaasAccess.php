<?php

namespace App\Utils;

use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Who may do what in the SaaS console.
 *
 * The owner is a username in ADMINISTRATOR_USERNAMES and may do everything. Staff are rows in
 * saas_staff with a list of permissions. Every request a staff member makes is checked against
 * RULES in SaasPanelGuard, and whatever is not listed there is refused.
 */
class SaasAccess
{
    const PERMISSIONS = ['add_shops', 'fees', 'login_as', 'support', 'messages', 'packages', 'reports'];

    /** [methods, path, permission]. First match counts. '' = every staff member, 'owner' = never staff. */
    const RULES = [
        ['GET', 'superadmin', ''],
        ['GET', 'superadmin/business/create', 'add_shops'],
        ['GET', 'superadmin/business/*/edit', 'add_shops'],
        ['GET', 'superadmin/business', ''],
        ['GET', 'superadmin/business/*', ''],
        ['DELETE', 'superadmin/business/*', 'owner'],
        ['*', 'superadmin/business', 'add_shops'],
        ['*', 'superadmin/business/*', 'add_shops'],
        ['POST', 'superadmin/*/toggle-active/*', 'add_shops'],
        ['GET', 'superadmin/users/*', ''],
        ['POST', 'superadmin/update-password', 'login_as'],
        ['GET', 'sign-in-as-user/*', 'login_as'],
        ['DELETE', 'superadmin/fees/*', 'owner'],
        ['*', 'superadmin/fees', 'fees'],
        ['*', 'superadmin/fees/*', 'fees'],
        ['*', 'superadmin/superadmin-subscription', 'fees'],
        ['*', 'superadmin/superadmin-subscription/*', 'fees'],
        ['GET', 'superadmin/edit-subscription/*', 'fees'],
        ['POST', 'superadmin/update-subscription', 'fees'],
        ['*', 'superadmin/notes', ''],
        ['*', 'superadmin/notes/*', ''],
        ['*', 'superadmin/tickets', 'support'],
        ['*', 'superadmin/tickets/*', 'support'],
        ['*', 'superadmin/notices', 'messages'],
        ['*', 'superadmin/notices/*', 'messages'],
        ['*', 'superadmin/communicator', 'messages'],
        ['*', 'superadmin/communicator/*', 'messages'],
        ['*', 'superadmin/packages', 'packages'],
        ['*', 'superadmin/packages/*', 'packages'],
        ['*', 'superadmin/coupons', 'packages'],
        ['*', 'superadmin/coupons/*', 'packages'],
        ['GET', 'superadmin/reports/*', 'reports'],
        ['GET', 'superadmin/stats', 'reports'],
        // own account and things the page frame needs
        ['*', 'user/*', ''],
        ['GET', 'support/image/*', 'support'],
        ['GET', 'show-notification/*', ''],
        ['GET', 'load-more-notifications', ''],
        ['GET', 'get-total-unread', ''],
        ['POST', 'business/register/check-username', 'add_shops'],
        ['*', 'login', ''],
        ['*', 'logout', ''],
        ['*', 'password/*', ''],
    ];

    protected static $rows = [];

    public static function isOwner($user)
    {
        return ! empty($user) && in_array(strtolower((string) $user->username), self::ownerUsernames(), true);
    }

    public static function ownerUsernames()
    {
        return array_values(array_filter(array_map('trim', explode(',', strtolower((string) config('constants.administrator_usernames'))))));
    }

    /** The staff row of a user, switched on or not. Read once per request. */
    public static function staffRow($user)
    {
        if (empty($user)) {
            return null;
        }
        if (! array_key_exists($user->id, self::$rows)) {
            try {
                self::$rows[$user->id] = DB::table('saas_staff')->where('user_id', $user->id)->first();
            } catch (\Throwable $e) { // before the migration has run
                self::$rows[$user->id] = null;
            }
        }

        return self::$rows[$user->id];
    }

    public static function forget()
    {
        self::$rows = [];
    }

    public static function isStaff($user)
    {
        $row = self::staffRow($user);

        return ! empty($row) && (bool) $row->is_active && ! self::isOwner($user);
    }

    /** $permission: '' any console user, 'owner', or one of PERMISSIONS. */
    public static function can($user, $permission)
    {
        if (self::isOwner($user)) {
            return true;
        }
        if ($permission === 'owner' || ! self::isStaff($user)) {
            return false;
        }

        return $permission === '' || in_array($permission, (array) json_decode((string) self::staffRow($user)->permissions, true), true);
    }

    /** May this staff member make this request? */
    public static function staffMayOpen($user, Request $request)
    {
        $method = $request->method() == 'HEAD' ? 'GET' : $request->method();
        foreach (self::RULES as [$methods, $path, $permission]) {
            if (($methods == '*' || $methods == $method) && $request->is($path)) {
                return self::can($user, $permission) && ! self::touchesOwner($request);
            }
        }

        return false;
    }

    /** The owner's own business and logins are off limits, else staff could take over the console. */
    protected static function touchesOwner(Request $request)
    {
        $businesses = User::whereIn(DB::raw('LOWER(username)'), self::ownerUsernames())->pluck('business_id')->all();
        $ids = [$request->input('business_id')];
        if ($request->segment(1) == 'superadmin') {
            $ids[] = $request->segment(2);
            if (in_array($request->segment(2), ['business', 'users', 'fees'])) {
                $ids[] = $request->segment(3);
            }
        }
        $user_id = $request->is('sign-in-as-user/*') ? $request->segment(2) : ($request->is('superadmin/update-password') ? $request->input('user_id') : null);
        if ($user_id !== null) {
            $ids[] = User::withTrashed()->where('id', $user_id)->value('business_id');
        }
        foreach ($ids as $id) {
            if (is_scalar($id) && is_numeric($id) && in_array((int) $id, array_map('intval', $businesses), true)) {
                return true;
            }
        }

        return false;
    }
}
