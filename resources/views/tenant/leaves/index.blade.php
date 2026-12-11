<x-layouts.app :title="__('Leave requests')">
    <x-breadcrumbs :items="[[__('Leave requests'), null]]" />
    <x-page-header :title="__('Leave requests')" :subtitle="Gate::allows('leaves.view') ? __('All leave requests of this factory.') : __('Your requests and those of the staff you manage.')">
        <x-slot:actions>
            <a href="{{ route('tenant.leaves.calendar') }}" class="btn btn-secondary"><x-icon name="calendar" class="size-4" /> {{ __('Leave calendar') }}</a>
            @if (Gate::allows('create', App\Models\LeaveRequest::class) && ($me || Gate::allows('leaves.manage')))
                <a href="{{ route('tenant.leaves.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('Request leave') }}</a>
            @endif
        </x-slot:actions>
    </x-page-header>
    <form method="GET" class="card mb-4 flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
        <x-select name="status" :label="__('Status')" :value="request('status')" :placeholder="__('All')" :options="collect(['pending', 'approved', 'rejected', 'cancelled'])->mapWithKeys(fn ($s) => [$s => __('leave_status.'.$s)])->all()" />
        <x-select name="leave_type_id" :label="__('Leave type')" :value="request('leave_type_id')" :placeholder="__('All')" :options="$types->mapWithKeys(fn ($t) => [$t->id => $t->displayName()])->all()" />
        <x-select name="period" :label="__('Period')" :value="request('period')" :placeholder="__('All')" :options="['current' => __('Current'), 'upcoming' => __('Upcoming')]" />
        <button class="btn btn-secondary">{{ __('Filter') }}</button>
    </form>
    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Employee') }}</th><th>{{ __('Leave type') }}</th><th>{{ __('Period') }}</th><th>{{ __('Days') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($requests as $l)
                    <tr data-test="leave-row">
                        <td>{{ $l->employee?->displayName() }}<div class="text-xs text-slate-400">{{ $l->employee?->orgUnit?->displayName() }}</div></td>
                        <td>{{ $l->leaveType->displayName() }}</td>
                        <td class="text-xs" dir="ltr">{{ $l->start_date->format('Y-m-d') }} → {{ $l->end_date->format('Y-m-d') }}</td>
                        <td class="tabular-nums">{{ (float) $l->days }}</td>
                        <td><x-status-badge :status="$l->status" group="leave_status" /></td>
                        <td><a href="{{ route('tenant.leaves.show', ['leaveRequest' => $l]) }}" class="btn btn-ghost px-2 py-1">{{ Gate::allows('decide', $l) ? __('Review') : __('View') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="sun" :message="__('No leave requests found.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($requests->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $requests->links() }}</div>@endif
    </div>
</x-layouts.app>
