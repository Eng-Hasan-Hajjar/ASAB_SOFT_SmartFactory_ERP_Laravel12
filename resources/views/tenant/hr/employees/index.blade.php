<x-layouts.app :title="__('Employees')">
    <x-breadcrumbs :items="[[__('Employees'), null]]" />
    <x-page-header :title="__('Employees')" :subtitle="__('Staff files. Not every employee needs a login account.')">
        <x-slot:actions>@can('create', App\Models\Employee::class)<a href="{{ route('tenant.employees.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New employee') }}</a>@endcan</x-slot:actions>
    </x-page-header>
    <x-list-filters :states="false">
        <x-select name="org_unit_id" :label="__('Unit')" :value="request('org_unit_id')" :placeholder="__('All')" class="sm:w-48" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
        <x-select name="status" :label="__('Employment status')" :value="request('status')" :placeholder="__('All')" class="sm:w-40" :options="collect(App\Models\Employee::STATUSES)->mapWithKeys(fn ($s) => [$s => __('emp_status.'.$s)])->all()" />
        <x-select name="employment_type" :label="__('Employment type')" :value="request('employment_type')" :placeholder="__('All')" class="sm:w-40" :options="collect(App\Models\Employee::EMPLOYMENT_TYPES)->mapWithKeys(fn ($s) => [$s => __('emp_type.'.$s)])->all()" />
        <x-select name="state" :label="__('Archive')" :value="request('state')" :placeholder="__('Current')" class="sm:w-32" :options="['archived' => __('Archived')]" />
    </x-list-filters>
    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Employee') }}</th><th>{{ __('Unit') }}</th><th>{{ __('Position') }}</th><th>{{ __('Status') }}</th><th>{{ __('Login') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($employees as $e)
                    <tr data-test="employee-row">
                        <td>
                            @if ($e->trashed())<span class="font-medium">{{ $e->displayName() }}</span>
                            @else<a href="{{ route('tenant.employees.show', ['employee' => $e]) }}" class="font-medium hover:text-brand-700">{{ $e->displayName() }}</a>@endif
                            <div class="text-xs text-slate-400" dir="ltr">{{ $e->employee_no }}</div>
                        </td>
                        <td>{{ $e->orgUnit?->displayName() ?? '—' }}</td>
                        <td>{{ $e->position?->displayName() ?? $e->jobTitle?->displayName() ?? '—' }}</td>
                        <td>@if($e->trashed())<x-badge>{{ __('Archived') }}</x-badge>@else<x-status-badge :status="$e->status === 'on_leave' ? 'on_leave' : $e->status" group="emp_status" />@endif</td>
                        <td>@if($e->user)<x-badge color="brand"><x-icon name="user" class="size-3" /> {{ __('Linked') }}</x-badge>@else<span class="text-xs text-slate-400">—</span>@endif</td>
                        <td><div class="flex justify-end gap-1">
                            @if ($e->trashed())
                                @can('restore', $e)<x-confirm :action="route('tenant.employees.restore', ['employee' => $e->id])" method="PATCH" variant="primary" :label="__('Restore')" button-class="btn btn-ghost px-2 py-1" />@endcan
                            @else
                                @can('update', $e)<a href="{{ route('tenant.employees.edit', ['employee' => $e]) }}" class="btn btn-ghost p-2"><x-icon name="pencil" class="size-4" /><span class="sr-only">{{ __('Edit') }}</span></a>@endcan
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="users" :message="__('No employees found.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($employees->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $employees->links() }}</div>@endif
    </div>
</x-layouts.app>
