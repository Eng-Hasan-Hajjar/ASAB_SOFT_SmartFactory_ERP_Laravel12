@php $editing = $shift->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit shift') : __('New shift')">
    <x-breadcrumbs :items="[[__('Shifts'), route('tenant.shifts.index')], [$editing ? $shift->displayName() : __('New shift'), null]]" />
    <x-page-header :title="$editing ? __('Edit shift') : __('New shift')" />
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ $editing ? route('tenant.shifts.update', ['shift' => $shift]) : route('tenant.shifts.store') }}" class="card space-y-5 p-6 lg:col-span-2" novalidate>
            @csrf @if($editing) @method('PUT') @endif
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="code" :label="__('Code')" :value="$shift->code" required dir="ltr" />
                <x-input name="name_ar" :label="__('Name (Arabic)')" :value="$shift->name_ar" required dir="rtl" />
                <x-input name="name_en" :label="__('Name (English)')" :value="$shift->name_en" required dir="ltr" />
                <x-select name="kind" :label="__('Kind')" :value="$shift->kind" :options="collect(App\Models\Shift::KINDS)->mapWithKeys(fn ($k) => [$k => __('shift_kind.'.$k)])->all()" />
                <x-input name="start_time" type="time" :label="__('Start time')" :value="substr((string) $shift->start_time, 0, 5)" required />
                <x-input name="end_time" type="time" :label="__('End time')" :value="substr((string) $shift->end_time, 0, 5)" required :hint="__('An end time earlier than the start means the next day.')" />
                <x-input name="break_minutes" type="number" min="0" :label="__('Break (minutes)')" :value="$shift->break_minutes" />
                <x-input name="grace_minutes" type="number" min="0" :label="__('Late tolerance (minutes)')" :value="$shift->grace_minutes" />
                <x-input name="color" type="color" :label="__('Color')" :value="$shift->color ?? '#0e7490'" />
            </div>
            <fieldset>
                <legend class="form-label">{{ __('Working days') }}</legend>
                <div class="flex flex-wrap gap-3">
                    @foreach ([6, 0, 1, 2, 3, 4, 5] as $d)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="work_days[]" value="{{ $d }}" class="size-4 rounded" @checked(in_array($d, array_map('intval', old('work_days', $shift->work_days ?? []))))> {{ \Illuminate\Support\Carbon::create(2023, 1, 1 + $d)->locale(app()->getLocale())->translatedFormat('l') }}</label>
                    @endforeach
                </div>
                @error('work_days')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </fieldset>
            <x-checkbox name="is_active" :label="__('Active')" :checked="$shift->is_active ?? true" />
            <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('tenant.shifts.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
        </form>
        @isset($history)<x-history :entries="$history" />@endisset
    </div>
</x-layouts.app>
