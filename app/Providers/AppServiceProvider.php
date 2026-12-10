<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(10)->letters()->numbers()
            ->when($this->app->isProduction(), fn (Password $rule) => $rule->uncompromised()));

        $this->registerSecurityAuditing();
    }

    private function registerSecurityAuditing(): void
    {
        Event::listen(function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
                app(AuditLogger::class)->record('auth.login', $event->user, actor: $event->user);
            }
        });

        Event::listen(function (Logout $event) {
            if ($event->user instanceof User) {
                app(AuditLogger::class)->record('auth.logout', $event->user, actor: $event->user);
            }
        });

        Event::listen(function (Failed $event) {
            if ($event->user instanceof User) {
                app(AuditLogger::class)->record('auth.failed', $event->user, actor: $event->user);
            }
        });

        Event::listen(function (PasswordReset $event) {
            if ($event->user instanceof User) {
                app(AuditLogger::class)->record('auth.password_reset', $event->user, actor: $event->user);
            }
        });

        Event::listen(function (TwoFactorAuthenticationConfirmed $event) {
            app(AuditLogger::class)->record('auth.two_factor_enabled', $event->user, actor: $event->user);
        });

        Event::listen(function (TwoFactorAuthenticationDisabled $event) {
            app(AuditLogger::class)->record('auth.two_factor_disabled', $event->user, actor: $event->user);
        });
    }
}
