@php $editing = $position->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit position') : __('New position')">
    <x-breadcrumbs :items="[[__('Positions'), route('tenant.positions.index')], [$editing ? $position->displayName() : __('New position'), null]]" />
    <x-page-header :title="$editing ? __('Edit position') : __('New position')" />
    <form method="POST" action="{{ $editing ? route('tenant.positions.update', ['position' => $position]) : route('tenant.positions.store') }}" class="card max-w-4xl space-y-5 p-6" novalidate>
        @csrf @if($editing) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-input name="name_ar" :label="__('Name (Arabic)')" :value="$position->name_ar" required dir="rtl" />
            <x-input name="name_en" :label="__('Name (English)')" :value="$position->name_en" required dir="ltr" />
            <x-input name="code" :label="__('Code')" :value="$position->code" dir="ltr" />
            <x-input name="grade" :label="__('Grade')" :value="$position->grade" />
            <x-select name="org_unit_id" :label="__('Unit')" :value="$position->org_unit_id" :placeholder="__('— None —')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
            <x-select name="job_title_id" :label="__('Job title')" :value="$position->job_title_id" :placeholder="__('— None —')" :options="$titles->mapWithKeys(fn ($t) => [$t->id => $t->displayName()])->all()" />
            <x-select name="reports_to_id" :label="__('Reports to')" :value="$position->reports_to_id" :placeholder="__('— None —')" :options="$superiors->mapWithKeys(fn ($p) => [$p->id => $p->displayName()])->all()" />
            <x-input name="headcount" type="number" min="1" :label="__('Planned headcount')" :value="$position->headcount ?? 1" />
            <x-checkbox name="is_active" :label="__('Active')" :checked="$position->is_active ?? true" />
        </div>
        <x-textarea name="responsibilities" :label="__('Responsibilities')" :value="$position->responsibilities" rows="5" />
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('tenant.positions.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
