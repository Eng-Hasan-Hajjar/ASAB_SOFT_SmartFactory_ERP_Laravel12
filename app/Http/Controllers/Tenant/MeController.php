<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Correspondence;
use App\Services\AttendanceService;
use App\Services\CorrespondenceAccess;
use App\Services\StaffDirectory;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Self-service workspace for the signed-in user's own employee record. */
class MeController extends Controller
{
    public function show(Request $request, StaffDirectory $staff, TenantContext $context): View
    {
        $user = $request->user();
        $employee = $staff->employeeFor($user);
        $tenant = $context->get();

        $data = ['employee' => $employee, 'today' => null, 'recent' => collect(), 'leaves' => collect(), 'balances' => collect(), 'tasks' => collect()];

        if ($employee) {
            $employee->load(['orgUnit', 'position', 'manager', 'shift']);
            if ($tenant->hasModule('attendance')) {
                $data['today'] = AttendanceRecord::query()->where('employee_id', $employee->id)->whereDate('work_date', today()->toDateString())->first();
                $data['recent'] = AttendanceRecord::query()->where('employee_id', $employee->id)->latest('work_date')->limit(7)->get();
            }
            if ($tenant->hasModule('leaves')) {
                $data['leaves'] = $employee->leaveRequests()->with('leaveType')->limit(10)->get();
                $data['balances'] = $employee->leaveBalances()->with('leaveType')->where('year', today()->year)->get();
            }
        }

        if ($tenant->hasModule('correspondence') && Gate::allows('correspondence.view')) {
            $data['tasks'] = app(CorrespondenceAccess::class)->scope(Correspondence::query(), $user)
                ->whereNotIn('status', Correspondence::FINISHED)
                ->where(function ($q) use ($employee, $user) {
                    $q->where('created_by', $user->id);
                    if ($employee) {
                        $q->orWhere('responsible_employee_id', $employee->id)
                            ->orWhereHas('assignments', fn ($a) => $a->where('employee_id', $employee->id)->whereIn('status', ['pending', 'received']));
                    }
                })->latest('id')->limit(10)->get();
        }

        return view('tenant.me', $data + ['tz' => app(AttendanceService::class)->timezone()]);
    }

    public function clock(Request $request, StaffDirectory $staff, AttendanceService $attendance): RedirectResponse
    {
        Gate::authorize('attendance.self');
        $employee = $staff->employeeFor($request->user());
        abort_unless($employee, 403, __('Your account is not linked to an employee record.'));

        $record = $attendance->clock($employee, $request->user());

        return back()->with('status', $record->check_out_at ? __('Check-out recorded.') : __('Check-in recorded.'));
    }
}
