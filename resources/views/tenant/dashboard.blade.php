<x-layouts.app :title="__('Dashboard')">
    <x-page-header :title="__('Welcome, :name', ['name' => auth()->user()->name])" :subtitle="$tenant->displayName().' · '.__('industry.'.$tenant->industry)" />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => __('Active members'), 'value' => $stats['members_active'], 'icon' => 'users'],
            ['label' => __('Suspended members'), 'value' => $stats['members_suspended'], 'icon' => 'pause'],
            ['label' => __('Roles'), 'value' => $stats['roles'], 'icon' => 'shield'],
            ['label' => __('Audit events today'), 'value' => $stats['audit_today'], 'icon' => 'clipboard'],
        ] as $card)
            <div class="card flex items-center gap-4 p-5">
                <div class="grid size-12 place-items-center rounded-xl bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300"><x-icon :name="$card['icon']" class="size-6" /></div>
                <div>
                    <div class="text-2xl font-bold tabular-nums" data-test="stat">{{ number_format($card['value']) }}</div>
                    <div class="text-sm text-slate-500 dark:text-slate-400">{{ $card['label'] }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2" aria-labelledby="recent-activity">
            <div class="flex items-center justify-between border-b border-slate-200 p-5 dark:border-slate-800">
                <h2 id="recent-activity" class="font-semibold">{{ __('Recent activity') }}</h2>
                @can('audit.view')<a href="{{ route('tenant.audit.index') }}" class="text-sm font-medium text-brand-700 hover:underline dark:text-brand-400">{{ __('View all') }}</a>@endcan
            </div>
            @can('audit.view')
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($recent as $log)
                        <li class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                            <div class="min-w-0">
                                <div class="font-medium">{{ __('audit.'.$log->event) }}</div>
                                <div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $log->user?->name ?? __('System') }}</div>
                            </div>
                            <time class="shrink-0 text-xs text-slate-400" datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->diffForHumans() }}</time>
                        </li>
                    @empty
                        <li><x-empty icon="clipboard" :message="__('No activity yet.')" /></li>
                    @endforelse
                </ul>
            @else
                <x-empty icon="lock" :message="__('You do not have access to the audit log.')" />
            @endcan
        </section>

        <section class="card p-5" aria-labelledby="roadmap">
            <h2 id="roadmap" class="font-semibold">{{ __('Platform modules') }}</h2>
            <p class="mt-1 mb-4 text-xs text-slate-500 dark:text-slate-400">{{ __('Phase 01 (foundation) is active. The modules below are scheduled for upcoming phases and are not available yet.') }}</p>
            <ul class="space-y-2">
                <li class="flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2 text-sm dark:bg-emerald-950">
                    <span>{{ __('Foundation & tenancy') }} <span class="text-xs text-slate-500">F15</span></span>
                    <x-badge color="green">{{ __('Active') }}</x-badge>
                </li>
                @foreach (config('erp.roadmap') as $m)
                    <li class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm dark:bg-slate-800/50">
                        <span>{{ __($m['key']) }} <span class="text-xs text-slate-500">{{ $m['code'] }}</span></span>
                        <x-badge>{{ __('Phase :n', ['n' => $m['phase']]) }}</x-badge>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.app>
