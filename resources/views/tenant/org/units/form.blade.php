@php $editing = $unit->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit unit') : __('New unit')">
    <x-breadcrumbs :items="[[__('Departments & units'), route('tenant.org-units.index')], [$editing ? $unit->displayName() : __('New unit'), null]]" />
    <x-page-header :title="$editing ? __('Edit unit') : __('New unit')" />
    <form method="POST" action="{{ $editing ? route('tenant.org-units.update', ['orgUnit' => $unit]) : route('tenant.org-units.store') }}" class="card max-w-4xl space-y-5 p-6" novalidate>
        @csrf @if($editing) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-input name="name_ar" :label="__('Name (Arabic)')" :value="$unit->name_ar" required dir="rtl" />
            <x-input name="name_en" :label="__('Name (English)')" :value="$unit->name_en" required dir="ltr" />
            <x-select name="type" :label="__('Type')" :value="$unit->type" :options="collect(App\Models\OrgUnit::TYPES)->mapWithKeys(fn ($t) => [$t => __('org_type.'.$t)])->all()" />
            <x-input name="code" :label="__('Code')" :value="$unit->code" dir="ltr" />
            <x-select name="parent_id" :label="__('Parent unit')" :value="$unit->parent_id" :placeholder="__('— Top level —')" :options="$parents->mapWithKeys(fn ($p) => [$p->id => $p->displayName()])->all()" />
            <x-select name="manager_employee_id" :label="__('Manager')" :value="$unit->manager_employee_id" :placeholder="__('— None —')" :options="$managers->mapWithKeys(fn ($e) => [$e->id => $e->employee_no.' · '.$e->displayName()])->all()" />
            <x-input name="sort_order" type="number" min="0" :label="__('Display order')" :value="$unit->sort_order" />
            <x-checkbox name="is_active" :label="__('Active')" :checked="$unit->is_active ?? true" class="self-end" />
        </div>
        <x-textarea name="description" :label="__('Description & responsibilities')" :value="$unit->description" />
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('tenant.org-units.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
