<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the factory from the /f/{tenant} path segment and verifies the
 * signed-in user holds an ACTIVE membership in it. Runs before route-model
 * binding so every bound model is already tenant-scoped.
 *
 * Non-members receive 404 (not 403) so factory existence is not disclosed.
 */
class ResolveTenant
{
    public function __construct(protected TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $slug = $route?->parameter('tenant');
        $slug = $slug instanceof Tenant ? $slug->slug : $slug;

        $tenant = is_string($slug) ? Tenant::query()->where('slug', $slug)->first() : null;
        $user = $request->user();

        if (! $tenant || ! $user || ! $user->belongsToTenant($tenant)) {
            abort(404);
        }

        // Licence / subscription state (trial, active, suspended, expired, inactive).
        // Blocked factories keep all their data; only access is refused.
        if (! $tenant->isActive()) {
            return response()->view('errors.tenant-unavailable', [
                'tenant' => $tenant,
                'status' => $tenant->effectiveStatus(),
            ], 403);
        }

        $this->context->set($tenant);
        $route->forgetParameter('tenant');
        URL::defaults(['tenant' => $tenant->slug]);

        $request->session()->put('current_tenant_id', $tenant->id);

        if ($user->last_tenant_id !== $tenant->id) {
            $user->forceFill(['last_tenant_id' => $tenant->id])->saveQuietly();
        }

        // Re-evaluate locale now that the factory default is known.
        app(SetLocale::class)->resolve($request);

        view()->share('currentTenant', $tenant);
        view()->share('currentMembership', $this->context->membershipFor($user));

        return $next($request);
    }
}
