<?php

namespace App\Http\Middleware;

use Closure;

/**
 * Behind the "setData" and "authh" route aliases, which the modules' own routes also use.
 */
class IsInstalled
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
        // There is no web installer: a new server gets its .env by hand.
        abort_unless(isAppInstalled(), 503, 'The .env file is missing.');

        return $next($request);
    }
}
