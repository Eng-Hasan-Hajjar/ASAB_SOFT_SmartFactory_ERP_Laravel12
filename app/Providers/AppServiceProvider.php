<?php

namespace App\Providers;

use App\Models\Tenant;
use App\Models\User;
use App\Services\PermissionRegistry;
use App\Support\AuthEventSubscriber;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped: a fresh tenant context per request / queued job.
        $this->app->scoped(TenantContext::class);
        $this->app->singleton(PermissionRegistry::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->mixedCase()->numbers()->uncompromised()
            : Password::min(8)->letters()->numbers());

        // Permission-catalog abilities are answered from the user's active
        // membership in the CURRENT factory only. Other abilities fall
        // through to policies.
        Gate::before(function (User $user, string $ability) {
            if (! $this->app->make(PermissionRegistry::class)->has($ability)) {
                return null;
            }

            return (bool) $this->app->make(TenantContext::class)->membershipFor($user)?->hasPermission($ability);
        });

        Event::subscribe(AuthEventSubscriber::class);

        Route::model('platformTenant', Tenant::class);

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        ResetPassword::createUrlUsing(fn ($user, string $token) => route('password.reset', [
            'token' => $token, 'email' => $user->getEmailForPasswordReset(),
        ]));
    }
}
