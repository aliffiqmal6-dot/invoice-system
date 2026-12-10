<?php

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureTwoFactorForPrivilegedUsers;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PreventPrivilegedTwoFactorDisable;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\UnauthorizedException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind a managed load balancer (Laravel Cloud) set TRUSTED_PROXIES=* so HTTPS and
        // client IPs (used for rate limits and audit) are read from the forwarded headers.
        if (filled($proxies = env('TRUSTED_PROXIES'))) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        $middleware->prepend(AssignRequestId::class);
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            EnsureUserIsActive::class,
            SetLocale::class,
            PreventPrivilegedTwoFactorDisable::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'mfa' => EnsureTwoFactorForPrivilegedUsers::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(fn (UnauthorizedException $e) => abort(403));
    })->create();
