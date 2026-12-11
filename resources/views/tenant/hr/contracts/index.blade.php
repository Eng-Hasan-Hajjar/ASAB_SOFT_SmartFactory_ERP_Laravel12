<x-layouts.app :title="__('Contracts')">
    <x-breadcrumbs :items="[[__('Contracts'), null]]" />
    <x-page-header :title="__('Contracts')" :subtitle="__('Employment contracts. Salary figures are visible only with the salary permission.')" />
    @if ($expiringCount > 0)
        <a href="{{ route('tenant.contracts.index', ['expiring' => 1]) }}" class="mb-4 flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200" data-test="contract-alert">
            <x-icon name="alert" class="size-5" /> {{ __(':count contract(s) end within :days days.', ['count' => $expiringCount, 'days' => $warningDays]) }}
        </a>
    @endif
    <form method="GET" class="card mb-4 flex flex-col gap-3 p-4 sm:flex-row sm:items-end" role="search">
        <x-input name="q" :label="__('Search')" :value="request('q')" class="flex-1" />
        <x-select name="status" :label="__('Status')" :value="request('status')" :placeholder="__('All')" class="sm:w-40" :options="collect(App\Models\EmploymentContract::STATUSES)->mapWithKeys(fn ($s) => [$s => __('contract_status.'.$s)])->all()" />
        <label class="flex items-center gap-2 text-sm sm:pb-2"><input type="checkbox" name="expiring" value="1" @checked(request('expiring')) class="size-4 rounded"> {{ __('Ending soon') }}</label>
        <button class="btn btn-secondary">{{ __('Filter') }}</button>
    </form>
    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Contract no.') }}</th><th>{{ __('Employee') }}</th><th>{{ __('Type') }}</th><th>{{ __('Period') }}</th>@if($canSalary)<th>{{ __('Basic salary') }}</th>@endif<th>{{ __('Status') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($contracts as $c)
                    <tr>
                        <td dir="ltr">{{ $c->contract_no }}</td>
                        <td><a class="hover:text-brand-700" href="{{ route('tenant.employees.show', ['employee' => $c->employee_id, 'tab' => 'contracts']) }}">{{ $c->employee?->displayName() }}</a></td>
                        <td>{{ __('contract_type.'.$c->contract_type) }}</td>
                        <td class="text-xs">{{ $c->start_date->format('Y-m-d') }} → {{ $c->end_date?->format('Y-m-d') ?? __('Open-ended') }} @if($c->isExpiringSoon())<x-badge color="amber">{{ __(':n day(s) left', ['n' => $c->daysToEnd()]) }}</x-badge>@endif</td>
                        @if($canSalary)<td class="tabular-nums">{{ $c->basic_salary !== null ? number_format((float) $c->basic_salary, 2).' '.$c->currency : '—' }}</td>@endif
                        <td><x-status-badge :status="$c->status" group="contract_status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="document" :message="__('No contracts found.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($contracts->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $contracts->links() }}</div>@endif
    </div>
</x-layouts.app>
