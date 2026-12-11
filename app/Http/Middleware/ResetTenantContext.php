<?php

namespace App\Http\Middleware;

use App\Services\StaffDirectory;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guarantees no factory context leaks between requests (long-running
 * workers such as Octane, and consecutive requests inside tests).
 */
class ResetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $this->reset();

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $this->reset();
    }

    protected function reset(): void
    {
        app(TenantContext::class)->forget();
        app(StaffDirectory::class)->flush();
        URL::defaults(['tenant' => null]);
        view()->share(['currentTenant' => null, 'currentMembership' => null]);
    }
}
