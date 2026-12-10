<?php

namespace App\Http\Middleware;

use App\Services\TenantSettings;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locale priority: user preference → session → factory default → app default.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $this->resolve($request);

        return $next($request);
    }

    public function resolve(Request $request): void
    {
        $supported = array_keys(config('erp.locales'));
        $context = app(TenantContext::class);

        $candidates = [
            $request->user()?->locale,
            $request->hasSession() ? $request->session()->get('locale') : null,
            $context->check() ? app(TenantSettings::class)->get($context->get(), 'locale') : null,
            config('app.locale'),
        ];

        foreach ($candidates as $locale) {
            if ($locale && in_array($locale, $supported, true)) {
                app()->setLocale($locale);
                break;
            }
        }
    }
}
