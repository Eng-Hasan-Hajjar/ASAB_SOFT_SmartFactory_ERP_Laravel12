<x-layouts.app :title="__('Attendance')">
    <x-breadcrumbs :items="[[__('Attendance'), null]]" />
    <x-page-header :title="__('Attendance')" :subtitle="__('Daily log for :date (times in :tz).', ['date' => $date->format('Y-m-d'), 'tz' => $tz])">
        <x-slot:actions>
            <a href="{{ route('tenant.attendance.report') }}" class="btn btn-secondary"><x-icon name="chart" class="size-4" /> {{ __('Monthly report') }}</a>
            @can('create', App\Models\AttendanceRecord::class)
                <x-confirm :action="route('tenant.attendance.mark-absences')" variant="primary" :label="__('Mark absences')" icon="clipboard" button-class="btn btn-secondary"
                           :message="__('Employees scheduled on this day without a record will be marked absent (or on leave). Existing records are not changed.')" :fields="['date' => $date->toDateString()]" />
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach (App\Models\AttendanceRecord::STATUSES as $s)
            <div class="card p-3 text-center"><div class="text-xl font-bold tabular-nums">{{ $summary[$s] ?? 0 }}</div><div class="text-xs text-slate-500">{{ __('att_status.'.$s) }}</div></div>
        @endforeach
    </div>

    <p class="mb-4 flex items-center gap-2 rounded-lg bg-slate-100 p-3 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300"><x-icon name="info" class="size-4" /> {{ __('Biometric device integration is not connected. Records come from manual entry, self check-in or future imports.') }}</p>

    <form method="GET" class="card mb-4 flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
        <x-input name="date" type="date" :label="__('Date')" :value="$date->format('Y-m-d')" />
        <x-select name="status" :label="__('Status')" :value="request('status')" :placeholder="__('All')" :options="collect(App\Models\AttendanceRecord::STATUSES)->mapWithKeys(fn ($s) => [$s => __('att_status.'.$s)])->all()" />
        <x-select name="org_unit_id" :label="__('Unit')" :value="request('org_unit_id')" :placeholder="__('All')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
        <button class="btn btn-secondary">{{ __('Filter') }}</button>
    </form>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card overflow-hidden xl:col-span-2"><div class="overflow-x-auto">
            <table class="table-base">
                <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Employee') }}</th><th>{{ __('Shift') }}</th><th>{{ __('In') }}</th><th>{{ __('Out') }}</th><th>{{ __('Worked') }}</th><th>{{ __('Late') }}</th><th>{{ __('Overtime') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($records as $r)
                        <tr data-test="attendance-row">
                            <td>{{ $r->employee?->displayName() }}<div class="text-xs text-slate-400">{{ $r->employee?->orgUnit?->displayName() }}</div></td>
                            <td class="text-xs">{{ $r->shift?->code ?? '—' }}</td>
                            <td dir="ltr" class="text-xs">{{ $r->check_in_at?->setTimezone($tz)->format('H:i') ?? '—' }}</td>
                            <td dir="ltr" class="text-xs">{{ $r->check_out_at?->setTimezone($tz)->format('m-d H:i') ?? '—' }}</td>
                            <td class="tabular-nums">{{ intdiv($r->worked_minutes, 60) }}:{{ str_pad($r->worked_minutes % 60, 2, '0', STR_PAD_LEFT) }}</td>
                            <td class="tabular-nums">{{ $r->late_minutes ?: '—' }}</td>
                            <td class="tabular-nums">{{ $r->overtime_minutes ?: '—' }}</td>
                            <td><x-status-badge :status="$r->status" group="att_status" /> <span class="text-[10px] text-slate-400">{{ __('att_source.'.$r->source) }}</span></td>
                            <td>@can('correct', $r)<a href="{{ route('tenant.attendance.correct', ['attendanceRecord' => $r]) }}" class="btn btn-ghost px-2 py-1 text-xs">{{ __('Correct') }}</a>@endcan</td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><x-empty icon="clock" :message="__('No attendance records for this day.')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $records->links() }}</div>@endif
        </div>

        @can('create', App\Models\AttendanceRecord::class)
            <form method="POST" action="{{ route('tenant.attendance.store') }}" class="card space-y-3 p-5" novalidate>
                @csrf
                <h2 class="font-semibold">{{ __('Manual entry') }}</h2>
                <x-select name="employee_id" :label="__('Employee')" :placeholder="__('Select…')" :options="$employees->mapWithKeys(fn ($e) => [$e->id => $e->employee_no.' · '.$e->displayName()])->all()" />
                <x-input name="work_date" type="date" :label="__('Work date')" :value="$date->format('Y-m-d')" />
                <x-input name="check_in_at" type="datetime-local" :label="__('Check-in')" />
                <x-input name="check_out_at" type="datetime-local" :label="__('Check-out')" :hint="__('For night shifts the check-out can be on the next day.')" />
                <x-input name="notes" :label="__('Notes')" />
                <button class="btn btn-primary w-full">{{ __('Save') }}</button>
            </form>
        @endcan
    </div>
</x-layouts.app>
