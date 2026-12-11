<x-layouts.app :title="__('Reports')">
    <x-breadcrumbs :items="[[__('Reports'), null]]" />
    <x-page-header :title="__('Reports')" :subtitle="__('Reports built from the live data of this factory.')" />
    @php
        $reports = array_filter([
            ($currentTenant->hasModule('attendance') && Gate::allows('attendance.view')) ? ['tenant.attendance.report', 'clock', __('Monthly attendance report'), __('Presence, lateness, absence and overtime per employee; CSV export.')] : null,
            ($currentTenant->hasModule('hr') && Gate::allows('employees.view')) ? ['tenant.reports.headcount', 'users', __('Headcount by department'), __('Active, on-leave and total employees per unit.')] : null,
            ($currentTenant->hasModule('hr') && Gate::allows('contracts.view')) ? ['tenant.contracts.index', 'document', __('Contracts ending soon'), __('Contracts reaching their end date.')] : null,
            ($currentTenant->hasModule('correspondence') && Gate::allows('correspondence.view')) ? ['tenant.correspondence.index', 'mail', __('Overdue correspondence'), __('Items past their reply date (within your clearance).')] : null,
            Gate::allows('audit.view') ? ['tenant.audit.index', 'clipboard', __('Audit log'), __('Every change recorded in this factory.')] : null,
        ]);
    @endphp
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($reports as [$route, $icon, $title, $desc])
            <a href="{{ route($route, $route === 'tenant.correspondence.index' ? ['overdue' => 1] : ($route === 'tenant.contracts.index' ? ['expiring' => 1] : [])) }}" class="card flex gap-4 p-5 hover:border-brand-400">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700 dark:bg-brand-950 dark:text-brand-300"><x-icon :name="$icon" class="size-5" /></span>
                <span><span class="block font-semibold">{{ $title }}</span><span class="text-sm text-slate-500">{{ $desc }}</span></span>
            </a>
        @empty
            <div class="card md:col-span-2 xl:col-span-3"><x-empty icon="chart" :message="__('No reports are available for your role.')" /></div>
        @endforelse
    </div>
</x-layouts.app>
