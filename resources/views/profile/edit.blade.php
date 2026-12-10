<x-layouts.app :title="__('My profile')">
    <x-page-header :title="__('My profile')" />
    <div class="grid max-w-4xl gap-6">
        <form method="POST" action="{{ route('profile.update') }}" class="card space-y-4 p-6" novalidate>
            @csrf @method('PATCH')
            <h2 class="font-semibold">{{ __('Account details') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="name" :label="__('Full name')" :value="$user->name" required />
                <x-input name="email" type="email" :label="__('Email')" :value="$user->email" required dir="ltr" :hint="__('Changing your email requires verifying it again.')" />
                <x-select name="locale" :label="__('Language')" :value="$user->locale ?? app()->getLocale()" :options="collect(config('erp.locales'))->map(fn ($l) => $l['name'])->all()" />
                <x-select name="theme" :label="__('Theme')" :value="$user->theme" :options="collect(config('erp.themes'))->mapWithKeys(fn ($t) => [$t => __('theme.'.$t)])->all()" />
            </div>
            <button class="btn btn-primary">{{ __('Save') }}</button>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="card space-y-4 p-6" novalidate>
            @csrf @method('PUT')
            <h2 class="font-semibold">{{ __('Change password') }}</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="current_password" type="password" bag="password" :label="__('Current password')" autocomplete="current-password" dir="ltr" />
                <x-input name="password" type="password" bag="password" :label="__('New password')" autocomplete="new-password" dir="ltr" />
                <x-input name="password_confirmation" type="password" bag="password" :label="__('Confirm password')" autocomplete="new-password" dir="ltr" />
            </div>
            <button class="btn btn-primary">{{ __('Change password') }}</button>
        </form>
    </div>
</x-layouts.app>
