<x-layouts.app :title="__('Edit member')">
    <x-page-header :title="$member->user->name" :subtitle="$member->user->email" />
    <form method="POST" action="{{ route('tenant.members.update', ['member' => $member]) }}" class="card max-w-3xl space-y-5 p-6" novalidate>
        @csrf @method('PUT')
        @if ($member->is_owner)
            <div class="flex items-center gap-2 rounded-lg bg-brand-50 p-3 text-sm text-brand-800 dark:bg-brand-950 dark:text-brand-200"><x-icon name="lock" class="size-4" /> {{ __('Owners always hold every permission.') }}</div>
        @endif
        <x-input name="job_title" :label="__('Job title')" :value="$member->job_title" />
        @include('tenant.members._roles', ['selected' => $member->roles->pluck('id')->all()])
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('tenant.members.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
