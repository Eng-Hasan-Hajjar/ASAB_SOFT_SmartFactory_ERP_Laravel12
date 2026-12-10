@php $editing = $tenant->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit factory') : __('New factory')">
    <x-page-header :title="$editing ? __('Edit factory') : __('New factory')" />
    <form method="POST" action="{{ $editing ? route('platform.tenants.update', ['platformTenant' => $tenant]) : route('platform.tenants.store') }}" class="card max-w-3xl space-y-5 p-6" novalidate>
        @csrf @if($editing) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-input name="name_ar" :label="__('Factory name (Arabic)')" :value="$tenant->name_ar" required dir="rtl" />
            <x-input name="name_en" :label="__('Factory name (English)')" :value="$tenant->name_en" required dir="ltr" />
            <x-select name="industry" :label="__('Industry')" :value="$tenant->industry" :options="collect(config('erp.industries'))->mapWithKeys(fn ($i) => [$i => __('industry.'.$i)])->all()" />
            <x-input name="country" :label="__('Country code (ISO-2)')" :value="$tenant->country" maxlength="2" dir="ltr" />
            <x-input name="email" type="email" :label="__('Email')" :value="$tenant->email" dir="ltr" />
            <x-input name="phone" :label="__('Phone')" :value="$tenant->phone" dir="ltr" />
        </div>
        @unless ($editing)
            <fieldset class="grid gap-4 border-t border-slate-200 pt-5 sm:grid-cols-2 dark:border-slate-800">
                <legend class="mb-2 text-sm font-semibold">{{ __('Factory owner') }}</legend>
                <x-input name="owner_name" :label="__('Full name')" required />
                <x-input name="owner_email" type="email" :label="__('Email')" required dir="ltr" :hint="__('New owners receive an email link to set their password.')" />
            </fieldset>
        @endunless
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('platform.tenants.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
