<?php

namespace App\Http\Middleware;

use Closure;

/**
 * Tells the browser what a page of this application may never do.
 *
 * Scripts are not restricted yet: the pages still carry inline scripts, which a strict
 * script-src would stop.
 */
class SecurityHeaders
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => "base-uri 'self'; object-src 'none'; frame-ancestors 'self'",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(self), geolocation=(self), microphone=(), payment=(self)',
        ];
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }
        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
