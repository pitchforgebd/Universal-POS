<?php

namespace App\Http\Middleware;

use Closure;

/**
 * Tells the browser what a page of this application may never do.
 *
 * Scripts load only from here and from the services listed below. Inline scripts are still
 * allowed because the pages are full of them; that ends with the new frontend.
 */
class SecurityHeaders
{
    /** Maps, captcha, live notifications and the payment pages. More: CSP_SCRIPT_HOSTS in .env */
    const SCRIPT_HOSTS = 'https://maps.googleapis.com https://maps.gstatic.com https://www.google.com https://www.gstatic.com https://cdnjs.cloudflare.com https://*.pusher.com https://checkout.stripe.com https://js.stripe.com https://checkout.razorpay.com https://checkout.flutterwave.com https://www.paypal.com https://www.paypalobjects.com';

    public function handle($request, Closure $next)
    {
        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => "base-uri 'self'; object-src 'none'; frame-ancestors 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' blob: ".trim(self::SCRIPT_HOSTS.' '.config('constants.csp_script_hosts')),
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
