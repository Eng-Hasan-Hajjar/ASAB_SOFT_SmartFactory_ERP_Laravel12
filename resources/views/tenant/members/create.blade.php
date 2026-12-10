<x-layouts.app :title="__('Add member')">
    <x-page-header :title="__('Add member')" :subtitle="__('Existing users are added directly. New users receive an email link to set their own password.')" />
    <form method="POST" action="{{ route('tenant.members.store') }}" class="card max-w-3xl space-y-5 p-6" novalidate>
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <x-input name="name" :label="__('Full name')" required />
            <x-input name="email" type="email" :label="__('Email')" required dir="ltr" />
        </div>
        <x-input name="job_title" :label="__('Job title')" />
        @include('tenant.members._roles', ['selected' => []])
        <div class="flex gap-2"><button class="btn btn-primary">{{ __('Add member') }}</button><a href="{{ route('tenant.members.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a></div>
    </form>
</x-layouts.app>
