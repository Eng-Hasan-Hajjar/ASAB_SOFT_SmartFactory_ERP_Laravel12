<x-layouts.app :title="$unit->displayName()">
    <x-breadcrumbs :items="array_merge([[__('Departments & units'), route('tenant.org-units.index')]], array_map(fn ($a) => [$a->displayName(), route('tenant.org-units.show', ['orgUnit' => $a])], $ancestors), [[$unit->displayName(), null]])" />
    <x-page-header :title="$unit->displayName()" :subtitle="__('org_type.'.$unit->type).($unit->code ? ' · '.$unit->code : '')">
        <x-slot:actions>
            @can('update', $unit)
                <a href="{{ route('tenant.org-units.edit', ['orgUnit' => $unit]) }}" class="btn btn-secondary"><x-icon name="pencil" class="size-4" /> {{ __('Edit') }}</a>
                <x-confirm :action="route('tenant.org-units.toggle', ['orgUnit' => $unit])" method="PATCH" variant="primary" :label="$unit->is_active ? __('Deactivate') : __('Activate')" icon="pause" button-class="btn btn-secondary" />
            @endcan
            @can('delete', $unit)
                <x-confirm :action="route('tenant.org-units.destroy', ['orgUnit' => $unit])" method="DELETE" :label="__('Archive')" icon="archive" :message="__('The unit will be hidden from active lists. It can be restored later.')" />
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card p-5">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">{{ __('Manager') }}</dt><dd class="font-medium">{{ $unit->manager?->displayName() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Parent unit') }}</dt><dd class="font-medium">{{ $unit->parent?->displayName() ?? __('— Top level —') }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Status') }}</dt><dd><x-badge :color="$unit->is_active ? 'green' : 'slate'">{{ $unit->is_active ? __('Active') : __('Inactive') }}</x-badge></dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">{{ __('Description & responsibilities') }}</dt><dd class="whitespace-pre-line">{{ $unit->description ?: '—' }}</dd></div>
                </dl>
            </section>
            <section class="card">
                <div class="flex items-center justify-between border-b border-slate-200 p-4 dark:border-slate-800">
                    <h2 class="font-semibold">{{ __('Sub-units') }}</h2>
                    @can('create', App\Models\OrgUnit::class)<a href="{{ route('tenant.org-units.create', ['parent' => $unit->id]) }}" class="btn btn-ghost px-2 py-1"><x-icon name="plus" class="size-4" /> {{ __('Add sub-unit') }}</a>@endcan
                </div>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($unit->children as $child)
                        <li class="flex justify-between p-4"><a href="{{ route('tenant.org-units.show', ['orgUnit' => $child]) }}" class="font-medium hover:text-brand-700">{{ $child->displayName() }}</a><span class="text-slate-500">{{ __('org_type.'.$child->type) }} · {{ $child->employees_count }} {{ __('Employees') }}</span></li>
                    @empty
                        <li><x-empty icon="building" :message="__('No sub-units.')" /></li>
                    @endforelse
                </ul>
            </section>
            <section class="card">
                <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Positions') }}</h2>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($unit->positions as $p)
                        <li class="flex justify-between p-4"><a href="{{ route('tenant.positions.show', ['position' => $p]) }}" class="font-medium hover:text-brand-700">{{ $p->displayName() }}</a><span class="text-slate-500">{{ $p->jobTitle?->displayName() }}</span></li>
                    @empty
                        <li><x-empty icon="briefcase" :message="__('No positions defined.')" /></li>
                    @endforelse
                </ul>
            </section>
            @can('employees.view')
            <section class="card">
                <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Employees') }}</h2>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($employees as $e)
                        <li class="flex justify-between p-4"><a href="{{ route('tenant.employees.show', ['employee' => $e]) }}" class="font-medium hover:text-brand-700">{{ $e->displayName() }}</a><span class="text-slate-500">{{ $e->position?->displayName() }}</span></li>
                    @empty
                        <li><x-empty icon="users" :message="__('No employees in this unit.')" /></li>
                    @endforelse
                </ul>
            </section>
            @endcan
        </div>
        <x-history :entries="$history" />
    </div>
</x-layouts.app>
