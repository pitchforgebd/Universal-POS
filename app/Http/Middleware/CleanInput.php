<?php

namespace App\Http\Middleware;

use App\Utils\SaasAccess;
use App\Utils\SafeText;
use Closure;
use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/** Takes scripts out of everything shops and visitors send. The console may store them (tracking code). */
class CleanInput extends TransformsRequest
{
    public function handle($request, Closure $next)
    {
        if ($request->user() instanceof \App\User && SaasAccess::can($request->user(), '')) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }

    protected function transform($key, $value)
    {
        // passwords are never shown, and changing one would lock the person out
        if (! is_string($value) || preg_match('/password|_token$/i', $key)) {
            return $value;
        }

        return SafeText::clean($value);
    }
}
