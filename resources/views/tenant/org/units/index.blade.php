<x-layouts.app :title="__('Departments & units')">
    <x-breadcrumbs :items="[[__('Departments & units'), null]]" />
    <x-page-header :title="__('Departments & units')" :subtitle="__('Multi-level administrative structure of this factory.')">
        <x-slot:actions>
            <a href="{{ route('tenant.org-units.chart') }}" class="btn btn-secondary"><x-icon name="chart" class="size-4" /> {{ __('Organizational chart') }}</a>
            @can('create', App\Models\OrgUnit::class)
                <a href="{{ route('tenant.org-units.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New unit') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-list-filters>
        <x-select name="type" :label="__('Type')" :value="request('type')" :placeholder="__('All')" class="sm:w-44"
                  :options="collect(App\Models\OrgUnit::TYPES)->mapWithKeys(fn ($t) => [$t => __('org_type.'.$t)])->all()" />
    </x-list-filters>

    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Manager') }}</th><th>{{ __('Employees') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @php $rows = $tree ?? $units->map(fn ($u) => ['unit' => $u, 'depth' => 0])->all(); @endphp
                @forelse ($rows as $row)
                    @php $u = $row['unit']; @endphp
                    <tr data-test="unit-row" @class(['opacity-60' => $u->trashed() || ! $u->is_active])>
                        <td>
                            <div class="flex items-center gap-2" style="padding-inline-start: {{ $row['depth'] * 1.25 }}rem">
                                @if ($row['depth'] > 0)<span class="text-slate-300" aria-hidden="true">└</span>@endif
                                <a href="{{ $u->trashed() ? '#' : route('tenant.org-units.show', ['orgUnit' => $u]) }}" class="font-medium hover:text-brand-700">{{ $u->displayName() }}</a>
                                @if ($u->code)<code class="text-xs text-slate-400" dir="ltr">{{ $u->code }}</code>@endif
                            </div>
                        </td>
                        <td>{{ __('org_type.'.$u->type) }}</td>
                        <td>{{ $u->manager?->displayName() ?? '—' }}</td>
                        <td class="tabular-nums">{{ $u->employees_count }}</td>
                        <td>
                            @if ($u->trashed()) <x-badge>{{ __('Archived') }}</x-badge>
                            @else <x-badge :color="$u->is_active ? 'green' : 'slate'">{{ $u->is_active ? __('Active') : __('Inactive') }}</x-badge> @endif
                        </td>
                        <td><div class="flex justify-end gap-1">
                            @if ($u->trashed())
                                @can('restore', $u)
                                    <x-confirm :action="route('tenant.org-units.restore', ['orgUnit' => $u->id])" method="PATCH" variant="primary" :label="__('Restore')" icon="refresh" button-class="btn btn-ghost px-2 py-1" />
                                @endcan
                            @else
                                @can('create', App\Models\OrgUnit::class)
                                    <a href="{{ route('tenant.org-units.create', ['parent' => $u->id]) }}" class="btn btn-ghost p-2" title="{{ __('Add sub-unit') }}"><x-icon name="plus" class="size-4" /><span class="sr-only">{{ __('Add sub-unit') }}</span></a>
                                @endcan
                                @can('update', $u)
                                    <a href="{{ route('tenant.org-units.edit', ['orgUnit' => $u]) }}" class="btn btn-ghost p-2" title="{{ __('Edit') }}"><x-icon name="pencil" class="size-4" /><span class="sr-only">{{ __('Edit') }}</span></a>
                                @endcan
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="building" :message="__('No units yet.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</x-layouts.app>
