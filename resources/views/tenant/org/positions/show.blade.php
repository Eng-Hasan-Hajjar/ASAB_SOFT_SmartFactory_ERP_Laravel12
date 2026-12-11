<x-layouts.app :title="$position->displayName()">
    <x-breadcrumbs :items="[[__('Positions'), route('tenant.positions.index')], [$position->displayName(), null]]" />
    <x-page-header :title="$position->displayName()" :subtitle="$position->orgUnit?->displayName()">
        <x-slot:actions>
            @can('update', $position)
                <a href="{{ route('tenant.positions.edit', ['position' => $position]) }}" class="btn btn-secondary"><x-icon name="pencil" class="size-4" /> {{ __('Edit') }}</a>
                <x-confirm :action="route('tenant.positions.toggle', ['position' => $position])" method="PATCH" variant="primary" :label="$position->is_active ? __('Deactivate') : __('Activate')" button-class="btn btn-secondary" />
            @endcan
            @can('delete', $position)<x-confirm :action="route('tenant.positions.destroy', ['position' => $position])" method="DELETE" :label="__('Archive')" icon="archive" />@endcan
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card p-5">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">{{ __('Job title') }}</dt><dd class="font-medium">{{ $position->jobTitle?->displayName() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Reports to') }}</dt><dd class="font-medium">{{ $position->reportsTo?->displayName() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Grade') }}</dt><dd>{{ $position->grade ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Occupied') }}</dt><dd>{{ $position->employees->count() }} / {{ $position->headcount }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">{{ __('Responsibilities') }}</dt><dd class="whitespace-pre-line">{{ $position->responsibilities ?: '—' }}</dd></div>
                </dl>
            </section>
            <section class="card p-5">
                <h2 class="mb-3 font-semibold">{{ __('Supervised positions') }}</h2>
                <div class="flex flex-wrap gap-2">
                    @forelse ($position->subordinates as $s)<a href="{{ route('tenant.positions.show', ['position' => $s]) }}"><x-badge color="brand">{{ $s->displayName() }}</x-badge></a>@empty<span class="text-sm text-slate-500">—</span>@endforelse
                </div>
            </section>
        </div>
        <x-history :entries="$history" />
    </div>
</x-layouts.app>
