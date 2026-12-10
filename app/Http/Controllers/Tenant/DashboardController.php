<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\Role;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(TenantContext $context): View
    {
        Gate::authorize('dashboard.view');

        $tenant = $context->get();

        $stats = [
            'members_active' => Membership::query()->where('status', Membership::STATUS_ACTIVE)->count(),
            'members_suspended' => Membership::query()->where('status', Membership::STATUS_SUSPENDED)->count(),
            'roles' => Role::query()->count(),
            'audit_today' => AuditLog::forTenant($tenant->id)->where('created_at', '>=', now()->startOfDay())->count(),
        ];

        $recent = Gate::allows('audit.view')
            ? AuditLog::forTenant($tenant->id)->with('user')->latest('id')->limit(8)->get()
            : collect();

        return view('tenant.dashboard', compact('tenant', 'stats', 'recent'));
    }
}
