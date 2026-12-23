<?php

namespace App\Http\Middleware;

use App\Utils\SaasAccess;
use Closure;

class Superadmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $user = $request->user();

        if (SaasAccess::isOwner($user) || (SaasAccess::isStaff($user) && SaasAccess::staffMayOpen($user, $request))) {
            return $next($request);
        }
        abort(403, 'Unauthorized action.');
    }
}
