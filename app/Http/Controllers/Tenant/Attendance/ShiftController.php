<?php

namespace App\Http\Controllers\Tenant\Attendance;

use App\Http\Controllers\Concerns\ManagesLifecycle;
use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShiftController extends Controller
{
    use ManagesLifecycle;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shift::class);
        $query = Shift::query()->withCount('assignments');
        $this->applyListFilters($query, $request, ['name_ar', 'name_en', 'code']);

        return view('tenant.attendance.shifts.index', ['shifts' => $query->orderBy('start_time')->get()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Shift::class);

        return view('tenant.attendance.shifts.form', ['shift' => new Shift(['kind' => 'morning', 'start_time' => '08:00', 'end_time' => '16:00', 'break_minutes' => 30, 'grace_minutes' => 10, 'work_days' => [0, 1, 2, 3, 4]])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Shift::class);
        Shift::create($this->validated($request));

        return redirect()->route('tenant.shifts.index')->with('status', __('Saved.'));
    }

    public function edit(Shift $shift): View
    {
        Gate::authorize('update', $shift);

        return view('tenant.attendance.shifts.form', ['shift' => $shift, 'history' => $this->history($shift)]);
    }

    public function update(Request $request, Shift $shift): RedirectResponse
    {
        Gate::authorize('update', $shift);
        $shift->update($this->validated($request, $shift));

        return redirect()->route('tenant.shifts.index')->with('status', __('Saved.'));
    }

    public function toggle(Shift $shift): RedirectResponse
    {
        return $this->toggleActive($shift);
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        return $this->archive($shift, 'tenant.shifts.index');
    }

    public function restore(Shift $shift): RedirectResponse
    {
        return $this->restoreArchived($shift);
    }

    protected function validated(Request $request, ?Shift $shift = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', TenantRule::unique('shifts', 'code', $shift?->id)],
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::in(Shift::KINDS)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:600'],
            'grace_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['integer', 'between:0,6'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $data['work_days'] = array_values(array_unique(array_map('intval', $data['work_days'])));

        return $data + ['is_active' => $request->boolean('is_active', true)];
    }
}
