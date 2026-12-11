<x-layouts.app :title="$node->displayName()">
    <x-breadcrumbs :items="array_merge([[__('Technical structure'), route('tenant.facilities.index')]], array_map(fn ($a) => [$a->displayName(), route('tenant.facilities.show', ['facility' => $a])], $ancestors), [[$node->displayName(), null]])" />
    <x-page-header :title="$node->displayName()" :subtitle="__('facility_type.'.$node->type).($node->code ? ' · '.$node->code : '')">
        <x-slot:actions>
            @can('update', $node)
                <a href="{{ route('tenant.facilities.edit', ['facility' => $node]) }}" class="btn btn-secondary"><x-icon name="pencil" class="size-4" /> {{ __('Edit') }}</a>
                <x-confirm :action="route('tenant.facilities.toggle', ['facility' => $node])" method="PATCH" variant="primary" :label="$node->is_active ? __('Deactivate') : __('Activate')" button-class="btn btn-secondary" />
            @endcan
            @can('delete', $node)<x-confirm :action="route('tenant.facilities.destroy', ['facility' => $node])" method="DELETE" :label="__('Archive')" icon="archive" />@endcan
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card p-5">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">{{ __('Responsible') }}</dt><dd class="font-medium">{{ $node->responsible?->displayName() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Capacity') }}</dt><dd>{{ $node->capacity !== null ? $node->capacity.' '.$node->capacity_unit : '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Address / location') }}</dt><dd>{{ $node->address ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Status') }}</dt><dd><x-badge :color="$node->is_active ? 'green' : 'slate'">{{ $node->is_active ? __('Active') : __('Inactive') }}</x-badge></dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">{{ __('Technical responsibilities') }}</dt><dd class="whitespace-pre-line">{{ $node->responsibilities ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">{{ __('Description') }}</dt><dd class="whitespace-pre-line">{{ $node->description ?: '—' }}</dd></div>
                </dl>
            </section>
            <section class="card">
                <div class="flex items-center justify-between border-b border-slate-200 p-4 dark:border-slate-800">
                    <h2 class="font-semibold">{{ __('Contains') }}</h2>
                    @if ($node->type !== 'station')@can('create', App\Models\FacilityNode::class)<a href="{{ route('tenant.facilities.create', ['parent' => $node->id]) }}" class="btn btn-ghost px-2 py-1"><x-icon name="plus" class="size-4" /> {{ __('Add child item') }}</a>@endcan @endif
                </div>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($node->children as $c)
                        <li class="flex justify-between p-4"><a href="{{ route('tenant.facilities.show', ['facility' => $c]) }}" class="font-medium hover:text-brand-700">{{ $c->displayName() }}</a><x-badge>{{ __('facility_type.'.$c->type) }}</x-badge></li>
                    @empty
                        <li><x-empty icon="factory" :message="__('Nothing inside this item yet.')" /></li>
                    @endforelse
                </ul>
            </section>
            <section class="card">
                <h2 class="border-b border-slate-200 p-4 font-semibold dark:border-slate-800">{{ __('Technical documents & SOPs') }}</h2>
                <ul class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @forelse ($node->documents as $d)
                        <li class="flex justify-between p-4"><a href="{{ route('tenant.technical-documents.show', ['technicalDocument' => $d]) }}" class="font-medium hover:text-brand-700">{{ $d->title }}</a><x-status-badge :status="$d->status" group="doc_status" /></li>
                    @empty
                        <li><x-empty icon="document" :message="__('No documents linked.')" /></li>
                    @endforelse
                </ul>
            </section>
        </div>
        <x-history :entries="$history" />
    </div>
</x-layouts.app>
