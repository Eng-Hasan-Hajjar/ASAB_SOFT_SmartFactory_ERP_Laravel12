<x-layouts.app :title="__('Positions')">
    <x-breadcrumbs :items="[[__('Positions'), null]]" />
    <x-page-header :title="__('Positions')" :subtitle="__('Positions, their unit and supervisory (reports-to) line.')">
        <x-slot:actions>@can('create', App\Models\Position::class)<a href="{{ route('tenant.positions.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New position') }}</a>@endcan</x-slot:actions>
    </x-page-header>
    <x-list-filters>
        <x-select name="org_unit_id" :label="__('Unit')" :value="request('org_unit_id')" :placeholder="__('All')" class="sm:w-52" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
    </x-list-filters>
    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Position') }}</th><th>{{ __('Unit') }}</th><th>{{ __('Reports to') }}</th><th>{{ __('Occupied') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($positions as $p)
                    <tr data-test="position-row">
                        <td><a href="{{ $p->trashed() ? '#' : route('tenant.positions.show', ['position' => $p]) }}" class="font-medium hover:text-brand-700">{{ $p->displayName() }}</a> @if($p->code)<code class="text-xs text-slate-400" dir="ltr">{{ $p->code }}</code>@endif</td>
                        <td>{{ $p->orgUnit?->displayName() ?? '—' }}</td>
                        <td>{{ $p->reportsTo?->displayName() ?? '—' }}</td>
                        <td class="tabular-nums">{{ $p->employees_count }} / {{ $p->headcount }}</td>
                        <td>@if($p->trashed())<x-badge>{{ __('Archived') }}</x-badge>@else<x-badge :color="$p->is_active ? 'green' : 'slate'">{{ $p->is_active ? __('Active') : __('Inactive') }}</x-badge>@endif</td>
                        <td><div class="flex justify-end gap-1">
                            @if ($p->trashed())
                                @can('restore', $p)<x-confirm :action="route('tenant.positions.restore', ['position' => $p->id])" method="PATCH" variant="primary" :label="__('Restore')" button-class="btn btn-ghost px-2 py-1" />@endcan
                            @else
                                @can('update', $p)<a href="{{ route('tenant.positions.edit', ['position' => $p]) }}" class="btn btn-ghost p-2"><x-icon name="pencil" class="size-4" /><span class="sr-only">{{ __('Edit') }}</span></a>@endcan
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="briefcase" :message="__('No positions defined.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($positions->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $positions->links() }}</div>@endif
    </div>
</x-layouts.app>
