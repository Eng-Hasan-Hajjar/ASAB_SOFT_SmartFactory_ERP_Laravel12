<x-layouts.app :title="__('Shift roster')">
    <x-breadcrumbs :items="[[__('Shifts'), route('tenant.shifts.index')], [__('Shift roster'), null]]" />
    <x-page-header :title="__('Shift roster')" :subtitle="__('Week of :date', ['date' => $start->format('Y-m-d')])">
        <x-slot:actions>
            <a href="{{ route('tenant.roster', ['week' => $start->copy()->subWeek()->toDateString()] + request()->only('org_unit_id')) }}" class="btn btn-secondary">‹ {{ __('Previous week') }}</a>
            <a href="{{ route('tenant.roster', ['week' => $start->copy()->addWeek()->toDateString()] + request()->only('org_unit_id')) }}" class="btn btn-secondary">{{ __('Next week') }} ›</a>
        </x-slot:actions>
    </x-page-header>

    @can('shifts.manage')
        <form method="POST" action="{{ route('tenant.shift-assignments.store') }}" class="card mb-4 grid gap-3 p-4 sm:grid-cols-5 sm:items-end">
            @csrf
            <div class="sm:col-span-2">
                <label class="form-label" for="employee_ids">{{ __('Employees') }}</label>
                <select id="employee_ids" name="employee_ids[]" multiple size="3" class="form-input">
                    @foreach ($allEmployees as $e)<option value="{{ $e->id }}">{{ $e->employee_no }} · {{ $e->displayName() }}</option>@endforeach
                </select>
                @error('employee_ids')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <x-select name="shift_id" :label="__('Shift')" :options="$shifts->mapWithKeys(fn ($s) => [$s->id => $s->displayName()])->all()" />
            <x-input name="start_date" type="date" :label="__('From')" :value="$start->format('Y-m-d')" />
            <div class="flex items-end gap-2"><x-input name="end_date" type="date" :label="__('To')" class="flex-1" /><button class="btn btn-primary">{{ __('Assign') }}</button></div>
        </form>
    @endcan

    <form method="GET" class="mb-4 flex gap-2"><input type="hidden" name="week" value="{{ $start->toDateString() }}">
        <x-select name="org_unit_id" :value="request('org_unit_id')" :placeholder="__('All units')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" /><button class="btn btn-secondary">{{ __('Filter') }}</button></form>

    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Employee') }}</th>
                @foreach ($days as $d)<th class="text-center">{{ $d->locale(app()->getLocale())->translatedFormat('D') }}<div class="text-[10px] font-normal">{{ $d->format('m-d') }}</div></th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($employees as $e)
                    <tr>
                        <td class="whitespace-nowrap">{{ $e->displayName() }}</td>
                        @foreach ($days as $d)
                            @php $cell = $grid[$e->id][$d->toDateString()]; @endphp
                            <td class="text-center text-xs">
                                @if ($cell['leave'])<x-badge color="brand">{{ __('Leave') }}</x-badge>
                                @elseif ($cell['works'])<span class="inline-block rounded px-1.5 py-0.5 text-white" style="background: {{ $cell['shift']->color ?? '#0e7490' }}" title="{{ $cell['shift']->displayName() }}">{{ $cell['shift']->code }}</span>
                                @elseif ($cell['shift'])<span class="text-slate-400">{{ __('Off') }}</span>
                                @else<span class="text-slate-300">—</span>@endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="8"><x-empty icon="users" :message="__('No employees found.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($employees->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $employees->links() }}</div>@endif
    </div>
</x-layouts.app>
