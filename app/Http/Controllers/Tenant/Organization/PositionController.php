<?php

namespace App\Http\Controllers\Tenant\Organization;

use App\Http\Controllers\Concerns\ManagesLifecycle;
use App\Http\Controllers\Controller;
use App\Models\JobTitle;
use App\Models\OrgUnit;
use App\Models\Position;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PositionController extends Controller
{
    use ManagesLifecycle;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Position::class);

        $query = Position::query()->with(['orgUnit', 'reportsTo', 'jobTitle'])->withCount('employees')
            ->when($request->filled('org_unit_id'), fn ($q) => $q->where('org_unit_id', $request->integer('org_unit_id')));
        $this->applyListFilters($query, $request, ['name_ar', 'name_en', 'code']);

        return view('tenant.org.positions.index', [
            'positions' => $query->orderBy('name_ar')->paginate(25)->withQueryString(),
            'units' => OrgUnit::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Position::class);

        return view('tenant.org.positions.form', ['position' => new Position, ...$this->options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Position::class);
        $position = Position::create($this->validated($request));

        return redirect()->route('tenant.positions.show', ['position' => $position])->with('status', __('Saved.'));
    }

    public function show(Position $position): View
    {
        Gate::authorize('view', $position);
        $position->load(['orgUnit', 'reportsTo', 'jobTitle', 'subordinates', 'employees']);

        return view('tenant.org.positions.show', ['position' => $position, 'history' => $this->history($position)]);
    }

    public function edit(Position $position): View
    {
        Gate::authorize('update', $position);

        return view('tenant.org.positions.form', ['position' => $position, ...$this->options($position)]);
    }

    public function update(Request $request, Position $position): RedirectResponse
    {
        Gate::authorize('update', $position);
        $position->update($this->validated($request, $position));

        return redirect()->route('tenant.positions.show', ['position' => $position])->with('status', __('Saved.'));
    }

    public function toggle(Position $position): RedirectResponse
    {
        return $this->toggleActive($position);
    }

    public function destroy(Position $position): RedirectResponse
    {
        $blocked = $position->employees()->exists() ? __('Employees still hold this position. Reassign them first.') : null;

        return $this->archive($position, 'tenant.positions.index', $blocked);
    }

    public function restore(Position $position): RedirectResponse
    {
        return $this->restoreArchived($position);
    }

    protected function validated(Request $request, ?Position $position = null): array
    {
        return $request->validate([
            'org_unit_id' => ['nullable', 'integer', TenantRule::exists('org_units')],
            'job_title_id' => ['nullable', 'integer', TenantRule::exists('job_titles')],
            'reports_to_id' => ['nullable', 'integer', TenantRule::exists('positions')],
            'code' => ['nullable', 'string', 'max:30', TenantRule::unique('positions', 'code', $position?->id)],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'responsibilities' => ['nullable', 'string', 'max:5000'],
            'grade' => ['nullable', 'string', 'max:30'],
            'headcount' => ['required', 'integer', 'min:1', 'max:10000'],
        ]) + ['is_active' => $request->boolean('is_active', true)];
    }

    protected function options(?Position $position = null): array
    {
        $exclude = $position?->exists ? array_merge([$position->id], $position->descendantIds()) : [];

        return [
            'units' => OrgUnit::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'titles' => JobTitle::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'superiors' => Position::query()->whereNotIn('id', $exclude)->orderBy('name_ar')->get(),
        ];
    }
}
