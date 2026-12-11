@php $editing = $type->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit leave type') : __('New leave type')">
    <x-breadcrumbs :items="[[__('Leave types'), route('tenant.leave-types.index')], [$editing ? $type->displayName() : __('New leave type'), null]]" />
    <x-page-header :title="$editing ? __('Edit leave type') : __('New leave type')" />
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ $editing ? route('tenant.leave-types.update', ['leaveType' => $type]) : route('tenant.leave-types.store') }}" class="card space-y-5 p-6 lg:col-span-2" novalidate>
            @csrf @if($editing) @method('PUT') @endif
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="code" :label="__('Code')" :value="$type->code" required dir="ltr" />
                <x-input name="name_ar" :label="__('Name (Arabic)')" :value="$type->name_ar" required dir="rtl" />
                <x-input name="name_en" :label="__('Name (English)')" :value="$type->name_en" required dir="ltr" />
                <x-input name="annual_days" type="number" step="0.5" min="0" :label="__('Annual days')" :value="$type->annual_days" />
                <x-input name="color" type="color" :label="__('Color')" :value="$type->color ?? '#0e7490'" />
            </div>
            <div class="grid gap-2 sm:grid-cols-2">
                <x-checkbox name="is_paid" :label="__('Paid leave')" :checked="$type->is_paid ?? true" />
                <x-checkbox name="requires_balance" :label="__('Deducted from balance')" :checked="$type->requires_balance ?? true" />
                <x-checkbox name="allow_negative_balance" :label="__('Allow negative balance')" :checked="$type->allow_negative_balance ?? false" />
                <x-checkbox name="is_active" :label="__('Active')" :checked="$type->is_active ?? true" />
            </div>
            <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('tenant.leave-types.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
        </form>
        @isset($history)<x-history :entries="$history" />@endisset
    </div>
</x-layouts.app>
