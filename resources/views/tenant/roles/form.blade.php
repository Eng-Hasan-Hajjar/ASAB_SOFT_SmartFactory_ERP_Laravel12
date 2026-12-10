@php $editing = $role->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit role') : __('New role')">
    <x-page-header :title="$editing ? __('Edit role') : __('New role')" />
    <form method="POST" action="{{ $editing ? route('tenant.roles.update', ['role' => $role]) : route('tenant.roles.store') }}" class="space-y-6" novalidate>
        @csrf @if($editing) @method('PUT') @endif
        <div class="card grid max-w-4xl gap-4 p-6 sm:grid-cols-2">
            <x-input name="name_ar" :label="__('Name (Arabic)')" :value="$role->name_ar" required dir="rtl" />
            <x-input name="name_en" :label="__('Name (English)')" :value="$role->name_en" required dir="ltr" />
            @unless ($editing)
                <x-input name="key" :label="__('Key')" :hint="__('Lowercase letters, digits and underscores, e.g. quality_inspector')" required dir="ltr" />
            @endunless
            <x-input name="description" :label="__('Description')" :value="$role->description" class="sm:col-span-2" />
        </div>

        <div class="card max-w-4xl p-6">
            <h2 class="mb-4 font-semibold">{{ __('Permissions') }}</h2>
            <div class="grid gap-6 md:grid-cols-2">
                @foreach ($groups as $group => $keys)
                    <fieldset class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                        <legend class="px-1 text-sm font-semibold">{{ __('permission_groups.'.$group) }}</legend>
                        <div class="space-y-2">
                            @foreach ($keys as $key)
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="permissions[]" value="{{ $key }}" class="size-4 rounded border-slate-300" @checked(in_array($key, old('permissions', $selected)))>
                                    {{ __('permissions.'.$key) }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
            @error('permissions.*')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('tenant.roles.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
