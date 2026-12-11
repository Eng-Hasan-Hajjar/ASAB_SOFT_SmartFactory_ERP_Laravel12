<?php

namespace App\Http\Controllers\Tenant\Attendance;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OrgUnit;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Shift distribution (roster) and dated shift assignments. */
class ShiftAssignmentController extends Controller
{
    public function roster(Request $request): View
    {
        Gate::authorize('shifts.view');

        $start = Carbon::parse($request->query('week', today()->toDateString()))->startOfWeek(Carbon::SATURDAY);
        $days = collect(range(0, 6))->map(fn ($i) => $start->copy()->addDays($i));

        $employees = Employee::query()->where('status', '!=', 'terminated')
            ->when($request->filled('org_unit_id'), fn ($q) => $q->where('org_unit_id', $request->integer('org_unit_id')))
            ->with(['shift', 'shiftAssignments.shift'])->orderBy('name_ar')->paginate(30)->withQueryString();

        $leaves = LeaveRequest::query()->where('status', LeaveRequest::APPROVED)
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereDate('start_date', '<=', $days->last()->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())->get()->groupBy('employee_id');

        $grid = [];
        foreach ($employees as $employee) {
            foreach ($days as $day) {
                $assignment = $employee->shiftAssignments->first(fn ($a) => $a->start_date->lte($day) && (! $a->end_date || $a->end_date->gte($day)));
                $shift = $assignment?->shift ?? $employee->shift;
                $onLeave = ($leaves[$employee->id] ?? collect())->first(fn ($l) => $l->start_date->lte($day) && $l->end_date->gte($day));
                $grid[$employee->id][$day->toDateString()] = [
                    'shift' => $shift, 'works' => $shift && $shift->isWorkDay($day), 'leave' => (bool) $onLeave,
                ];
            }
        }

        return view('tenant.attendance.roster', [
            'employees' => $employees, 'days' => $days, 'grid' => $grid, 'start' => $start,
            'units' => OrgUnit::query()->orderBy('name_ar')->get(),
            'shifts' => Shift::query()->where('is_active', true)->orderBy('start_time')->get(),
            'allEmployees' => Employee::query()->where('status', '!=', 'terminated')->orderBy('name_ar')->get(['id', 'name_ar', 'name_en', 'employee_no']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('shifts.manage');

        $data = $request->validate([
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer', TenantRule::exists('employees')],
            'shift_id' => ['required', 'integer', TenantRule::exists('shifts', activeOnly: true)],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        foreach (array_unique($data['employee_ids']) as $employeeId) {
            ShiftAssignment::create([
                'employee_id' => $employeeId, 'shift_id' => $data['shift_id'], 'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null, 'notes' => $data['notes'] ?? null, 'created_by' => $request->user()->id,
            ]);
        }

        return back()->with('status', __('Shift assigned to :count employee(s).', ['count' => count(array_unique($data['employee_ids']))]));
    }

    public function destroy(ShiftAssignment $shiftAssignment): RedirectResponse
    {
        Gate::authorize('shifts.manage');
        $shiftAssignment->delete();

        return back()->with('status', __('Removed.'));
    }
}
