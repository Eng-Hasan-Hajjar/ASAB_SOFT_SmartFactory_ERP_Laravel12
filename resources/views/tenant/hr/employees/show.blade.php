@php
    $tabs = ['profile' => __('Profile')];
    if ($canContracts) $tabs['contracts'] = __('Contracts');
    if ($canSalary) $tabs['salary'] = __('Salary & allowances');
    $tabs['schedule'] = __('Shifts & attendance');
    $tabs['leaves'] = __('Leaves');
    if ($canDocuments) $tabs['documents'] = __('Documents');
    if ($history->isNotEmpty()) $tabs['history'] = __('Change history');
    $tab = array_key_exists(request('tab'), $tabs) ? request('tab') : 'profile';
@endphp
<x-layouts.app :title="$employee->displayName()">
    <x-breadcrumbs :items="[[__('Employees'), Gate::allows('employees.view') ? route('tenant.employees.index') : null], [$employee->displayName(), null]]" />

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            @if ($employee->photo_path)
                <img src="{{ route('tenant.employees.photo', ['employee' => $employee]) }}" alt="" class="size-16 rounded-2xl object-cover">
            @else
                <span class="grid size-16 place-items-center rounded-2xl bg-brand-100 text-xl font-bold text-brand-800 dark:bg-brand-950 dark:text-brand-200">{{ mb_substr($employee->displayName(), 0, 1) }}</span>
            @endif
            <div>
                <h1 class="text-2xl font-bold">{{ $employee->displayName() }}</h1>
                <p class="text-sm text-slate-500" dir="auto">{{ $employee->employee_no }} · {{ $employee->position?->displayName() ?? $employee->jobTitle?->displayName() ?? '—' }} · {{ $employee->orgUnit?->displayName() ?? '—' }}</p>
                <div class="mt-1"><x-status-badge :status="$employee->status" group="emp_status" /></div>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('update', $employee)<a href="{{ route('tenant.employees.edit', ['employee' => $employee]) }}" class="btn btn-secondary"><x-icon name="pencil" class="size-4" /> {{ __('Edit') }}</a>@endcan
            @can('delete', $employee)<x-confirm :action="route('tenant.employees.destroy', ['employee' => $employee])" method="DELETE" :label="__('Archive')" icon="archive" :message="__('The employee file is archived (not deleted) and can be restored.')" />@endcan
        </div>
    </div>

    <div x-data="{ tab: @js($tab) }">
        <div class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800" role="tablist">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'; history.replaceState(null, '', '?tab={{ $key }}')"
                        class="-mb-px border-b-2 px-4 py-2 text-sm font-medium whitespace-nowrap" :class="tab === '{{ $key }}' ? 'border-brand-600 text-brand-700 dark:text-brand-300' : 'border-transparent text-slate-500 hover:text-slate-700'">{{ $label }}</button>
            @endforeach
        </div>

        {{-- Profile --}}
        <div x-show="tab === 'profile'" role="tabpanel" class="grid gap-6 lg:grid-cols-3">
            <section class="card p-5 lg:col-span-2">
                <dl class="grid gap-4 text-sm sm:grid-cols-3">
                    @foreach ([
                        __('Hire date') => $employee->hire_date?->format('Y-m-d'), __('Employment type') => __('emp_type.'.$employee->employment_type),
                        __('Direct manager') => $employee->manager?->displayName(), __('Work location') => $employee->facility?->displayName(),
                        __('Default shift') => $employee->shift?->displayName(), __('Job title') => $employee->jobTitle?->displayName(),
                        __('Phone') => $employee->phone, __('Email') => $employee->email, __('Nationality') => $employee->nationality,
                        __('Date of birth') => $employee->birth_date?->format('Y-m-d'), __('Gender') => $employee->gender ? __(ucfirst($employee->gender)) : null, __('Address') => $employee->address,
                    ] as $k => $v)
                        <div><dt class="text-slate-500">{{ $k }}</dt><dd class="font-medium" dir="auto">{{ $v ?: '—' }}</dd></div>
                    @endforeach
                </dl>
                <div class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                    @foreach ([__('Qualifications') => $employee->qualifications, __('Skills') => $employee->skills, __('Experience') => $employee->experience, __('Notes') => $employee->notes] as $k => $v)
                        <div><div class="text-slate-500">{{ $k }}</div><p class="whitespace-pre-line">{{ $v ?: '—' }}</p></div>
                    @endforeach
                </div>
            </section>
            <div class="space-y-6">
                <section class="card p-5">
                    <h2 class="mb-3 font-semibold">{{ __('Login account') }}</h2>
                    @if ($employee->user)
                        <p class="text-sm"><x-icon name="user" class="inline size-4" /> {{ $employee->user->name }} <span class="text-slate-500" dir="ltr">{{ $employee->user->email }}</span></p>
                        @can('linkUser', $employee)
                            <x-confirm :action="route('tenant.employees.unlink-user', ['employee' => $employee])" method="DELETE" :label="__('Unlink account')" button-class="btn btn-ghost mt-3 px-2 py-1 text-rose-600" :message="__('The employee keeps their file; the account is not deleted.')" />
                        @endcan
                    @else
                        <p class="text-sm text-slate-500">{{ __('This employee has no login. That is fine for staff who do not use the system.') }}</p>
                        @can('linkUser', $employee)
                            <div x-data="{ mode: 'existing' }" class="mt-4 space-y-3">
                                <div class="flex gap-2 text-sm">
                                    <button type="button" @click="mode = 'existing'" :class="mode === 'existing' && 'font-semibold text-brand-700'">{{ __('Existing member') }}</button> ·
                                    <button type="button" @click="mode = 'new'" :class="mode === 'new' && 'font-semibold text-brand-700'">{{ __('Create account') }}</button>
                                </div>
                                <form x-show="mode === 'existing'" method="POST" action="{{ route('tenant.employees.link-user', ['employee' => $employee]) }}" class="space-y-2">
                                    @csrf
                                    <x-select name="membership_id" :label="__('Member')" :placeholder="__('Select…')" :options="$members->mapWithKeys(fn ($m) => [$m->id => $m->user->name.' ('.$m->user->email.')'])->all()" />
                                    <button class="btn btn-primary w-full">{{ __('Link account') }}</button>
                                </form>
                                <form x-show="mode === 'new'" x-cloak method="POST" action="{{ route('tenant.employees.link-user', ['employee' => $employee]) }}" class="space-y-2">
                                    @csrf
                                    <x-input name="email" type="email" :label="__('Email')" :value="$employee->email" dir="ltr" />
                                    <fieldset><legend class="form-label">{{ __('Roles') }}</legend>
                                        @foreach ($roles as $r)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="{{ $r->id }}" @checked($r->key === 'employee') class="size-4 rounded"> {{ $r->displayName() }}</label>@endforeach
                                    </fieldset>
                                    <p class="text-xs text-slate-500">{{ __('The person receives an email link to set their own password.') }}</p>
                                    <button class="btn btn-primary w-full">{{ __('Create and link') }}</button>
                                </form>
                            </div>
                        @endcan
                    @endif
                </section>
                @if ($employee->subordinates->isNotEmpty())
                    <section class="card p-5">
                        <h2 class="mb-2 font-semibold">{{ __('Direct reports') }}</h2>
                        <ul class="space-y-1 text-sm">@foreach ($employee->subordinates as $s)<li><a class="hover:text-brand-700" href="{{ route('tenant.employees.show', ['employee' => $s]) }}">{{ $s->displayName() }}</a></li>@endforeach</ul>
                    </section>
                @endif
            </div>
        </div>

        {{-- Contracts --}}
        @if ($canContracts)
        <div x-show="tab === 'contracts'" x-cloak role="tabpanel" class="card">
            <div class="flex items-center justify-between border-b border-slate-200 p-4 dark:border-slate-800">
                <h2 class="font-semibold">{{ __('Contracts') }}</h2>
                @can('manageContracts', $employee)<a href="{{ route('tenant.contracts.create', ['employee' => $employee]) }}" class="btn btn-primary px-3 py-1.5"><x-icon name="plus" class="size-4" /> {{ __('New contract') }}</a>@endcan
            </div>
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Contract no.') }}</th><th>{{ __('Type') }}</th><th>{{ __('Period') }}</th>@if($canSalary)<th>{{ __('Basic salary') }}</th>@endif<th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($contracts as $c)
                        <tr data-test="contract-row">
                            <td dir="ltr">{{ $c->contract_no }}</td><td>{{ __('contract_type.'.$c->contract_type) }}</td>
                            <td class="text-xs">{{ $c->start_date->format('Y-m-d') }} → {{ $c->end_date?->format('Y-m-d') ?? __('Open-ended') }}
                                @if ($c->isExpiringSoon())<x-badge color="amber">{{ __(':n day(s) left', ['n' => $c->daysToEnd()]) }}</x-badge>@endif</td>
                            @if($canSalary)<td class="tabular-nums" data-test="salary">{{ $c->basic_salary !== null ? number_format((float) $c->basic_salary, 2).' '.$c->currency : '—' }}</td>@endif
                            <td><x-status-badge :status="$c->status" group="contract_status" /></td>
                            <td><div class="flex justify-end gap-1">
                                @can('update', $c)
                                    <a href="{{ route('tenant.contracts.edit', ['contract' => $c]) }}" class="btn btn-ghost px-2 py-1">{{ __('Edit') }}</a>
                                    @if (! in_array($c->status, ['renewed', 'terminated']))
                                        <a href="{{ route('tenant.contracts.renew', ['contract' => $c]) }}" class="btn btn-ghost px-2 py-1">{{ __('Renew') }}</a>
                                        <x-confirm :action="route('tenant.contracts.terminate', ['contract' => $c])" method="PATCH" :label="__('Terminate')" button-class="btn btn-ghost px-2 py-1 text-rose-600">
                                            <x-input name="end_date" type="date" :label="__('Termination date')" :value="today()->format('Y-m-d')" />
                                            <x-textarea name="notes" :label="__('Reason')" rows="2" required />
                                        </x-confirm>
                                    @endif
                                @endcan
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="document" :message="__('No contracts.')" /></td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
        @endif

        {{-- Salary --}}
        @if ($canSalary)
        <div x-show="tab === 'salary'" x-cloak role="tabpanel" class="grid gap-6 lg:grid-cols-3">
            <section class="card lg:col-span-2">
                <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Allowances & deductions') }}</h2>
                <p class="px-4 pt-3 text-xs text-slate-500">{{ __('Basic reference data only — not a payroll calculation. Payroll accounting arrives with the accounting phase.') }}</p>
                <div class="overflow-x-auto"><table class="table-base">
                    <thead><tr><th>{{ __('Kind') }}</th><th>{{ __('Name') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Effective') }}</th><th></th></tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($components as $sc)
                            <tr><td><x-badge :color="$sc->kind === 'allowance' ? 'green' : 'red'">{{ __('salary_kind.'.$sc->kind) }}</x-badge></td><td>{{ $sc->name }}</td>
                                <td class="tabular-nums">{{ number_format((float) $sc->amount, 2) }} {{ $sc->currency }}</td>
                                <td class="text-xs">{{ $sc->effective_from->format('Y-m-d') }} → {{ $sc->effective_to?->format('Y-m-d') ?? '…' }}</td>
                                <td class="text-end">@can('manageSalary', $employee)<x-confirm :action="route('tenant.salary-components.destroy', ['salaryComponent' => $sc])" method="DELETE" :label="__('Remove')" button-class="btn btn-ghost px-2 py-1 text-rose-600" />@endcan</td></tr>
                        @empty
                            <tr><td colspan="5"><x-empty icon="scale" :message="__('No allowances or deductions.')" /></td></tr>
                        @endforelse
                    </tbody>
                </table></div>
            </section>
            @can('manageSalary', $employee)
                <form method="POST" action="{{ route('tenant.salary-components.store', ['employee' => $employee]) }}" class="card space-y-3 p-5">
                    @csrf
                    <h2 class="font-semibold">{{ __('Add allowance / deduction') }}</h2>
                    <x-select name="kind" :label="__('Kind')" :options="collect(App\Models\SalaryComponent::KINDS)->mapWithKeys(fn ($k) => [$k => __('salary_kind.'.$k)])->all()" />
                    <x-input name="name" :label="__('Name')" required />
                    <div class="grid grid-cols-2 gap-2">
                        <x-input name="amount" type="number" step="0.01" min="0" :label="__('Amount')" required />
                        <x-select name="currency" :label="__('Currency')" :options="collect(config('erp.currencies'))->mapWithKeys(fn ($c) => [$c => $c])->all()" />
                    </div>
                    <x-input name="effective_from" type="date" :label="__('Effective from')" :value="today()->format('Y-m-d')" />
                    <x-input name="effective_to" type="date" :label="__('Effective to')" />
                    <x-checkbox name="is_recurring" :label="__('Recurring monthly')" :checked="true" />
                    <button class="btn btn-primary w-full">{{ __('Save') }}</button>
                </form>
            @endcan
        </div>
        @endif

        {{-- Schedule & attendance --}}
        <div x-show="tab === 'schedule'" x-cloak role="tabpanel" class="grid gap-6 lg:grid-cols-2">
            <section class="card">
                <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Shift assignments') }}</h2>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($assignments as $a)
                        <li class="flex items-center justify-between p-4"><span>{{ $a->shift->displayName() }} <span class="text-xs text-slate-500">{{ $a->start_date->format('Y-m-d') }} → {{ $a->end_date?->format('Y-m-d') ?? '…' }}</span></span>
                            @can('shifts.manage')<x-confirm :action="route('tenant.shift-assignments.destroy', ['shiftAssignment' => $a])" method="DELETE" :label="__('Remove')" button-class="btn btn-ghost px-2 py-1 text-rose-600" />@endcan</li>
                    @empty
                        <li class="p-4 text-sm text-slate-500">{{ __('Default shift') }}: {{ $employee->shift?->displayName() ?? '—' }}</li>
                    @endforelse
                </ul>
                @if (Gate::allows('shifts.manage') && $currentTenant->hasModule('attendance'))
                    <form method="POST" action="{{ route('tenant.shift-assignments.store') }}" class="grid gap-2 border-t border-slate-200 p-4 sm:grid-cols-4 sm:items-end dark:border-slate-800">
                        @csrf <input type="hidden" name="employee_ids[]" value="{{ $employee->id }}">
                        <x-select name="shift_id" :label="__('Shift')" :options="$shifts->mapWithKeys(fn ($s) => [$s->id => $s->displayName()])->all()" />
                        <x-input name="start_date" type="date" :label="__('From')" :value="today()->format('Y-m-d')" />
                        <x-input name="end_date" type="date" :label="__('To')" />
                        <button class="btn btn-primary">{{ __('Assign') }}</button>
                    </form>
                @endif
            </section>
            <section class="card">
                <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Recent attendance') }}</h2>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($attendance as $r)
                        <li class="flex items-center justify-between p-4"><span>{{ $r->work_date->format('Y-m-d') }}</span><span class="text-xs text-slate-500">{{ intdiv($r->worked_minutes, 60) }}:{{ str_pad($r->worked_minutes % 60, 2, '0', STR_PAD_LEFT) }}</span><x-status-badge :status="$r->status" group="att_status" /></li>
                    @empty
                        <li><x-empty icon="clock" :message="__('No attendance records yet.')" /></li>
                    @endforelse
                </ul>
            </section>
        </div>

        {{-- Leaves --}}
        <div x-show="tab === 'leaves'" x-cloak role="tabpanel" class="grid gap-6 lg:grid-cols-3">
            <section class="card p-5">
                <h2 class="mb-3 font-semibold">{{ __('Balances :year', ['year' => today()->year]) }}</h2>
                <ul class="space-y-2 text-sm">
                    @forelse ($balances as $b)
                        <li class="flex justify-between"><span>{{ $b->leaveType->displayName() }}</span><span class="tabular-nums font-semibold">{{ $b->remaining() }} / {{ (float) $b->entitled_days + (float) $b->carried_days }}</span></li>
                    @empty
                        <li class="text-slate-500">—</li>
                    @endforelse
                </ul>
            </section>
            <section class="card lg:col-span-2">
                <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Leave requests') }}</h2>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($leaves as $l)
                        <li class="flex items-center justify-between p-4">
                            <a class="hover:text-brand-700" href="{{ route('tenant.leaves.show', ['leaveRequest' => $l]) }}">{{ $l->leaveType->displayName() }} · {{ $l->start_date->format('Y-m-d') }} → {{ $l->end_date->format('Y-m-d') }} ({{ (float) $l->days }})</a>
                            <x-status-badge :status="$l->status" group="leave_status" />
                        </li>
                    @empty
                        <li><x-empty icon="sun" :message="__('No leave requests.')" /></li>
                    @endforelse
                </ul>
            </section>
        </div>

        @if ($canDocuments)
        <div x-show="tab === 'documents'" x-cloak role="tabpanel">
            <x-attachments :items="$documents" :title="__('Employee documents')" :upload-action="Gate::allows('update', $employee) ? route('tenant.employees.attach', ['employee' => $employee]) : null">
                <x-select name="category" :label="__('Category')" class="sm:w-44" :options="collect(['document', 'id_copy', 'certificate', 'cv', 'training', 'other'])->mapWithKeys(fn ($c) => [$c => __('attachment_category.'.$c)])->all()" />
            </x-attachments>
        </div>
        @endif

        @if ($history->isNotEmpty())
        <div x-show="tab === 'history'" x-cloak role="tabpanel"><x-history :entries="$history" /></div>
        @endif
    </div>
</x-layouts.app>
