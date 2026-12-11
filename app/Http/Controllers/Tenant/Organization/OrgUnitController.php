<?php

namespace App\Http\Controllers\Tenant\Organization;

use App\Http\Controllers\Concerns\ManagesLifecycle;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\OrgUnit;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrgUnitController extends Controller
{
    use ManagesLifecycle;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', OrgUnit::class);

        $filtered = $request->filled('q') || $request->filled('state') || $request->filled('type');
        $query = OrgUnit::query()->with('manager')->withCount(['employees', 'children'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')));
        $this->applyListFilters($query, $request, ['name_ar', 'name_en', 'code']);
        $units = $query->orderBy('sort_order')->orderBy('id')->get();

        return view('tenant.org.units.index', [
            'units' => $units,
            'tree' => $filtered ? null : $this->buildTree($units),
            'filtered' => $filtered,
        ]);
    }

    /** Interactive org chart (data rendered as nested JSON for Alpine). */
    public function chart(): View
    {
        Gate::authorize('viewAny', OrgUnit::class);

        $units = OrgUnit::query()->where('is_active', true)->with(['manager', 'positions' => fn ($q) => $q->where('is_active', true)])
            ->withCount('employees')->orderBy('sort_order')->orderBy('id')->get();

        return view('tenant.org.units.chart', ['nodes' => $this->chartNodes($units)]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', OrgUnit::class);

        return view('tenant.org.units.form', ['unit' => new OrgUnit(['parent_id' => $request->integer('parent') ?: null, 'type' => 'department']), ...$this->options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', OrgUnit::class);
        $unit = OrgUnit::create($this->validated($request));

        return redirect()->route('tenant.org-units.show', ['orgUnit' => $unit])->with('status', __('Saved.'));
    }

    public function show(OrgUnit $orgUnit): View
    {
        Gate::authorize('view', $orgUnit);
        $orgUnit->load(['parent', 'manager', 'children' => fn ($q) => $q->withCount('employees'), 'positions.jobTitle']);

        return view('tenant.org.units.show', [
            'unit' => $orgUnit,
            'ancestors' => $orgUnit->ancestors(),
            'employees' => $orgUnit->employees()->with('position')->orderBy('name_ar')->limit(100)->get(),
            'history' => $this->history($orgUnit),
        ]);
    }

    public function edit(OrgUnit $orgUnit): View
    {
        Gate::authorize('update', $orgUnit);

        return view('tenant.org.units.form', ['unit' => $orgUnit, ...$this->options($orgUnit)]);
    }

    public function update(Request $request, OrgUnit $orgUnit): RedirectResponse
    {
        Gate::authorize('update', $orgUnit);
        $orgUnit->update($this->validated($request, $orgUnit));

        return redirect()->route('tenant.org-units.show', ['orgUnit' => $orgUnit])->with('status', __('Saved.'));
    }

    public function toggle(OrgUnit $orgUnit): RedirectResponse
    {
        return $this->toggleActive($orgUnit);
    }

    public function destroy(OrgUnit $orgUnit): RedirectResponse
    {
        $blocked = $orgUnit->children()->exists() || $orgUnit->employees()->exists()
            ? __('This unit still has sub-units or employees. Move them first.') : null;

        return $this->archive($orgUnit, 'tenant.org-units.index', $blocked);
    }

    public function restore(OrgUnit $orgUnit): RedirectResponse
    {
        if ($orgUnit->parent_id && ! OrgUnit::query()->whereKey($orgUnit->parent_id)->exists()) {
            $orgUnit->parent_id = null; // parent archived meanwhile: restore at root level
            $orgUnit->saveQuietly();
        }

        return $this->restoreArchived($orgUnit);
    }

    protected function validated(Request $request, ?OrgUnit $unit = null): array
    {
        return $request->validate([
            'parent_id' => ['nullable', 'integer', TenantRule::exists('org_units')],
            'type' => ['required', Rule::in(OrgUnit::TYPES)],
            'code' => ['nullable', 'string', 'max:30', TenantRule::unique('org_units', 'code', $unit?->id)],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'manager_employee_id' => ['nullable', 'integer', TenantRule::exists('employees')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ]) + ['is_active' => $request->boolean('is_active', true), 'sort_order' => $request->integer('sort_order')];
    }

    protected function options(?OrgUnit $unit = null): array
    {
        $exclude = $unit?->exists ? array_merge([$unit->id], $unit->descendantIds()) : [];

        return [
            'parents' => OrgUnit::query()->whereNotIn('id', $exclude)->orderBy('name_ar')->get(),
            'managers' => Employee::query()->where('status', '!=', 'terminated')->orderBy('name_ar')->get(['id', 'name_ar', 'name_en', 'employee_no']),
        ];
    }

    protected function buildTree($units, $parentId = null, int $depth = 0): array
    {
        $rows = [];
        foreach ($units->where('parent_id', $parentId) as $unit) {
            $rows[] = ['unit' => $unit, 'depth' => $depth];
            $rows = array_merge($rows, $this->buildTree($units, $unit->id, $depth + 1));
        }

        return $rows;
    }

    protected function chartNodes($units, $parentId = null): array
    {
        return $units->where('parent_id', $parentId)->values()->map(fn (OrgUnit $u) => [
            'id' => $u->id,
            'name' => $u->displayName(),
            'type' => __('org_type.'.$u->type),
            'code' => $u->code,
            'manager' => $u->manager?->displayName(),
            'employees' => $u->employees_count,
            'positions' => $u->positions->map(fn ($p) => $p->displayName())->values()->all(),
            'url' => route('tenant.org-units.show', ['orgUnit' => $u]),
            'children' => $this->chartNodes($units, $u->id),
        ])->all();
    }
}
