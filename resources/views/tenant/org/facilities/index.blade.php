<x-layouts.app :title="__('Technical structure')">
    <x-breadcrumbs :items="[[__('Technical structure'), null]]" />
    <x-page-header :title="__('Technical structure')" :subtitle="__('Branches, sites, buildings, halls, production lines, work centers and stations.')">
        <x-slot:actions>@can('create', App\Models\FacilityNode::class)<a href="{{ route('tenant.facilities.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New item') }}</a>@endcan</x-slot:actions>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
        @foreach (App\Models\FacilityNode::TYPES as $t)
            <a href="{{ route('tenant.facilities.index', ['type' => $t]) }}" class="card p-3 text-center hover:border-brand-400">
                <div class="text-xl font-bold tabular-nums">{{ $counts[$t] ?? 0 }}</div>
                <div class="text-xs text-slate-500">{{ __('facility_type.'.$t) }}</div>
            </a>
        @endforeach
    </div>

    <x-list-filters>
        <x-select name="type" :label="__('Type')" :value="request('type')" :placeholder="__('All')" class="sm:w-44" :options="collect(App\Models\FacilityNode::TYPES)->mapWithKeys(fn ($t) => [$t => __('facility_type.'.$t)])->all()" />
    </x-list-filters>

    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Responsible') }}</th><th>{{ __('Capacity') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @php $rows = $tree ?? $nodes->map(fn ($n) => ['node' => $n, 'depth' => 0])->all(); @endphp
                @forelse ($rows as $row)
                    @php $n = $row['node']; @endphp
                    <tr data-test="facility-row" @class(['opacity-60' => $n->trashed() || ! $n->is_active])>
                        <td><div class="flex items-center gap-2" style="padding-inline-start: {{ $row['depth'] * 1.25 }}rem">
                            @if ($row['depth'] > 0)<span class="text-slate-300" aria-hidden="true">└</span>@endif
                            <a href="{{ $n->trashed() ? '#' : route('tenant.facilities.show', ['facility' => $n]) }}" class="font-medium hover:text-brand-700">{{ $n->displayName() }}</a>
                            @if ($n->code)<code class="text-xs text-slate-400" dir="ltr">{{ $n->code }}</code>@endif
                        </div></td>
                        <td><x-badge>{{ __('facility_type.'.$n->type) }}</x-badge></td>
                        <td>{{ $n->responsible?->displayName() ?? '—' }}</td>
                        <td class="tabular-nums">{{ $n->capacity !== null ? rtrim(rtrim((string) $n->capacity, '0'), '.').' '.$n->capacity_unit : '—' }}</td>
                        <td>@if($n->trashed())<x-badge>{{ __('Archived') }}</x-badge>@else<x-badge :color="$n->is_active ? 'green' : 'slate'">{{ $n->is_active ? __('Active') : __('Inactive') }}</x-badge>@endif</td>
                        <td><div class="flex justify-end gap-1">
                            @if ($n->trashed())
                                @can('restore', $n)<x-confirm :action="route('tenant.facilities.restore', ['facility' => $n->id])" method="PATCH" variant="primary" :label="__('Restore')" button-class="btn btn-ghost px-2 py-1" />@endcan
                            @else
                                @if ($n->type !== 'station')
                                    @can('create', App\Models\FacilityNode::class)<a href="{{ route('tenant.facilities.create', ['parent' => $n->id]) }}" class="btn btn-ghost p-2" title="{{ __('Add child item') }}"><x-icon name="plus" class="size-4" /><span class="sr-only">{{ __('Add child item') }}</span></a>@endcan
                                @endif
                                @can('update', $n)<a href="{{ route('tenant.facilities.edit', ['facility' => $n]) }}" class="btn btn-ghost p-2"><x-icon name="pencil" class="size-4" /><span class="sr-only">{{ __('Edit') }}</span></a>@endcan
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="factory" :message="__('No technical structure defined yet.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</x-layouts.app>
