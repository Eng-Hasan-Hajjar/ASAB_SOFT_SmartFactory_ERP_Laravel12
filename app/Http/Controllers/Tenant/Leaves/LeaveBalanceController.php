<?php

namespace App\Http\Controllers\Tenant\Leaves;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveBalanceController extends Controller
{
    public function index(Request $request, LeaveService $leaves): View
    {
        Gate::authorize('leaves.manage');
        $year = $request->integer('year') ?: today()->year;

        $employees = Employee::query()->where('status', '!=', 'terminated')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name_ar', 'like', '%'.$request->query('q').'%')->orWhere('employee_no', 'like', '%'.$request->query('q').'%')))
            ->orderBy('employee_no')->paginate(20)->withQueryString();
        $types = LeaveType::query()->where('is_active', true)->where('requires_balance', true)->orderBy('id')->get();

        // Make sure each visible employee has a balance row per type (idempotent).
        foreach ($employees as $employee) {
            foreach ($types as $type) {
                $leaves->balanceFor($employee, $type, $year);
            }
        }

        $balances = LeaveBalance::query()->whereIn('employee_id', $employees->pluck('id'))->where('year', $year)->get()
            ->groupBy('employee_id')->map(fn ($rows) => $rows->keyBy('leave_type_id'));

        return view('tenant.leaves.balances', compact('employees', 'types', 'balances', 'year'));
    }

    public function update(Request $request, LeaveBalance $leaveBalance): RedirectResponse
    {
        Gate::authorize('leaves.manage');
        $data = $request->validate([
            'entitled_days' => ['required', 'numeric', 'min:0', 'max:365'],
            'carried_days' => ['required', 'numeric', 'min:0', 'max:365'],
        ]);
        $leaveBalance->update($data);

        return back()->with('status', __('Balance updated.'));
    }
}
