@php $editing = $document->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit document') : __('New document')">
    <x-breadcrumbs :items="[[__('Technical documents & SOPs'), route('tenant.technical-documents.index')], [$editing ? $document->title : __('New document'), null]]" />
    <x-page-header :title="$editing ? __('Edit document') : __('New document')" />
    <form method="POST" action="{{ $editing ? route('tenant.technical-documents.update', ['technicalDocument' => $document]) : route('tenant.technical-documents.store') }}" class="card max-w-5xl space-y-5 p-6" novalidate>
        @csrf @if($editing) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-3">
            <x-input name="title" :label="__('Title')" :value="$document->title" required class="sm:col-span-2" />
            <x-input name="code" :label="__('Code')" :value="$document->code" dir="ltr" />
            <x-select name="doc_type" :label="__('Type')" :value="$document->doc_type" :options="collect(App\Models\TechnicalDocument::TYPES)->mapWithKeys(fn ($t) => [$t => __('doc_type.'.$t)])->all()" />
            <x-input name="version" :label="__('Version')" :value="$document->version ?? '1.0'" dir="ltr" />
            <x-select name="status" :label="__('Status')" :value="$document->status" :options="collect(App\Models\TechnicalDocument::STATUSES)->mapWithKeys(fn ($t) => [$t => __('doc_status.'.$t)])->all()" />
            <x-select name="facility_node_id" :label="__('Location')" :value="$document->facility_node_id" :placeholder="__('— None —')" :options="$facilities->mapWithKeys(fn ($f) => [$f->id => __('facility_type.'.$f->type).': '.$f->displayName()])->all()" />
            <x-select name="org_unit_id" :label="__('Unit')" :value="$document->org_unit_id" :placeholder="__('— None —')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
            <x-select name="owner_employee_id" :label="__('Document owner')" :value="$document->owner_employee_id" :placeholder="__('— None —')" :options="$employees->mapWithKeys(fn ($e) => [$e->id => $e->displayName()])->all()" />
            <x-input name="effective_date" type="date" :label="__('Effective date')" :value="$document->effective_date?->format('Y-m-d')" />
            <x-input name="review_date" type="date" :label="__('Review date')" :value="$document->review_date?->format('Y-m-d')" />
        </div>
        <x-textarea name="body" :label="__('Content / procedure steps')" :value="$document->body" rows="12" />
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('tenant.technical-documents.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
