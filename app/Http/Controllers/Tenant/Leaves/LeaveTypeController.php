<?php

namespace App\Http\Controllers\Tenant\Leaves;

use App\Http\Controllers\Concerns\ManagesLifecycle;
use App\Http\Controllers\Controller;
use App\Models\LeaveType;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveTypeController extends Controller
{
    use ManagesLifecycle;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', LeaveType::class);
        $query = LeaveType::query();
        $this->applyListFilters($query, $request, ['name_ar', 'name_en', 'code']);

        return view('tenant.leaves.types.index', ['types' => $query->orderBy('id')->get()]);
    }

    public function create(): View
    {
        Gate::authorize('create', LeaveType::class);

        return view('tenant.leaves.types.form', ['type' => new LeaveType]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', LeaveType::class);
        LeaveType::create($this->validated($request));

        return redirect()->route('tenant.leave-types.index')->with('status', __('Saved.'));
    }

    public function edit(LeaveType $leaveType): View
    {
        Gate::authorize('update', $leaveType);

        return view('tenant.leaves.types.form', ['type' => $leaveType, 'history' => $this->history($leaveType)]);
    }

    public function update(Request $request, LeaveType $leaveType): RedirectResponse
    {
        Gate::authorize('update', $leaveType);
        $leaveType->update($this->validated($request, $leaveType));

        return redirect()->route('tenant.leave-types.index')->with('status', __('Saved.'));
    }

    public function toggle(LeaveType $leaveType): RedirectResponse
    {
        return $this->toggleActive($leaveType);
    }

    public function destroy(LeaveType $leaveType): RedirectResponse
    {
        return $this->archive($leaveType, 'tenant.leave-types.index');
    }

    public function restore(LeaveType $leaveType): RedirectResponse
    {
        return $this->restoreArchived($leaveType);
    }

    protected function validated(Request $request, ?LeaveType $type = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', TenantRule::unique('leave_types', 'code', $type?->id)],
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
            'annual_days' => ['required', 'numeric', 'min:0', 'max:365'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]) + [
            'is_paid' => $request->boolean('is_paid'),
            'requires_balance' => $request->boolean('requires_balance'),
            'allow_negative_balance' => $request->boolean('allow_negative_balance'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
