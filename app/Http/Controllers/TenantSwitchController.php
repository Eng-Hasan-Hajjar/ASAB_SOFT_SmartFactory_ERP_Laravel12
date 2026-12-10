<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantSwitchController extends Controller
{
    public function index(Request $request): View
    {
        $memberships = $request->user()->activeMemberships()->with('tenant')->get()
            ->sortBy(fn ($m) => $m->tenant->displayName());

        return view('tenants.select', ['memberships' => $memberships]);
    }
}
