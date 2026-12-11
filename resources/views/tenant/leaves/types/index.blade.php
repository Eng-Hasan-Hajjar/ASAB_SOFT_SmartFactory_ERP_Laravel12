<x-layouts.app :title="__('Leave types')">
    <x-breadcrumbs :items="[[__('Leave types'), null]]" />
    <x-page-header :title="__('Leave types')" :subtitle="__('Rules applied by this factory to each kind of leave.')">
        <x-slot:actions>@can('create', App\Models\LeaveType::class)<a href="{{ route('tenant.leave-types.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New leave type') }}</a>@endcan</x-slot:actions>
    </x-page-header>
    <x-list-filters />
    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Name') }}</th><th>{{ __('Annual days') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Uses balance') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($types as $t)
                    <tr><td><span class="me-2 inline-block size-3 rounded-full" style="background: {{ $t->color ?? '#0e7490' }}"></span>{{ $t->displayName() }} <code class="text-xs text-slate-400" dir="ltr">{{ $t->code }}</code></td>
                        <td class="tabular-nums">{{ (float) $t->annual_days }}</td><td>{{ $t->is_paid ? __('Yes') : __('No') }}</td><td>{{ $t->requires_balance ? __('Yes') : __('No') }}</td>
                        <td>@if($t->trashed())<x-badge>{{ __('Archived') }}</x-badge>@else<x-badge :color="$t->is_active ? 'green' : 'slate'">{{ $t->is_active ? __('Active') : __('Inactive') }}</x-badge>@endif</td>
                        <td><div class="flex justify-end gap-1">
                            @if ($t->trashed())
                                @can('restore', $t)<x-confirm :action="route('tenant.leave-types.restore', ['leaveType' => $t->id])" method="PATCH" variant="primary" :label="__('Restore')" button-class="btn btn-ghost px-2 py-1" />@endcan
                            @else
                                @can('update', $t)
                                    <a href="{{ route('tenant.leave-types.edit', ['leaveType' => $t]) }}" class="btn btn-ghost px-2 py-1">{{ __('Edit') }}</a>
                                    <x-confirm :action="route('tenant.leave-types.toggle', ['leaveType' => $t])" method="PATCH" variant="primary" :label="$t->is_active ? __('Deactivate') : __('Activate')" button-class="btn btn-ghost px-2 py-1" />
                                    <x-confirm :action="route('tenant.leave-types.destroy', ['leaveType' => $t])" method="DELETE" :label="__('Archive')" button-class="btn btn-ghost px-2 py-1 text-rose-600" />
                                @endcan
                            @endif
                        </div></td></tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="sun" :message="__('No leave types yet.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</x-layouts.app>
