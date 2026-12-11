@php
    $editing = $tenant->exists;
    $allModules = $tenant->enabled_modules === null;
    $selectedModules = old('enabled_modules', $tenant->enabled_modules ?? []);
@endphp
<x-layouts.app :title="$editing ? __('Edit factory') : __('New factory')">
    <x-page-header :title="$editing ? __('Edit factory') : __('New factory')" :subtitle="__('Commercial data and licence. No prices or payment plans are applied by the system.')" />
    <form method="POST" action="{{ $editing ? route('platform.tenants.update', ['platformTenant' => $tenant]) : route('platform.tenants.store') }}" class="max-w-5xl space-y-6" novalidate>
        @csrf @if($editing) @method('PUT') @endif
        <section class="card space-y-4 p-6">
            <h2 class="font-semibold">{{ __('Legal & commercial information') }}</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="name_ar" :label="__('Factory name (Arabic)')" :value="$tenant->name_ar" required dir="rtl" />
                <x-input name="name_en" :label="__('Factory name (English)')" :value="$tenant->name_en" required dir="ltr" />
                <x-input name="legal_name" :label="__('Legal name')" :value="$tenant->legal_name" />
                <x-select name="industry" :label="__('Industry')" :value="$tenant->industry" :options="collect(config('erp.industries'))->mapWithKeys(fn ($i) => [$i => __('industry.'.$i)])->all()" />
                <x-input name="tax_number" :label="__('Tax number')" :value="$tenant->tax_number" dir="ltr" />
                <x-input name="commercial_register" :label="__('Commercial register')" :value="$tenant->commercial_register" dir="ltr" />
                <x-input name="country" :label="__('Country code (ISO-2)')" :value="$tenant->country" maxlength="2" dir="ltr" />
                <x-input name="city" :label="__('City')" :value="$tenant->city" />
                <x-input name="address" :label="__('Address')" :value="$tenant->address" />
                <x-input name="email" type="email" :label="__('Email')" :value="$tenant->email" dir="ltr" />
                <x-input name="phone" :label="__('Phone')" :value="$tenant->phone" dir="ltr" />
            </div>
        </section>
        <section class="card space-y-4 p-6">
            <h2 class="font-semibold">{{ __('Contact person') }}</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="contact_person" :label="__('Full name')" :value="$tenant->contact_person" />
                <x-input name="contact_phone" :label="__('Phone')" :value="$tenant->contact_phone" dir="ltr" />
                <x-input name="contact_email" type="email" :label="__('Email')" :value="$tenant->contact_email" dir="ltr" />
            </div>
        </section>
        <section class="card space-y-4 p-6">
            <h2 class="font-semibold">{{ __('Licence') }}</h2>
            <div class="grid gap-4 sm:grid-cols-4">
                <x-select name="license_type" :label="__('Licence type')" :value="$tenant->license_type" :options="collect(config('erp.license_types'))->mapWithKeys(fn ($s) => [$s => __('license_type.'.$s)])->all()" />
                <x-input name="license_starts_at" type="date" :label="__('Licence start')" :value="$tenant->license_starts_at?->format('Y-m-d')" />
                <x-input name="license_ends_at" type="date" :label="__('Licence end')" :value="$tenant->license_ends_at?->format('Y-m-d')" :hint="__('Empty = open-ended.')" />
                <x-input name="max_users" type="number" min="1" :label="__('Maximum users')" :value="$tenant->max_users" :hint="__('Empty = unlimited.')" />
            </div>
            @unless ($editing)
                <x-select name="initial_status" :label="__('Initial status')" :value="old('initial_status')" :placeholder="__('Automatic (trial for trial licences)')" class="sm:w-80" :options="['trial' => __('tenant_status.trial'), 'active' => __('tenant_status.active')]" />
            @endunless
            <fieldset x-data="{ all: @js((bool) old('all_modules', $allModules)) }">
                <legend class="form-label">{{ __('Licensed modules') }}</legend>
                <input type="hidden" name="all_modules" value="0">
                <label class="mb-2 flex items-center gap-2 text-sm"><input type="checkbox" name="all_modules" value="1" x-model="all" class="size-4 rounded"> {{ __('All current and future modules') }}</label>
                <div class="grid gap-2 sm:grid-cols-3" x-show="!all">
                    @foreach (array_keys(config('erp.modules')) as $m)
                        <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-2 text-sm dark:border-slate-700"><input type="checkbox" name="enabled_modules[]" value="{{ $m }}" class="size-4 rounded" @checked(in_array($m, $selectedModules, true))> {{ __('module.'.$m) }}</label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ __('Core features (dashboard, users, roles, settings, audit) are always included.') }}</p>
            </fieldset>
        </section>
        @unless ($editing)
            <section class="card space-y-4 p-6">
                <h2 class="font-semibold">{{ __('Factory owner') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input name="owner_name" :label="__('Full name')" required />
                    <x-input name="owner_email" type="email" :label="__('Email')" required dir="ltr" :hint="__('New owners receive an email link to set their password.')" />
                </div>
            </section>
        @endunless
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ $editing ? route('platform.tenants.show', ['platformTenant' => $tenant]) : route('platform.tenants.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
