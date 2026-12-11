<x-layouts.app :title="__('My workspace')">
    <x-breadcrumbs :items="[[__('My workspace'), null]]" />
    <x-page-header :title="__('My workspace')" :subtitle="$employee ? $employee->displayName().' · '.($employee->position?->displayName() ?? '') : __('Your account is not linked to an employee record.')" />

    @if (! $employee)
        <div class="card p-6 text-sm text-slate-600 dark:text-slate-300">{{ __('Ask HR to link your login to your employee file to use attendance and leave self-service.') }}</div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            @if ($currentTenant->hasModule('attendance') && Gate::allows('attendance.self'))
                <section class="card p-5" data-test="clock-card">
                    <h2 class="mb-2 font-semibold">{{ __('Attendance today') }}</h2>
                    <p class="text-sm text-slate-500">{{ __('Shift') }}: {{ $employee->shift?->displayName() ?? '—' }}</p>
                    <p class="mt-2 text-sm">{{ __('In') }}: <strong dir="ltr">{{ $today?->check_in_at?->setTimezone($tz)->format('H:i') ?? '—' }}</strong> · {{ __('Out') }}: <strong dir="ltr">{{ $today?->check_out_at?->setTimezone($tz)->format('H:i') ?? '—' }}</strong></p>
                    @if (! $today?->check_out_at)
                        <form method="POST" action="{{ route('tenant.me.clock') }}" class="mt-4">@csrf
                            <button class="btn btn-primary w-full"><x-icon name="clock" class="size-4" /> {{ $today?->check_in_at ? __('Check out now') : __('Check in now') }}</button>
                        </form>
                    @endif
                    @error('clock')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                    <ul class="mt-4 space-y-1 text-xs text-slate-500">
                        @foreach ($recent as $r)<li class="flex justify-between"><span>{{ $r->work_date->format('Y-m-d') }}</span><x-status-badge :status="$r->status" group="att_status" /></li>@endforeach
                    </ul>
                </section>
            @endif
            @if ($currentTenant->hasModule('leaves'))
                <section class="card p-5 lg:col-span-2">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-semibold">{{ __('My leaves') }}</h2>
                        @can('leaves.request')<a href="{{ route('tenant.leaves.create') }}" class="btn btn-primary px-3 py-1.5"><x-icon name="plus" class="size-4" /> {{ __('Request leave') }}</a>@endcan
                    </div>
                    <div class="mb-3 flex flex-wrap gap-2">@foreach ($balances as $b)<x-badge color="brand">{{ $b->leaveType->displayName() }}: {{ $b->remaining() }}</x-badge>@endforeach</div>
                    <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        @forelse ($leaves as $l)
                            <li class="flex items-center justify-between py-2"><a class="hover:text-brand-700" href="{{ route('tenant.leaves.show', ['leaveRequest' => $l]) }}">{{ $l->leaveType->displayName() }} · {{ $l->start_date->format('Y-m-d') }} → {{ $l->end_date->format('Y-m-d') }}</a><x-status-badge :status="$l->status" group="leave_status" /></li>
                        @empty
                            <li class="py-2 text-slate-500">{{ __('No leave requests.') }}</li>
                        @endforelse
                    </ul>
                </section>
            @endif
        </div>
    @endif

    @if ($tasks->isNotEmpty())
        <section class="card mt-6">
            <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('My open correspondence') }}</h2>
            <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                @foreach ($tasks as $c)
                    <li class="flex items-center justify-between p-4"><a href="{{ route('tenant.correspondence.show', ['correspondence' => $c]) }}" class="hover:text-brand-700"><span class="font-mono text-xs" dir="ltr">{{ $c->reference_no }}</span> {{ $c->title }}</a><x-status-badge :status="$c->status" group="corr_status" /></li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
