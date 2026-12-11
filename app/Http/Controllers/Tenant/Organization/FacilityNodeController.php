<?php

namespace App\Http\Controllers\Tenant\Organization;

use App\Http\Controllers\Concerns\ManagesLifecycle;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\FacilityNode;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Branches, sites, buildings, halls, production lines, work centers, stations. */
class FacilityNodeController extends Controller
{
    use ManagesLifecycle;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', FacilityNode::class);

        $filtered = $request->filled('q') || $request->filled('state') || $request->filled('type');
        $query = FacilityNode::query()->with('responsible')->withCount('children')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')));
        $this->applyListFilters($query, $request, ['name_ar', 'name_en', 'code']);
        $nodes = $query->orderBy('sort_order')->orderBy('id')->get();

        return view('tenant.org.facilities.index', [
            'nodes' => $nodes,
            'tree' => $filtered ? null : $this->tree($nodes),
            'filtered' => $filtered,
            'counts' => FacilityNode::query()->selectRaw('type, count(*) as c')->groupBy('type')->pluck('c', 'type'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', FacilityNode::class);
        $parent = $request->integer('parent') ? FacilityNode::query()->find($request->integer('parent')) : null;
        $nextType = $parent ? (FacilityNode::TYPES[FacilityNode::typeRank($parent->type) + 1] ?? 'station') : 'branch';

        return view('tenant.org.facilities.form', ['node' => new FacilityNode(['parent_id' => $parent?->id, 'type' => $nextType]), ...$this->options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', FacilityNode::class);
        $node = FacilityNode::create($this->validated($request));

        return redirect()->route('tenant.facilities.show', ['facility' => $node])->with('status', __('Saved.'));
    }

    public function show(FacilityNode $facility): View
    {
        Gate::authorize('view', $facility);
        $facility->load(['parent', 'responsible', 'children.responsible', 'documents']);

        return view('tenant.org.facilities.show', [
            'node' => $facility,
            'ancestors' => $facility->ancestors(),
            'employees' => $facility->employees()->orderBy('name_ar')->limit(100)->get(),
            'history' => $this->history($facility),
        ]);
    }

    public function edit(FacilityNode $facility): View
    {
        Gate::authorize('update', $facility);

        return view('tenant.org.facilities.form', ['node' => $facility, ...$this->options($facility)]);
    }

    public function update(Request $request, FacilityNode $facility): RedirectResponse
    {
        Gate::authorize('update', $facility);
        $facility->update($this->validated($request, $facility));

        return redirect()->route('tenant.facilities.show', ['facility' => $facility])->with('status', __('Saved.'));
    }

    public function toggle(FacilityNode $facility): RedirectResponse
    {
        return $this->toggleActive($facility);
    }

    public function destroy(FacilityNode $facility): RedirectResponse
    {
        $blocked = $facility->children()->exists() ? __('This item still contains other items. Move or archive them first.') : null;

        return $this->archive($facility, 'tenant.facilities.index', $blocked);
    }

    public function restore(FacilityNode $facility): RedirectResponse
    {
        if ($facility->parent_id && ! FacilityNode::query()->whereKey($facility->parent_id)->exists()) {
            $facility->parent_id = null;
            $facility->saveQuietly();
        }

        return $this->restoreArchived($facility);
    }

    protected function validated(Request $request, ?FacilityNode $node = null): array
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', TenantRule::exists('facility_nodes')],
            'type' => ['required', Rule::in(FacilityNode::TYPES)],
            'code' => ['nullable', 'string', 'max:30', TenantRule::unique('facility_nodes', 'code', $node?->id)],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:300'],
            'responsible_employee_id' => ['nullable', 'integer', TenantRule::exists('employees')],
            'responsibilities' => ['nullable', 'string', 'max:3000'],
            'capacity' => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
            'capacity_unit' => ['nullable', 'string', 'max:30'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        // The hierarchy must go from broad to narrow (e.g. a hall cannot contain a site).
        if (! empty($data['parent_id'])) {
            $parent = FacilityNode::query()->findOrFail($data['parent_id']);
            if (FacilityNode::typeRank($data['type']) <= FacilityNode::typeRank($parent->type)) {
                throw ValidationException::withMessages(['type' => __('A :child cannot be placed under a :parent.', [
                    'child' => __('facility_type.'.$data['type']), 'parent' => __('facility_type.'.$parent->type),
                ])]);
            }
        }

        return $data + ['is_active' => $request->boolean('is_active', true), 'sort_order' => $request->integer('sort_order')];
    }

    protected function options(?FacilityNode $node = null): array
    {
        $exclude = $node?->exists ? array_merge([$node->id], $node->descendantIds()) : [];

        return [
            'parents' => FacilityNode::query()->whereNotIn('id', $exclude)->where('type', '!=', 'station')->orderBy('name_ar')->get(),
            'employees' => Employee::query()->where('status', '!=', 'terminated')->orderBy('name_ar')->get(['id', 'name_ar', 'name_en', 'employee_no']),
        ];
    }

    protected function tree($nodes, $parentId = null, int $depth = 0): array
    {
        $rows = [];
        foreach ($nodes->where('parent_id', $parentId) as $node) {
            $rows[] = ['node' => $node, 'depth' => $depth];
            $rows = array_merge($rows, $this->tree($nodes, $node->id, $depth + 1));
        }

        return $rows;
    }
}
