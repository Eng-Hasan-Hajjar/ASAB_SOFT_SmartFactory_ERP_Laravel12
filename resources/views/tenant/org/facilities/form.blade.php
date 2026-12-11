@php $editing = $node->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit item') : __('New item')">
    <x-breadcrumbs :items="[[__('Technical structure'), route('tenant.facilities.index')], [$editing ? $node->displayName() : __('New item'), null]]" />
    <x-page-header :title="$editing ? __('Edit item') : __('New item')" :subtitle="__('The hierarchy goes from branch down to station.')" />
    <form method="POST" action="{{ $editing ? route('tenant.facilities.update', ['facility' => $node]) : route('tenant.facilities.store') }}" class="card max-w-4xl space-y-5 p-6" novalidate>
        @csrf @if($editing) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-select name="type" :label="__('Type')" :value="$node->type" :options="collect(App\Models\FacilityNode::TYPES)->mapWithKeys(fn ($t) => [$t => __('facility_type.'.$t)])->all()" />
            <x-select name="parent_id" :label="__('Located in')" :value="$node->parent_id" :placeholder="__('— Top level —')" :options="$parents->mapWithKeys(fn ($p) => [$p->id => __('facility_type.'.$p->type).': '.$p->displayName()])->all()" />
            <x-input name="name_ar" :label="__('Name (Arabic)')" :value="$node->name_ar" required dir="rtl" />
            <x-input name="name_en" :label="__('Name (English)')" :value="$node->name_en" required dir="ltr" />
            <x-input name="code" :label="__('Code')" :value="$node->code" dir="ltr" />
            <x-select name="responsible_employee_id" :label="__('Responsible')" :value="$node->responsible_employee_id" :placeholder="__('— None —')" :options="$employees->mapWithKeys(fn ($e) => [$e->id => $e->employee_no.' · '.$e->displayName()])->all()" />
            <x-input name="capacity" type="number" step="0.001" min="0" :label="__('Capacity')" :value="$node->capacity" />
            <x-input name="capacity_unit" :label="__('Capacity unit')" :value="$node->capacity_unit" :hint="__('e.g. ton/day, pcs/hour')" />
            <x-input name="address" :label="__('Address / location')" :value="$node->address" class="sm:col-span-2" />
            <x-input name="sort_order" type="number" min="0" :label="__('Display order')" :value="$node->sort_order" />
            <x-checkbox name="is_active" :label="__('Active')" :checked="$node->is_active ?? true" class="self-end" />
        </div>
        <x-textarea name="responsibilities" :label="__('Technical responsibilities')" :value="$node->responsibilities" />
        <x-textarea name="description" :label="__('Description')" :value="$node->description" />
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('tenant.facilities.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
