@php $editing = $item->exists; @endphp
<x-layouts.app :title="$editing ? __('Edit correspondence') : __('New correspondence')">
    <x-breadcrumbs :items="[[__('Correspondence'), route('tenant.correspondence.index')], [$editing ? $item->reference_no : __('New correspondence'), null]]" />
    <x-page-header :title="$editing ? __('Edit correspondence') : __('New correspondence')" :subtitle="$parent ? __('Linked to :ref', ['ref' => $parent->reference_no]) : null" />
    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('tenant.correspondence.update', ['correspondence' => $item]) : route('tenant.correspondence.store') }}" class="space-y-6" novalidate>
        @csrf @if($editing) @method('PUT') @endif
        @if ($item->parent_id)<input type="hidden" name="parent_id" value="{{ $item->parent_id }}">@endif
        <section class="card space-y-4 p-6">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-select name="type" :label="__('Type')" :value="$item->type" :options="collect(App\Models\Correspondence::TYPES)->mapWithKeys(fn ($t) => [$t => __('corr_type.'.$t)])->all()" />
                <x-select name="priority" :label="__('Priority')" :value="$item->priority" :options="collect(App\Models\Correspondence::PRIORITIES)->mapWithKeys(fn ($t) => [$t => __('priority.'.$t)])->all()" />
                <x-select name="confidentiality" :label="__('Confidentiality')" :value="$item->confidentiality" :options="collect(App\Models\Correspondence::LEVELS)->mapWithKeys(fn ($t) => [$t => __('confidentiality.'.$t)])->all()" :hint="__('Confidential and top-secret items are visible only to cleared or involved people.')" />
                <x-input name="title" :label="__('Title')" :value="$item->title" required class="sm:col-span-2" />
                <x-input name="external_reference" :label="__('External reference no.')" :value="$item->external_reference" dir="ltr" />
                <x-input name="subject" :label="__('Subject')" :value="$item->subject" class="sm:col-span-3" />
            </div>
            <x-textarea name="body" :label="__('Content')" :value="$item->body" rows="8" />
        </section>
        <section class="card space-y-4 p-6">
            <h2 class="font-semibold">{{ __('Parties & handling') }}</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="sender_name" :label="__('Sender')" :value="$item->sender_name" />
                <x-select name="sender_org_unit_id" :label="__('Sending department (internal)')" :value="$item->sender_org_unit_id" :placeholder="__('— None —')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
                <x-input name="correspondence_date" type="date" :label="__('Correspondence date')" :value="$item->correspondence_date?->format('Y-m-d')" required />
                <x-input name="recipient_name" :label="__('Recipient')" :value="$item->recipient_name" />
                <x-select name="recipient_org_unit_id" :label="__('Receiving department (internal)')" :value="$item->recipient_org_unit_id" :placeholder="__('— None —')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
                <x-input name="received_date" type="date" :label="__('Received date')" :value="$item->received_date?->format('Y-m-d')" />
                <x-select name="responsible_org_unit_id" :label="__('Responsible department')" :value="$item->responsible_org_unit_id" :placeholder="__('— None —')" :options="$units->mapWithKeys(fn ($u) => [$u->id => $u->displayName()])->all()" />
                <x-select name="responsible_employee_id" :label="__('Responsible employee')" :value="$item->responsible_employee_id" :placeholder="__('— None —')" :options="$employees->mapWithKeys(fn ($e) => [$e->id => $e->employee_no.' · '.$e->displayName()])->all()" />
                <x-input name="due_date" type="date" :label="__('Reply due date')" :value="$item->due_date?->format('Y-m-d')" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="keywords" :label="__('Keywords')" :value="$item->keywords" :hint="__('Comma separated, used by search.')" />
                <x-input name="notes" :label="__('Notes')" :value="$item->notes" />
            </div>
            @unless ($editing)
                <div>
                    <label class="form-label" for="files">{{ __('Attachments') }}</label>
                    <input id="files" type="file" name="files[]" multiple class="form-input" accept=".{{ implode(',.', config('erp.attachments.extensions')) }}">
                    <p class="mt-1 text-xs text-slate-500">{{ __('Allowed: :types — max :size MB', ['types' => implode(', ', config('erp.attachments.extensions')), 'size' => config('erp.attachments.max_kb') / 1024]) }}</p>
                    @error('files.*')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            @endunless
        </section>
        <div class="flex flex-wrap gap-2">
            @unless ($editing)
                <button name="register" value="1" class="btn btn-primary">{{ __('Save and register') }}</button>
                <button class="btn btn-secondary">{{ __('Save as draft') }}</button>
            @else
                <button class="btn btn-primary">{{ __('Save') }}</button>
            @endunless
            <a href="{{ $editing ? route('tenant.correspondence.show', ['correspondence' => $item]) : route('tenant.correspondence.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
