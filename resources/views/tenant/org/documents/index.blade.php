<x-layouts.app :title="__('Technical documents & SOPs')">
    <x-breadcrumbs :items="[[__('Technical documents & SOPs'), null]]" />
    <x-page-header :title="__('Technical documents & SOPs')" :subtitle="__('Instructions, standard operating procedures, manuals and drawings.')">
        <x-slot:actions>@can('create', App\Models\TechnicalDocument::class)<a href="{{ route('tenant.technical-documents.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> {{ __('New document') }}</a>@endcan</x-slot:actions>
    </x-page-header>
    <x-list-filters :states="false">
        <x-select name="doc_type" :label="__('Type')" :value="request('doc_type')" :placeholder="__('All')" class="sm:w-40" :options="collect(App\Models\TechnicalDocument::TYPES)->mapWithKeys(fn ($t) => [$t => __('doc_type.'.$t)])->all()" />
        <x-select name="status" :label="__('Status')" :value="request('status')" :placeholder="__('All')" class="sm:w-36" :options="collect(App\Models\TechnicalDocument::STATUSES)->mapWithKeys(fn ($t) => [$t => __('doc_status.'.$t)])->all()" />
        <x-select name="facility_node_id" :label="__('Location')" :value="request('facility_node_id')" :placeholder="__('All')" class="sm:w-48" :options="$facilities->mapWithKeys(fn ($f) => [$f->id => $f->displayName()])->all()" />
        <x-select name="state" :label="__('Archive')" :value="request('state')" :placeholder="__('Current')" class="sm:w-36" :options="['archived' => __('Archived')]" />
    </x-list-filters>
    <div class="card overflow-hidden"><div class="overflow-x-auto">
        <table class="table-base">
            <thead class="bg-slate-50 dark:bg-slate-800/50"><tr><th>{{ __('Title') }}</th><th>{{ __('Type') }}</th><th>{{ __('Version') }}</th><th>{{ __('Location') }}</th><th>{{ __('Review date') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($documents as $d)
                    <tr>
                        <td>
                            @if ($d->trashed())
                                <span class="font-medium">{{ $d->title }}</span>
                                @can('restore', $d)<x-confirm :action="route('tenant.technical-documents.restore', ['technicalDocument' => $d->id])" method="PATCH" variant="primary" :label="__('Restore')" button-class="btn btn-ghost px-2 py-0.5 text-xs" />@endcan
                            @else
                                <a href="{{ route('tenant.technical-documents.show', ['technicalDocument' => $d]) }}" class="font-medium hover:text-brand-700">{{ $d->title }}</a>
                            @endif
                            <div class="text-xs text-slate-400" dir="ltr">{{ $d->code }} @if($d->attachments_count) · {{ $d->attachments_count }} 📎 @endif</div>
                        </td>
                        <td>{{ __('doc_type.'.$d->doc_type) }}</td><td dir="ltr">{{ $d->version }}</td>
                        <td>{{ $d->facility?->displayName() ?? $d->orgUnit?->displayName() ?? '—' }}</td>
                        <td class="text-xs">{{ $d->review_date?->format('Y-m-d') ?? '—' }}</td>
                        <td><x-status-badge :status="$d->status" group="doc_status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="document" :message="__('No documents found.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($documents->hasPages())<div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $documents->links() }}</div>@endif
    </div>
</x-layouts.app>
