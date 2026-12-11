<x-layouts.app :title="__('Headcount by department')">
    <x-breadcrumbs :items="[[__('Reports'), route('tenant.reports.index')], [__('Headcount by department'), null]]" />
    <x-page-header :title="__('Headcount by department')"><x-slot:actions><button type="button" onclick="window.print()" class="btn btn-secondary"><x-icon name="printer" class="size-4" /> {{ __('Print') }}</button></x-slot:actions></x-page-header>
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($byStatus as $s => $c)<div class="card p-4"><div class="text-2xl font-bold tabular-nums">{{ $c }}</div><div class="text-sm text-slate-500">{{ __('emp_status.'.$s) }}</div></div>@endforeach
    </div>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2"><table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Unit') }}</th><th>{{ __('Active') }}</th><th>{{ __('On leave') }}</th><th>{{ __('Total') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 tabular-nums dark:divide-slate-800">
                @foreach ($units as $u)<tr><td>{{ $u->displayName() }}</td><td>{{ $u->active_count }}</td><td>{{ $u->leave_count }}</td><td class="font-semibold">{{ $u->total_count }}</td></tr>@endforeach
                <tr><td class="text-slate-500">{{ __('Without unit') }}</td><td colspan="3">{{ $unassigned }}</td></tr>
            </tbody>
        </table></div>
        <section class="card p-5"><h2 class="mb-3 font-semibold">{{ __('By employment type') }}</h2>
            <ul class="space-y-2 text-sm">@foreach ($byType as $t => $c)<li class="flex justify-between"><span>{{ __('emp_type.'.$t) }}</span><span class="font-semibold tabular-nums">{{ $c }}</span></li>@endforeach</ul>
        </section>
    </div>
</x-layouts.app>
