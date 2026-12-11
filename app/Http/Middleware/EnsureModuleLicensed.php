<?php

namespace App\Http\Middleware;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard: the current factory's licence must include the module.
 * Usage: ->middleware('module:hr')
 */
class EnsureModuleLicensed
{
    public function __construct(protected TenantContext $context) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        $tenant = $this->context->get();

        if (! $tenant || ! $tenant->hasModule($module)) {
            return response()->view('errors.module-unavailable', ['module' => $module], 403);
        }

        return $next($request);
    }
}
