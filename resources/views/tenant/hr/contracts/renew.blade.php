<x-layouts.app :title="__('Renew contract')">
    <x-breadcrumbs :items="[[__('Employees'), route('tenant.employees.index')], [$contract->employee->displayName(), route('tenant.employees.show', ['employee' => $contract->employee, 'tab' => 'contracts'])], [__('Renew contract'), null]]" />
    <x-page-header :title="__('Renew contract')" :subtitle="$contract->contract_no.' · '.$contract->employee->displayName()" />
    <form method="POST" action="{{ route('tenant.contracts.renew.store', ['contract' => $contract]) }}" class="card max-w-2xl space-y-4 p-6" novalidate>
        @csrf
        <p class="text-sm text-slate-500">{{ __('A new contract is created and linked to this one; the current contract is marked as renewed. History is kept.') }}</p>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-input name="start_date" type="date" :label="__('New start date')" :value="$start->format('Y-m-d')" required />
            <x-input name="end_date" type="date" :label="__('New end date')" :value="$start->copy()->addYear()->subDay()->format('Y-m-d')" />
            @if ($canSalary)<x-input name="basic_salary" type="number" step="0.01" min="0" :label="__('New basic salary (optional)')" />@endif
        </div>
        <x-textarea name="notes" :label="__('Notes')" rows="2" />
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Renew') }}</button><a href="{{ url()->previous() }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
