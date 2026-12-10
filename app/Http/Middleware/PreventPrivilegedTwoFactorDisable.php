<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin and Accounts users cannot turn two-factor authentication off.
 * The button is hidden for them; this enforces it on the server too.
 */
class PreventPrivilegedTwoFactorDisable
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('two-factor.disable') && $request->user()?->mustUseTwoFactor()) {
            abort(403, __('Your role must keep two-factor authentication on.'));
        }

        return $next($request);
    }
}
