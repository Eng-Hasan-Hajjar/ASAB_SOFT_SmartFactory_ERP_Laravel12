<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Correspondence;
use App\Models\Employee;
use App\Models\EmploymentContract;
use App\Models\LeaveRequest;
use App\Models\Membership;
use App\Models\OrgUnit;
use App\Models\Role;
use App\Services\CorrespondenceAccess;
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

        // Phase 02 — real figures, only for modules that are licensed AND visible to the user.
        $hr = [];
        if ($tenant->hasModule('hr') && Gate::allows('employees.view')) {
            $hr['employees'] = Employee::query()->where('status', '!=', 'terminated')->count();
            $hr['org_units'] = OrgUnit::query()->where('is_active', true)->count();
        }
        if ($tenant->hasModule('hr') && Gate::allows('contracts.view')) {
            $days = (int) config('erp.hr.contract_expiry_warning_days', 30);
            $hr['contracts_expiring'] = EmploymentContract::query()->where('status', 'active')->whereNotNull('end_date')
                ->whereBetween('end_date', [today()->toDateString(), today()->addDays($days)->toDateString()])->count();
        }
        if ($tenant->hasModule('attendance') && Gate::allows('attendance.view')) {
            $hr['present_today'] = AttendanceRecord::query()->whereDate('work_date', today()->toDateString())->whereIn('status', ['present', 'late', 'incomplete'])->count();
            $hr['absent_today'] = AttendanceRecord::query()->whereDate('work_date', today()->toDateString())->where('status', 'absent')->count();
        }
        if ($tenant->hasModule('leaves') && Gate::allows('leaves.view')) {
            $hr['leaves_pending'] = LeaveRequest::query()->where('status', 'pending')->count();
            $hr['on_leave_today'] = LeaveRequest::query()->where('status', 'approved')
                ->whereDate('start_date', '<=', today()->toDateString())->whereDate('end_date', '>=', today()->toDateString())->count();
        }
        if ($tenant->hasModule('correspondence') && Gate::allows('correspondence.view')) {
            $visible = app(CorrespondenceAccess::class)->scope(Correspondence::query(), request()->user());
            $hr['corr_open'] = (clone $visible)->whereNotIn('status', Correspondence::FINISHED)->count();
            $hr['corr_overdue'] = (clone $visible)->overdue()->count();
        }

        $recent = Gate::allows('audit.view')
            ? AuditLog::forTenant($tenant->id)->with('user')->latest('id')->limit(8)->get()
            : collect();

        return view('tenant.dashboard', compact('tenant', 'stats', 'recent', 'hr'));
    }
}
