<x-layouts.app :title="$document->title">
    <x-breadcrumbs :items="[[__('Technical documents & SOPs'), route('tenant.technical-documents.index')], [$document->title, null]]" />
    <x-page-header :title="$document->title" :subtitle="__('doc_type.'.$document->doc_type).' · '.__('Version').' '.$document->version">
        <x-slot:actions>
            <button type="button" onclick="window.print()" class="btn btn-secondary"><x-icon name="printer" class="size-4" /> {{ __('Print') }}</button>
            @can('update', $document)<a href="{{ route('tenant.technical-documents.edit', ['technicalDocument' => $document]) }}" class="btn btn-secondary"><x-icon name="pencil" class="size-4" /> {{ __('Edit') }}</a>@endcan
            @can('delete', $document)<x-confirm :action="route('tenant.technical-documents.destroy', ['technicalDocument' => $document])" method="DELETE" :label="__('Archive')" icon="archive" />@endcan
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card p-5">
                <dl class="mb-4 grid gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-slate-500">{{ __('Status') }}</dt><dd><x-status-badge :status="$document->status" group="doc_status" /></dd></div>
                    <div><dt class="text-slate-500">{{ __('Location') }}</dt><dd>{{ $document->facility?->displayName() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Document owner') }}</dt><dd>{{ $document->owner?->displayName() ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Effective date') }}</dt><dd>{{ $document->effective_date?->format('Y-m-d') ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Review date') }}</dt><dd>{{ $document->review_date?->format('Y-m-d') ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Unit') }}</dt><dd>{{ $document->orgUnit?->displayName() ?? '—' }}</dd></div>
                </dl>
                <div class="whitespace-pre-line rounded-lg bg-slate-50 p-4 text-sm leading-7 dark:bg-slate-800/50" dir="auto">{{ $document->body ?: __('No content.') }}</div>
            </section>
            <x-attachments :items="$document->attachments" :upload-action="Gate::allows('update', $document) ? route('tenant.technical-documents.attach', ['technicalDocument' => $document]) : null" />
        </div>
        <x-history :entries="$history" />
    </div>
</x-layouts.app>
