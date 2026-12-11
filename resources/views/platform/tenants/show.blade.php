@php $eff = $tenant->effectiveStatus(); $left = $tenant->licenseDaysRemaining(); @endphp
<x-layouts.app :title="$tenant->displayName()">
    <x-page-header :title="$tenant->displayName()" :subtitle="$tenant->legal_name">
        <x-slot:actions>
            <a href="{{ route('platform.tenants.edit', ['platformTenant' => $tenant]) }}" class="btn btn-secondary"><x-icon name="pencil" class="size-4" /> {{ __('Edit') }}</a>
            <a href="{{ route('platform.tenants.index') }}" class="btn btn-ghost">{{ __('All factories') }}</a>
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card p-5">
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <x-status-badge :status="$eff" group="tenant_status" />
                    <span class="text-sm">{{ __('license_type.'.$tenant->license_type) }}</span>
                    <span class="text-sm text-slate-500">{{ $tenant->license_starts_at?->format('Y-m-d') ?? '…' }} → {{ $tenant->license_ends_at?->format('Y-m-d') ?? __('Open-ended') }}</span>
                    @if ($left !== null)<x-badge :color="$left < 0 ? 'red' : ($left <= 30 ? 'amber' : 'green')" data-test="days-left">{{ $left < 0 ? __(':n day(s) ago', ['n' => abs($left)]) : __(':n day(s) left', ['n' => $left]) }}</x-badge>@endif
                </div>
                @if ($tenant->status_reason)<p class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800 dark:bg-rose-950 dark:text-rose-200">{{ __('Reason') }}: {{ $tenant->status_reason }}</p>@endif
                <dl class="grid gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-slate-500">{{ __('Users') }}</dt><dd class="font-medium">{{ $tenant->active_members_count }} / {{ $tenant->max_users ?? '∞' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Licensed modules') }}</dt><dd>{{ $tenant->enabled_modules === null ? __('All modules') : (collect($tenant->enabled_modules)->map(fn ($m) => __('module.'.$m))->implode('، ') ?: '—') }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Industry') }}</dt><dd>{{ __('industry.'.$tenant->industry) }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Location') }}</dt><dd>{{ collect([$tenant->city, $tenant->country])->filter()->implode(', ') ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Contact person') }}</dt><dd>{{ $tenant->contact_person ?? '—' }} <span class="text-xs text-slate-500" dir="ltr">{{ $tenant->contact_phone }} {{ $tenant->contact_email }}</span></dd></div>
                    <div><dt class="text-slate-500">{{ __('Owner') }}</dt><dd>@foreach ($owners as $o){{ $o->user->name }} <span class="text-xs text-slate-500" dir="ltr">{{ $o->user->email }}</span>@endforeach</dd></div>
                    <div><dt class="text-slate-500">{{ __('Tax number') }}</dt><dd dir="ltr">{{ $tenant->tax_number ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Commercial register') }}</dt><dd dir="ltr">{{ $tenant->commercial_register ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Address') }}</dt><dd>{{ $tenant->address ?? '—' }}</dd></div>
                </dl>
            </section>
            <section class="card">
                <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Licence history') }}</h2>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($events as $e)
                        <li class="p-4" data-test="license-event">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-medium">{{ __('license_event.'.$e->action) }}
                                    @if ($e->from_status || $e->to_status)<span class="text-xs text-slate-500">{{ $e->from_status ? __('tenant_status.'.$e->from_status) : '' }} → {{ $e->to_status ? __('tenant_status.'.$e->to_status) : '' }}</span>@endif</span>
                                <time class="text-xs text-slate-400">{{ $e->actor?->name ?? __('System') }} · {{ $e->created_at->format('Y-m-d H:i') }}</time>
                            </div>
                            @if ($e->from_ends_at || $e->to_ends_at)<div class="text-xs text-slate-500">{{ __('Licence end') }}: {{ $e->from_ends_at?->format('Y-m-d') ?? '—' }} → {{ $e->to_ends_at?->format('Y-m-d') ?? '—' }}</div>@endif
                            @if ($e->reason)<p class="mt-1">{{ $e->reason }}</p>@endif
                            @if ($e->changes)<p class="mt-1 text-xs text-slate-500" dir="ltr">{{ collect($e->changes)->keys()->implode(', ') }}</p>@endif
                        </li>
                    @empty
                        <li><x-empty icon="clipboard" :message="__('No licence events yet.')" /></li>
                    @endforelse
                </ul>
            </section>
        </div>
        <div class="space-y-6">
            <form method="POST" action="{{ route('platform.tenants.renew', ['platformTenant' => $tenant]) }}" class="card space-y-3 p-5">
                @csrf
                <h2 class="font-semibold">{{ __('Renew licence') }}</h2>
                <x-input name="license_ends_at" type="date" :label="__('New end date')" :value="($tenant->license_ends_at && $tenant->license_ends_at->isFuture() ? $tenant->license_ends_at : today())->copy()->addYear()->format('Y-m-d')" />
                <x-input name="reason" :label="__('Note')" />
                <button class="btn btn-primary w-full"><x-icon name="refresh" class="size-4" /> {{ __('Renew') }}</button>
                <p class="text-xs text-slate-500">{{ __('An expired factory regains access immediately after renewal.') }}</p>
            </form>
            <form method="POST" action="{{ route('platform.tenants.status', ['platformTenant' => $tenant]) }}" class="card space-y-3 p-5">
                @csrf @method('PATCH')
                <h2 class="font-semibold">{{ __('Change status') }}</h2>
                <x-select name="status" :label="__('Status')" :value="$tenant->status" :options="collect(config('erp.tenant_statuses'))->mapWithKeys(fn ($s) => [$s => __('tenant_status.'.$s)])->all()" />
                <x-textarea name="reason" :label="__('Reason (required to suspend or deactivate)')" rows="2" />
                <button class="btn btn-secondary w-full">{{ __('Apply status') }}</button>
                <p class="text-xs text-slate-500">{{ __('Suspension, expiry or deactivation never deletes factory data.') }}</p>
            </form>
        </div>
    </div>
</x-layouts.app>
