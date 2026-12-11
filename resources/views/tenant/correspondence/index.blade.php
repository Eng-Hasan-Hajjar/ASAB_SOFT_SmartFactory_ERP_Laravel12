<x-layouts.app :title="__('Correspondence')">
    <x-breadcrumbs :items="[[__('Correspondence'), null]]" />
    <x-page-header :title="__('Correspondence')" :subtitle="__('Incoming, outgoing and internal correspondence. Only items you are cleared to see are listed.')">
        <x-slot:actions>
            @can('export', App\Models\Correspondence::class)<a href="{{ route('tenant.correspondence.export', request()->query()) }}" class="btn btn-secondary"><x-icon name="download" class="size-4" /> {{ __('Export CSV') }}</a>@endcan
            @can('create', App\Models\Correspondence::class)<a href="{{ route('tenant.correspondence.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New correspondence') }}</a>@endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('tenant.correspondence.index') }}" class="btn {{ ! request()->hasAny(['overdue', 'status', 'type']) ? 'btn-primary' : 'btn-secondary' }} px-3 py-1.5">{{ __('All open & closed') }}</a>
        <a href="{{ route('tenant.correspondence.index', ['overdue' => 1]) }}" class="btn {{ request('overdue') ? 'btn-primary' : 'btn-secondary' }} px-3 py-1.5">{{ __('Overdue') }} <x-badge color="red">{{ $overdueCount }}</x-badge></a>
        @foreach (['incoming', 'outgoing', 'internal'] as $t)
            <a href="{{ route('tenant.correspondence.index', ['type' => $t]) }}" class="btn {{ request('type') === $t ? 'btn-primary' : 'btn-secondary' }} px-3 py-1.5">{{ __('corr_type.'.$t) }}</a>
        @endforeach
        <a href="{{ route('tenant.correspondence.index', ['status' => 'archived']) }}" class="btn {{ request('status') === 'archived' ? 'btn-primary' : 'btn-secondary' }} px-3 py-1.5"><x-icon name="archive" class="size-4" /> {{ __('Archive') }}</a>
    </div>

    <form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end" role="search">
        <x-input name="q" :label="__('Search')" :value="request('q')" :placeholder="__('Reference, title, subject, keywords, parties')" class="lg:col-span-2" />
        <x-select name="type" :label="__('Type')" :value="request('type')" :placeholder="__('All')" :options="collect(App\Models\Correspondence::TYPES)->mapWithKeys(fn ($t) => [$t => __('corr_type.'.$t)])->all()" />
        <x-select name="status" :label="__('Status')" :value="request('status')" :placeholder="__('All (excluding archived)')" :options="collect(App\Models\Correspondence::STATUSES)->mapWithKeys(fn ($t) => [$t => __('corr_status.'.$t)])->all()" />
        <x-select name="priority" :label="__('Priority')" :value="request('priority')" :placeholder="__('All')" :options="collect(App\Models\Correspondence::PRIORITIES)->mapWithKeys(fn ($t) => [$t => __('priority.'.$t)])->all()" />
        <x-select name="confidentiality" :label="__('Confidentiality')" :value="request('confidentiality')" :placeholder="__('All')" :options="collect(App\Models\Correspondence::LEVELS)->mapWithKeys(fn ($t) => [$t => __('confidentiality.'.$t)])->all()" />
        <x-select name="org_unit_id" :label="__('Responsible department')" :value="request('org_unit_id')" :placeholder="__('All')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
        <div class="grid grid-cols-2 gap-2"><x-input name="from" type="date" :label="__('From')" :value="request('from')" /><x-input name="to" type="date" :label="__('To')" :value="request('to')" /></div>
        <div class="flex gap-2"><button class="btn btn-secondary"><x-icon name="search" class="size-4" /> {{ __('Filter') }}</button>@if(request()->query())<a href="{{ route('tenant.correspondence.index') }}" class="btn btn-ghost">{{ __('Reset') }}</a>@endif</div>
    </form>

    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Reference') }}</th><th>{{ __('Title') }}</th><th>{{ __('Parties') }}</th><th>{{ __('Date') }}</th><th>{{ __('Due') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($items as $c)
                    <tr data-test="corr-row" @class(['bg-rose-50/50 dark:bg-rose-950/20' => $c->isOverdue()])>
                        <td class="whitespace-nowrap"><a href="{{ route('tenant.correspondence.show', ['correspondence' => $c]) }}" class="font-mono text-xs font-semibold text-brand-700 hover:underline dark:text-brand-400" dir="ltr">{{ $c->reference_no }}</a>
                            <div class="mt-0.5 text-[11px] text-slate-500">{{ __('corr_type.'.$c->type) }}</div></td>
                        <td><a href="{{ route('tenant.correspondence.show', ['correspondence' => $c]) }}" class="font-medium hover:text-brand-700">{{ $c->title }}</a>
                            <div class="mt-0.5 flex flex-wrap gap-1">
                                @if ($c->confidentiality !== 'normal')<x-status-badge :status="$c->confidentiality" group="confidentiality" />@endif
                                @if (in_array($c->priority, ['high', 'urgent']))<x-status-badge :status="$c->priority" group="priority" />@endif
                                @if ($c->attachments_count)<span class="text-[11px] text-slate-400">📎 {{ $c->attachments_count }}</span>@endif
                            </div></td>
                        <td class="text-xs">{{ $c->sender_name ?? '—' }} → {{ $c->recipient_name ?? $c->responsibleUnit?->displayName() ?? '—' }}</td>
                        <td class="text-xs whitespace-nowrap">{{ $c->correspondence_date->format('Y-m-d') }}</td>
                        <td class="text-xs whitespace-nowrap {{ $c->isOverdue() ? 'font-semibold text-rose-600' : '' }}">{{ $c->due_date?->format('Y-m-d') ?? '—' }}</td>
                        <td><x-status-badge :status="$c->status" group="corr_status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="mail" :message="__('No correspondence found.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $items->links() }}</div>@endif
    </div>
</x-layouts.app>
