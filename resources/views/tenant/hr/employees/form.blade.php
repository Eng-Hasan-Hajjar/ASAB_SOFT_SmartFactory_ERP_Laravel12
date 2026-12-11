@php $editing = $employee->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit employee') : __('New employee')">
    <x-breadcrumbs :items="[[__('Employees'), route('tenant.employees.index')], [$editing ? $employee->displayName() : __('New employee'), null]]" />
    <x-page-header :title="$editing ? __('Edit employee') : __('New employee')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('tenant.employees.update', ['employee' => $employee]) : route('tenant.employees.store') }}" class="space-y-6" novalidate>
        @csrf @if($editing) @method('PUT') @endif
        <section class="card space-y-4 p-6">
            <h2 class="font-semibold">{{ __('Personal information') }}</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="employee_no" :label="__('Employee no.')" :value="$employee->employee_no" required dir="ltr" />
                <x-input name="name_ar" :label="__('Full name (Arabic)')" :value="$employee->name_ar" required dir="rtl" />
                <x-input name="name_en" :label="__('Full name (English)')" :value="$employee->name_en" dir="ltr" />
                <x-select name="gender" :label="__('Gender')" :value="$employee->gender" :placeholder="__('— Not specified —')" :options="['male' => __('Male'), 'female' => __('Female')]" />
                <x-input name="birth_date" type="date" :label="__('Date of birth')" :value="$employee->birth_date?->format('Y-m-d')" />
                <x-input name="nationality" :label="__('Nationality')" :value="$employee->nationality" />
                <x-input name="phone" :label="__('Phone')" :value="$employee->phone" dir="ltr" />
                <x-input name="email" type="email" :label="__('Email')" :value="$employee->email" dir="ltr" />
                <x-input name="address" :label="__('Address')" :value="$employee->address" />
                <div>
                    <label class="form-label" for="photo">{{ __('Photo (optional)') }}</label>
                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="form-input">
                    @error('photo')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>
        <section class="card space-y-4 p-6">
            <h2 class="font-semibold">{{ __('Employment') }}</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="hire_date" type="date" :label="__('Hire date')" :value="$employee->hire_date?->format('Y-m-d')" />
                <x-select name="employment_type" :label="__('Employment type')" :value="$employee->employment_type" :options="collect(App\Models\Employee::EMPLOYMENT_TYPES)->mapWithKeys(fn ($s) => [$s => __('emp_type.'.$s)])->all()" />
                <x-select name="status" :label="__('Employment status')" :value="$employee->status" :options="collect(App\Models\Employee::STATUSES)->mapWithKeys(fn ($s) => [$s => __('emp_status.'.$s)])->all()" />
                <x-select name="org_unit_id" :label="__('Unit')" :value="$employee->org_unit_id" :placeholder="__('— None —')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
                <x-select name="position_id" :label="__('Position')" :value="$employee->position_id" :placeholder="__('— None —')" :options="$positions->mapWithKeys(fn ($p) => [$p->id => $p->displayName()])->all()" />
                <x-select name="job_title_id" :label="__('Job title')" :value="$employee->job_title_id" :placeholder="__('— None —')" :options="$titles->mapWithKeys(fn ($t) => [$t->id => $t->displayName()])->all()" />
                <x-select name="manager_id" :label="__('Direct manager')" :value="$employee->manager_id" :placeholder="__('— None —')" :options="$managers->mapWithKeys(fn ($m) => [$m->id => $m->employee_no.' · '.$m->displayName()])->all()" />
                <x-select name="facility_node_id" :label="__('Work location')" :value="$employee->facility_node_id" :placeholder="__('— None —')" :options="$facilities->mapWithKeys(fn ($f) => [$f->id => __('facility_type.'.$f->type).': '.$f->displayName()])->all()" />
                <x-select name="shift_id" :label="__('Default shift')" :value="$employee->shift_id" :placeholder="__('— None —')" :options="$shifts->mapWithKeys(fn ($s) => [$s->id => $s->displayName()])->all()" />
                <x-input name="terminated_at" type="date" :label="__('End of service date')" :value="$employee->terminated_at?->format('Y-m-d')" :hint="__('Required when status is terminated.')" />
            </div>
        </section>
        <section class="card grid gap-4 p-6 sm:grid-cols-2">
            <x-textarea name="qualifications" :label="__('Qualifications')" :value="$employee->qualifications" />
            <x-textarea name="skills" :label="__('Skills')" :value="$employee->skills" />
            <x-textarea name="experience" :label="__('Experience')" :value="$employee->experience" />
            <x-textarea name="notes" :label="__('Notes')" :value="$employee->notes" />
        </section>
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ $editing ? route('tenant.employees.show', ['employee' => $employee]) : route('tenant.employees.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
