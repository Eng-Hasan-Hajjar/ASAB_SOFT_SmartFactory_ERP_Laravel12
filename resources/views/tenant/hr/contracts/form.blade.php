@php $editing = $contract->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit contract') : __('New contract')">
    <x-breadcrumbs :items="[[__('Employees'), route('tenant.employees.index')], [$employee->displayName(), route('tenant.employees.show', ['employee' => $employee, 'tab' => 'contracts'])], [$editing ? $contract->contract_no : __('New contract'), null]]" />
    <x-page-header :title="$editing ? __('Edit contract') : __('New contract')" :subtitle="$employee->displayName()" />
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ $editing ? route('tenant.contracts.update', ['contract' => $contract]) : route('tenant.contracts.store', ['employee' => $employee]) }}" class="card space-y-5 p-6 lg:col-span-2" novalidate>
            @csrf @if($editing) @method('PUT') @endif
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="contract_no" :label="__('Contract no.')" :value="$contract->contract_no" dir="ltr" :hint="$editing ? null : __('Leave empty to number automatically.')" />
                <x-select name="contract_type" :label="__('Type')" :value="$contract->contract_type" :options="collect(App\Models\EmploymentContract::TYPES)->mapWithKeys(fn ($t) => [$t => __('contract_type.'.$t)])->all()" />
                <x-select name="status" :label="__('Status')" :value="$contract->status" :options="collect(['draft', 'active', 'expired', 'terminated'])->mapWithKeys(fn ($s) => [$s => __('contract_status.'.$s)])->all()" />
                <x-input name="start_date" type="date" :label="__('Start date')" :value="$contract->start_date?->format('Y-m-d')" required />
                <x-input name="end_date" type="date" :label="__('End date')" :value="$contract->end_date?->format('Y-m-d')" />
                <x-input name="probation_end_date" type="date" :label="__('Probation ends')" :value="$contract->probation_end_date?->format('Y-m-d')" />
                <x-input name="weekly_hours" type="number" step="0.5" min="0" :label="__('Weekly working hours')" :value="$contract->weekly_hours" />
                @if ($canSalary)
                    <x-input name="basic_salary" type="number" step="0.01" min="0" :label="__('Basic salary')" :value="$contract->basic_salary" />
                    <x-select name="currency" :label="__('Currency')" :value="$contract->currency" :placeholder="__('— None —')" :options="collect(config('erp.currencies'))->mapWithKeys(fn ($c) => [$c => $c])->all()" />
                @else
                    <p class="flex items-center gap-2 text-xs text-slate-500 sm:col-span-2"><x-icon name="lock" class="size-4" /> {{ __('Salary fields require the salary management permission.') }}</p>
                @endif
            </div>
            <x-textarea name="terms" :label="__('Terms')" :value="$contract->terms" rows="5" />
            <x-textarea name="notes" :label="__('Notes')" :value="$contract->notes" rows="2" />
            <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('tenant.employees.show', ['employee' => $employee, 'tab' => 'contracts']) }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
        </form>
        @if ($editing && Gate::allows('salary.view'))
            <x-attachments :items="$contract->attachments" :title="__('Contract files')" :upload-action="route('tenant.contracts.attach', ['contract' => $contract])" />
        @endif
    </div>
</x-layouts.app>
