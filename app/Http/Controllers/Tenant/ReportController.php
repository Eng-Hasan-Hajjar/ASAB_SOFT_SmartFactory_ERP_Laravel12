<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\OrgUnit;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Real reports only (no placeholder report cards). */
class ReportController extends Controller
{
    public function index(): View
    {
        return view('tenant.reports.index');
    }

    public function headcount(): View
    {
        Gate::authorize('employees.view');

        $units = OrgUnit::query()->withCount([
            'employees as active_count' => fn ($q) => $q->where('status', 'active'),
            'employees as leave_count' => fn ($q) => $q->where('status', 'on_leave'),
            'employees as total_count',
        ])->orderBy('name_ar')->get();

        return view('tenant.reports.headcount', [
            'units' => $units,
            'unassigned' => Employee::query()->whereNull('org_unit_id')->count(),
            'byType' => Employee::query()->where('status', '!=', 'terminated')->selectRaw('employment_type, count(*) as c')->groupBy('employment_type')->pluck('c', 'employment_type'),
            'byStatus' => Employee::query()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }
}
