<x-layouts.app :title="__('Factories & licences')">
    <x-page-header :title="__('Factories & licences')" :subtitle="__('Subscribing factories and their licences (ASAB SOFT operators only). Operators cannot see factory operational data.')">
        <x-slot:actions><a href="{{ route('platform.tenants.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New factory') }}</a></x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6" data-test="license-stats">
        @foreach (config('erp.tenant_statuses') as $s)
            <a href="{{ route('platform.tenants.index', ['status' => $s]) }}" class="card p-4 hover:border-brand-400 @if(request('status') === $s) border-brand-500 @endif">
                <div class="text-2xl font-bold tabular-nums">{{ $stats[$s] }}</div><div class="text-sm text-slate-500"><x-status-badge :status="$s" group="tenant_status" /></div>
            </a>
        @endforeach
        <a href="{{ route('platform.tenants.index', ['expiring' => 1]) }}" class="card p-4 hover:border-amber-400">
            <div class="text-2xl font-bold tabular-nums text-amber-600">{{ $stats['expiring'] }}</div><div class="text-sm text-slate-500">{{ __('Ending within :n days', ['n' => $warnDays]) }}</div>
        </a>
    </div>

    <form method="GET" class="card mb-4 flex flex-col gap-3 p-4 sm:flex-row sm:items-end" role="search">
        <x-input name="q" :label="__('Search')" :value="$search" class="flex-1" />
        <x-select name="status" :label="__('Status')" :value="request('status')" :placeholder="__('All')" class="sm:w-40" :options="collect(config('erp.tenant_statuses'))->mapWithKeys(fn ($s) => [$s => __('tenant_status.'.$s)])->all()" />
        <x-select name="license_type" :label="__('Licence type')" :value="request('license_type')" :placeholder="__('All')" class="sm:w-40" :options="collect(config('erp.license_types'))->mapWithKeys(fn ($s) => [$s => __('license_type.'.$s)])->all()" />
        <button class="btn btn-secondary"><x-icon name="search" class="size-4" /> {{ __('Filter') }}</button>
    </form>

    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Factory') }}</th><th>{{ __('Licence') }}</th><th>{{ __('Users') }}</th><th>{{ __('Remaining') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($tenants as $t)
                    @php $left = $t->licenseDaysRemaining(); $eff = $t->effectiveStatus(); @endphp
                    <tr data-test="tenant-row">
                        <td><a href="{{ route('platform.tenants.show', ['platformTenant' => $t]) }}" class="font-medium hover:text-brand-700">{{ $t->displayName() }}</a>
                            <div class="text-xs text-slate-400"><code dir="ltr">/f/{{ $t->slug }}</code> · {{ __('industry.'.$t->industry) }} @if($t->city) · {{ $t->city }} @endif</div></td>
                        <td>{{ __('license_type.'.$t->license_type) }}<div class="text-xs text-slate-400">{{ $t->license_starts_at?->format('Y-m-d') ?? '…' }} → {{ $t->license_ends_at?->format('Y-m-d') ?? __('Open-ended') }}</div></td>
                        <td class="tabular-nums">{{ $t->active_members_count }} / {{ $t->max_users ?? '∞' }}</td>
                        <td class="tabular-nums">@if($left === null) — @elseif($left < 0)<span class="text-rose-600">{{ __(':n day(s) ago', ['n' => abs($left)]) }}</span>@else<span @class(['font-semibold text-amber-600' => $left <= $warnDays])>{{ __(':n day(s)', ['n' => $left]) }}</span>@endif</td>
                        <td><x-status-badge :status="$eff" group="tenant_status" /></td>
                        <td><div class="flex justify-end gap-1">
                            <a href="{{ route('platform.tenants.show', ['platformTenant' => $t]) }}" class="btn btn-ghost px-2 py-1">{{ __('Manage') }}</a>
                            <a href="{{ route('platform.tenants.edit', ['platformTenant' => $t]) }}" class="btn btn-ghost p-2"><x-icon name="pencil" class="size-4" /><span class="sr-only">{{ __('Edit') }}</span></a>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="building" :message="__('No factories yet.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tenants->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $tenants->links() }}</div>@endif
    </div>
</x-layouts.app>
