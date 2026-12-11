@php $editing = $title->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit job title') : __('New job title')">
    <x-breadcrumbs :items="[[__('Job titles'), route('tenant.job-titles.index')], [$editing ? $title->displayName() : __('New job title'), null]]" />
    <x-page-header :title="$editing ? __('Edit job title') : __('New job title')" />
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ $editing ? route('tenant.job-titles.update', ['jobTitle' => $title]) : route('tenant.job-titles.store') }}" class="card space-y-5 p-6 lg:col-span-2" novalidate>
            @csrf @if($editing) @method('PUT') @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="name_ar" :label="__('Name (Arabic)')" :value="$title->name_ar" required dir="rtl" />
                <x-input name="name_en" :label="__('Name (English)')" :value="$title->name_en" required dir="ltr" />
                <x-input name="code" :label="__('Code')" :value="$title->code" dir="ltr" />
                <x-checkbox name="is_active" :label="__('Active')" :checked="$title->is_active ?? true" class="self-end" />
            </div>
            <x-textarea name="description" :label="__('Description')" :value="$title->description" />
            <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('tenant.job-titles.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
        </form>
        @isset($history)<x-history :entries="$history" />@endisset
    </div>
</x-layouts.app>
