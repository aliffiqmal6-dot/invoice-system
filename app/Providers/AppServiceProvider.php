<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use App\Policies\SalesDocumentPolicy;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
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

        // Stable short names in polymorphic columns (audit logs, snapshots, links), never PHP class names.
        Relation::enforceMorphMap([
            'user' => User::class,
            'company' => Company::class,
            'customer' => Customer::class,
            'product' => Product::class,
            'quotation' => Quotation::class,
            'invoice' => Invoice::class,
        ]);

        Gate::policy(Quotation::class, SalesDocumentPolicy::class);
        Gate::policy(Invoice::class, SalesDocumentPolicy::class);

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
