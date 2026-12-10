<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin and Accounts users must turn on two-factor authentication before using the app.
 * Until they do, every page except the security settings sends them there.
 */
class EnsureTwoFactorForPrivilegedUsers
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->mustUseTwoFactor() && ! $user->hasTwoFactorEnabled()) {
            return redirect()->route('settings.security')
                ->with('error', __('Turn on two-factor authentication to continue.'));
        }

        return $next($request);
    }
}
