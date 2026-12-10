<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Sends each visitor to the right place. */
    public function __invoke(Request $request): RedirectResponse|View
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if ($tenant = $user->defaultTenant()) {
            return redirect()->route('tenant.dashboard', ['tenant' => $tenant->slug]);
        }

        if ($user->isPlatformAdmin()) {
            return redirect()->route('platform.tenants.index');
        }

        return view('tenants.none');
    }
}
