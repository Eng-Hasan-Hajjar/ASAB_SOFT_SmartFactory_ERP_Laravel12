<x-layouts.app :title="__('Correct attendance')">
    <x-breadcrumbs :items="[[__('Attendance'), route('tenant.attendance.index', ['date' => $record->work_date->toDateString()])], [__('Correct attendance'), null]]" />
    <x-page-header :title="__('Correct attendance')" :subtitle="$record->employee->displayName().' · '.$record->work_date->format('Y-m-d')" />
    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('tenant.attendance.correct.store', ['attendanceRecord' => $record]) }}" class="card space-y-4 p-6" novalidate>
            @csrf @method('PUT')
            <x-input name="check_in_at" type="datetime-local" :label="__('Check-in')" :value="$record->check_in_at?->setTimezone($tz)->format('Y-m-d\TH:i')" />
            <x-input name="check_out_at" type="datetime-local" :label="__('Check-out')" :value="$record->check_out_at?->setTimezone($tz)->format('Y-m-d\TH:i')" />
            <x-input name="notes" :label="__('Notes')" :value="$record->notes" />
            <x-textarea name="reason" :label="__('Reason for correction')" rows="3" required :hint="__('Mandatory. Stored permanently with the before/after values.')" />
            <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save correction') }}</button><a href="{{ url()->previous() }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
        </form>
        <section class="card">
            <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Correction history') }}</h2>
            <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                @forelse ($record->corrections as $c)
                    <li class="p-4">
                        <div class="flex justify-between"><span class="font-medium">{{ $c->corrector?->name }}</span><span class="text-xs text-slate-400">{{ $c->created_at->format('Y-m-d H:i') }}</span></div>
                        <p class="mt-1">{{ $c->reason }}</p>
                        <p class="mt-1 text-xs text-slate-500" dir="ltr">{{ $c->old_values['status'] ?? '' }} ({{ $c->old_values['worked_minutes'] ?? 0 }}m) → {{ $c->new_values['status'] ?? '' }} ({{ $c->new_values['worked_minutes'] ?? 0 }}m)</p>
                    </li>
                @empty
                    <li><x-empty icon="clipboard" :message="__('No corrections yet.')" /></li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.app>
