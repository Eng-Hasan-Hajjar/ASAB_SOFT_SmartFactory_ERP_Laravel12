<x-layouts.app :title="__('Monthly attendance report')">
    <x-breadcrumbs :items="[[__('Attendance'), route('tenant.attendance.index')], [__('Monthly attendance report'), null]]" />
    <x-page-header :title="__('Monthly attendance report')" :subtitle="$from->format('Y-m')">
        <x-slot:actions>
            <a href="{{ route('tenant.attendance.export', request()->only('month', 'org_unit_id')) }}" class="btn btn-secondary"><x-icon name="download" class="size-4" /> {{ __('Export CSV') }}</a>
            <button type="button" onclick="window.print()" class="btn btn-secondary"><x-icon name="printer" class="size-4" /> {{ __('Print') }}</button>
        </x-slot:actions>
    </x-page-header>
    <form method="GET" class="card mb-4 flex flex-col gap-3 p-4 sm:flex-row sm:items-end print:hidden">
        <x-input name="month" type="month" :label="__('Month')" :value="$from->format('Y-m')" />
        <x-select name="org_unit_id" :label="__('Unit')" :value="request('org_unit_id')" :placeholder="__('All')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
        <button class="btn btn-secondary">{{ __('Filter') }}</button>
    </form>
    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Employee') }}</th><th>{{ __('Present') }}</th><th>{{ __('Late') }}</th><th>{{ __('Absent') }}</th><th>{{ __('On leave') }}</th><th>{{ __('Worked hours') }}</th><th>{{ __('Late minutes') }}</th><th>{{ __('Overtime hours') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 tabular-nums dark:divide-slate-800">
                @forelse ($rows as $r)
                    <tr><td>{{ $r['employee']->displayName() }} <span class="text-xs text-slate-400" dir="ltr">{{ $r['employee']->employee_no }}</span></td>
                        <td>{{ $r['present'] }}</td><td>{{ $r['late'] }}</td><td>{{ $r['absent'] }}</td><td>{{ $r['on_leave'] }}</td>
                        <td>{{ round($r['worked'] / 60, 1) }}</td><td>{{ $r['late_minutes'] }}</td><td>{{ round($r['overtime'] / 60, 1) }}</td></tr>
                @empty
                    <tr><td colspan="8"><x-empty icon="chart" :message="__('No data for this period.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</x-layouts.app>
