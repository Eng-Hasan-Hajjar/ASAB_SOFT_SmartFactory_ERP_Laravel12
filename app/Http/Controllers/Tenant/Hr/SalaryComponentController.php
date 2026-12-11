<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\SalaryComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Basic allowances / deductions (reference data, not a payroll engine). */
class SalaryComponentController extends Controller
{
    public function store(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('manageSalary', $employee);

        $data = $request->validate([
            'kind' => ['required', Rule::in(SalaryComponent::KINDS)],
            'name' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'currency' => ['required', Rule::in(config('erp.currencies'))],
            'is_recurring' => ['boolean'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $employee->salaryComponents()->create($data + ['is_recurring' => $request->boolean('is_recurring')]);

        return redirect()->route('tenant.employees.show', ['employee' => $employee, 'tab' => 'salary'])->with('status', __('Saved.'));
    }

    public function destroy(SalaryComponent $salaryComponent): RedirectResponse
    {
        Gate::authorize('manageSalary', $salaryComponent->employee);
        $salaryComponent->delete();

        return back()->with('status', __('Removed.'));
    }
}
