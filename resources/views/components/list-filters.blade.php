@props(['search' => true, 'states' => true])
{{-- Search + active/inactive/archived filter bar (GET). Extra filters go in the slot. --}}
<form method="GET" class="card mb-4 flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-end" role="search">
    @if ($search)<x-input name="q" :label="__('Search')" :value="request('q')" class="min-w-48 flex-1" />@endif
    {{ $slot }}
    @if ($states)
        <x-select name="state" :label="__('Status')" :value="request('state')" :placeholder="__('All')" class="sm:w-40"
                  :options="['active' => __('Active'), 'inactive' => __('Inactive'), 'archived' => __('Archived')]" />
    @endif
    <div class="flex gap-2">
        <button class="btn btn-secondary"><x-icon name="search" class="size-4" /> {{ __('Filter') }}</button>
        @if (request()->query())<a href="{{ url()->current() }}" class="btn btn-ghost">{{ __('Reset') }}</a>@endif
    </div>
</form>
