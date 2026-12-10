<x-layouts.guest>
    <h1 class="mb-6 text-2xl font-bold">{{ __('Choose a new password') }}</h1>
    <form method="POST" action="{{ route('password.store') }}" class="space-y-4" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-input name="email" type="email" :label="__('Email')" :value="$email" required autocomplete="username" dir="ltr" />
        <x-input name="password" type="password" :label="__('New password')" required autocomplete="new-password" dir="ltr" />
        <x-input name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" dir="ltr" />
        <button type="submit" class="btn btn-primary w-full">{{ __('Reset password') }}</button>
    </form>
</x-layouts.guest>
