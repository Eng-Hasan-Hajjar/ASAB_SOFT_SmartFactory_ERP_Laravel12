<?php

namespace App\Providers;

use App\Models\Correspondence;
use App\Models\Employee;
use App\Models\EmploymentContract;
use App\Models\TechnicalDocument;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PermissionRegistry;
use App\Services\StaffDirectory;
use App\Support\AuthEventSubscriber;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        $this->app->scoped(StaffDirectory::class);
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

            $context = $this->app->make(TenantContext::class);

            // Licensed modules are enforced here (backend), not only in the menu.
            $module = $this->app->make(PermissionRegistry::class)->moduleOf($ability);
            if ($module !== null && ! $context->get()?->hasModule($module)) {
                return false;
            }

            return (bool) $context->membershipFor($user)?->hasPermission($ability);
        });

        // Stable aliases for polymorphic attachments (Phase 02 models only, so
        // Phase 01 audit rows that store full class names stay valid).
        Relation::morphMap([
            'employee' => Employee::class,
            'employment_contract' => EmploymentContract::class,
            'technical_document' => TechnicalDocument::class,
            'correspondence' => Correspondence::class,
        ]);

        Event::subscribe(AuthEventSubscriber::class);

        Route::model('platformTenant', Tenant::class);

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        ResetPassword::createUrlUsing(fn ($user, string $token) => route('password.reset', [
            'token' => $token, 'email' => $user->getEmailForPasswordReset(),
        ]));
    }
}
